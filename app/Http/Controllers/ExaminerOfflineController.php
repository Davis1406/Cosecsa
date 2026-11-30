<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ExaminerExams;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Support endpoints for offline marking on the examiner pages.
 *
 * The browser (public/dist/js/examiner-offline.js + public/examiner-sw.js)
 * caches the marking pages and candidate lists, queues marks entered without
 * a connection, and posts them to the normal marking endpoints once back
 * online. This controller only tells the browser *what* to cache and gives it
 * a fresh CSRF token to sync with (a queued mark can outlive the token baked
 * into the page it was entered on).
 */
class ExaminerOfflineController extends Controller
{
    /** exam type => programme id, for the FCS specialties served by the universal form. */
    private const FCS_PROGRAMMES = [
        'cardiothoracic'          => 1,
        'neurosurgery'            => 3,
        'orthopaedic'             => 4,
        'ent'                     => 5,
        'paediatric_orthopaedics' => 6,
        'paediatric'              => 7,
        'plastic_surgery'         => 8,
        'urology'                 => 9,
    ];

    /** Results tables with a Clinical/Viva split; one Resubmit flow per candidate. */
    private const FCS_RESULT_TABLES = [
        'cardiothoracic_results', 'urology_results', 'paediatric_results', 'ent_results',
        'plastic_surgery_results', 'neurosurgery_results', 'paediatric_orthopaedics_results', 'orthopaedic_results',
    ];

    private const GS_PROGRAMME  = 2;
    private const MCS_PROGRAMME = 10;

    public function token(): JsonResponse
    {
        return $this->noStore(response()->json([
            'token'   => csrf_token(),
            'user_id' => Auth::id(),
        ]));
    }

    /**
     * What this examiner's device should hold: their own exam (and any they have opened, `?exams=`), other started
     * exams they may mark (MCS, which every specialty examines, and those they already have marks in) and the View /
     * Resubmit pages of their marks in those exams. `watch` lists the exams whose start should refresh the device.
     */
    public function manifest(Request $request): JsonResponse
    {
        $examinerId = (int) DB::table('examiners')->where('user_id', Auth::id())->value('id');
        $visited = array_values(array_intersect(explode(',', (string) $request->query('exams', '')), array_keys(ExaminerExams::EXAMS)));
        $started = ExaminerExams::started();
        $own = $examinerId ? ExaminerExams::own($examinerId) : [];
        // no known specialty: whatever is current
        $mine = $own ?: ExaminerExams::current();
        $others = array_filter($started, fn ($exam) => $exam === 'mcs' || $this->hasMarks($examinerId, $exam));
        $exams = array_values(array_unique(array_merge($mine, $visited, $others)));

        return $this->noStore(response()->json([
            'user_id'      => Auth::id(),
            'generated_at' => now()->toIso8601String(),
            'exams'        => $exams,
            'started'      => $started,
            'watch'        => array_values(array_unique(array_merge($mine, $visited, ['mcs']))),
            'pages'        => $this->pageUrls($exams),
            'data'         => $this->candidateUrls($exams, $started),
        ]));
    }

    /** The pages needed to mark and correct marks in these exams. */
    private function pageUrls(array $exams): array
    {
        $paths = ['examiner/dashboard', 'examiner/results'];

        foreach ($exams as $exam) {
            $page = ExaminerExams::EXAMS[$exam][1];
            $paths[] = $page;
            if (isset(self::FCS_PROGRAMMES[$exam])) {
                $paths[] = "{$page}/clinical";
                if (\App\Services\ExamViva::enabled($exam)) {
                    $paths[] = "{$page}/viva";
                }
            }
        }

        $paths[] = 'examiner/profile_settings';
        $paths = array_merge($paths, $this->profilePaths(), $this->resultPaths($exams));

        return array_values(array_unique(array_map(fn ($path) => url($path), $paths)));
    }

    private function hasMarks(int $examinerId, string $exam): bool
    {
        $yearId = User::getCurrentYearId();

        return collect($this->withSandbox(["{$exam}_results"]))->contains(fn ($table) => Schema::hasTable($table)
            && DB::table($table)->where('examiner_id', $examinerId)->where('exam_year', $yearId)->exists());
    }

    /** Each results table followed by its sandbox twin (test_<table>) when that exists. */
    private function withSandbox(array $tables): array
    {
        $all = [];
        foreach ($tables as $table) {
            $all[] = $table;
            if (Schema::hasTable("test_{$table}")) $all[] = "test_{$table}";
        }
        return $all;
    }

    /** The examiner's own profile pages (viewable offline; saving needs a connection). */
    private function profilePaths(): array
    {
        $examinerId = DB::table('examiners')->where('user_id', Auth::id())->value('id');

        return $examinerId ? ["examiner/edit_info/{$examinerId}"] : [];
    }

    /**
     * View / Resubmit pages for each result this examiner has already saved
     * this year (including sandbox test_ marks), so a mark can be reviewed and
     * corrected without a connection.
     */
    private function resultPaths(array $exams): array
    {
        $examinerId = DB::table('examiners')->where('user_id', Auth::id())->value('id');
        $yearId = User::getCurrentYearId();
        if (! $examinerId || ! $yearId) {
            return [];
        }

        $paths = [];

        foreach ($this->withSandbox(array_map(fn ($exam) => "{$exam}_results", array_values(array_intersect(['mcs', 'gs'], $exams)))) as $table) {
            if (! Schema::hasTable($table)) continue;

            $rows = DB::table($table)->where('examiner_id', $examinerId)->where('exam_year', $yearId)
                ->select('candidate_id', 'station_id')->distinct()->get();
            foreach ($rows as $row) {
                $paths[] = "examiner/resubmit/{$row->candidate_id}/{$row->station_id}";
                $paths[] = "examiner/view_results/{$row->candidate_id}/{$row->station_id}";
            }
        }

        foreach ($this->withSandbox(array_values(array_filter(self::FCS_RESULT_TABLES, fn ($table) => in_array(substr($table, 0, -strlen('_results')), $exams, true)))) as $table) {
            if (! Schema::hasTable($table)) continue;

            $rows = DB::table($table)->where('examiner_id', $examinerId)->where('exam_year', $yearId)
                ->select('candidate_id', 'exam_format', 'station_id')->distinct()->get();
            foreach ($rows as $row) {
                $paths[] = "examiner/fcs-resubmit/{$row->candidate_id}";
                $paths[] = "examiner/view_fcs_results/{$row->candidate_id}";
                if (in_array($row->exam_format, ['clinical', 'viva'], true)) {
                    // one Resubmit page for each station marked
                    $paths[] = "examiner/fcs-resubmit/{$row->candidate_id}/{$row->exam_format}/{$row->station_id}";
                }
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * The candidate lists the forms fetch after a group is picked: one URL per group that has candidates of one of
     * these exams in the current exam year. TEST- practice groups only while that exam is not started.
     */
    private function candidateUrls(array $exams, array $started): array
    {
        $yearName = DB::table('years')->where('id', User::getCurrentYearId())->value('year_name');
        if (! $yearName) {
            return [];
        }

        $programmes = self::FCS_PROGRAMMES + ['gs' => self::GS_PROGRAMME, 'mcs' => self::MCS_PROGRAMME];
        $examByProgramme = array_flip(array_intersect_key($programmes, array_flip($exams)));
        $names = DB::table('examiners_groups')->pluck('group_name', 'id');

        $pairs = DB::table('candidates')
            ->whereNotNull('group_id')
            ->whereIn('programme_id', array_keys($examByProgramme))
            ->where('exam_year', $yearName)
            ->select('group_id', 'programme_id')
            ->distinct()
            ->orderBy('group_id')
            ->get();

        // General Surgery candidates also sit in an afternoon group
        if (isset($examByProgramme[self::GS_PROGRAMME]) && Schema::hasColumn('candidates', 'afternoon_group_id')) {
            $pairs = $pairs->merge(DB::table('candidates')->whereNotNull('afternoon_group_id')->where('programme_id', self::GS_PROGRAMME)
                ->where('exam_year', $yearName)->selectRaw('afternoon_group_id as group_id, programme_id')->distinct()->get());
        }

        $urls = [];

        foreach ($pairs as $pair) {
            $group = (int) $pair->group_id;
            $exam = $examByProgramme[(int) $pair->programme_id];
            $name = (string) ($names[$group] ?? '');
            if (strncasecmp($name, 'TEST-', 5) === 0 && (in_array($exam, $started, true) || (isset(self::FCS_PROGRAMMES[$exam]) && strcasecmp($name, 'TEST-PART1') === 0))) {
                continue;
            }
            $urls[] = url(match ($exam) {
                'mcs' => "get-mcs-candidates/{$group}",
                'gs' => "get-gs-candidates/{$group}",
                default => "get-exam-candidates/{$exam}/{$group}",
            });
        }

        return array_values(array_unique($urls));
    }

    /** These responses must never be served from a cache. */
    private function noStore(JsonResponse $response): JsonResponse
    {
        return $response->header('Cache-Control', 'no-store, private');
    }
}
