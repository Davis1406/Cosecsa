<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ApiClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Examinations > Exam Simulation. An admin opens the real examiner marking forms and marks as a chosen examiner, or
 * has a whole mock exam filled with sample marks (cosecsa-api), and reads it on the results screens. Every mark goes
 * to sim_<results table>: resultsTable() below is the one place a mark's table is chosen here, and it never names a
 * real one. An exam does not have to be started, and starting or locking it is not touched. Needs examiners.manage.
 */
class ExamSimulationController extends CandidatesController
{
    // exam => [label, programme id, results table, results page, station form heading]
    public const EXAMS = [
        'mcs'                     => ['MCS (Membership)', 10, 'mcs_results', 'exam_results', 'MCS'],
        'gs'                      => ['FCS General Surgery', 2, 'gs_results', 'gs_results', 'General Surgery'],
        'cardiothoracic'          => ['FCS Cardiothoracic Surgery', 1, 'cardiothoracic_results', 'fcs_cardiothoracic_results', 'Cardiothoracic Surgery'],
        'neurosurgery'            => ['FCS Neurosurgery', 3, 'neurosurgery_results', 'fcs_neurosurgery_results', 'Neurosurgery'],
        'orthopaedic'             => ['FCS Orthopaedic Surgery', 4, 'orthopaedic_results', 'fcs_orthopaedics_results', 'Orthopaedic'],
        'ent'                     => ['FCS Otorhinolaryngology (ENT)', 5, 'ent_results', 'fcs_ent_results', 'ENT Surgery'],
        'paediatric_orthopaedics' => ['FCS Paediatric Orthopaedic Surgery', 6, 'paediatric_orthopaedics_results', 'fcs_paediatric_ortho_results', 'Paediatric Orthopaedics'],
        'paediatric'              => ['FCS Paediatric Surgery', 7, 'paediatric_results', 'fcs_paediatric_results', 'Paediatric Surgery'],
        'plastic_surgery'         => ['FCS Plastic Surgery', 8, 'plastic_surgery_results', 'fcs_plastic_surgery_results', 'Plastic Surgery'],
        'urology'                 => ['FCS Urologic Surgery', 9, 'urology_results', 'fcs_urology_results', 'Urology'],
    ];

    public function __construct(private ApiClient $simApi)
    {
        parent::__construct($simApi);
    }

    public function callAction($method, $parameters)
    {
        abort_unless(Auth::user()?->hasPermission('examiners.manage'), 403, 'You do not have permission to manage examiners.');

        return parent::callAction($method, $parameters);
    }

    // ── The seams of the marking code ─────────────────────────────────────

    protected function actingExaminer(): ?object
    {
        return DB::table('examiners')->where('id', (int) request()->route('simExaminer'))->first();
    }

    protected function examMarksAllowed(string $exam, $groupId): bool
    {
        return true;
    }

    protected function resultsTable(string $table, $groupId): ?string
    {
        $sim = 'sim_' . $table;

        return Schema::hasTable($sim) ? $sim : null;   // null: the mark is refused, never saved elsewhere
    }

    protected function candidateSandboxGroup($candidateId): ?int
    {
        return null;
    }

    protected function submissionResponse(Request $request, string $status, string $message, int $httpCode, ?string $redirectTo = null)
    {
        $message = match ($status) {
            'success' => 'Simulated mark saved. Real results are not affected.',
            'duplicate' => 'This examiner already has a simulated mark for that candidate and station. Choose another one, or clear the simulation.',
            default => $message,
        };

        return parent::submissionResponse($request, $status, $message, $httpCode, $redirectTo);
    }

    // ── The simulation page ───────────────────────────────────────────────

    public function simIndex()
    {
        $response = $this->simApi->get('exam-simulation');
        if ($response->failed()) {
            return redirect('admin/exams/setup')->with('error', $response->json('message') ?? 'Could not load the exam simulation.');
        }

        return view('admin.exams.simulation', $response->json() + ['header_title' => 'Exam Simulation']);
    }

    public function simFill(Request $request)
    {
        return $this->relay(fn () => $this->simApi->post('exam-simulation/fill', $request->only('exam_type')));
    }

    public function simClear(Request $request)
    {
        return $this->relay(fn () => $this->simApi->post('exam-simulation/clear', array_filter($request->only('exam_type'))));
    }

    private function relay(callable $call)
    {
        try {
            $response = $call();
        } catch (ConnectionException $e) {
            return response()->json(['message' => 'The server took too long to answer. Reload the page to see what was done.'], 504);
        }

        return response()->json($response->json() ?? ['message' => 'No answer from the server.'], $response->status());
    }

    // ── Marking as an examiner ────────────────────────────────────────────

    // The real marking form, pointed at the simulation. ?group= is offered first.
    public function simForm(Request $request, $simExaminer, $exam, $format = null)
    {
        abort_unless(isset(self::EXAMS[$exam]), 404);
        [$label, $programme, , , $name] = self::EXAMS[$exam];
        $examiner = DB::table('examiners as e')->join('users as u', 'u.id', '=', 'e.user_id')->where('e.id', (int) $simExaminer)->first(['e.id', 'e.examiner_id', 'u.name']);
        abort_unless($examiner, 404);

        $yearId = \App\Models\User::getCurrentYearId();
        $yearName = DB::table('years')->where('id', $yearId)->value('year_name');
        $columns = array_filter(['group_id', 'afternoon_group_id'], fn ($c) => Schema::hasColumn('candidates', $c));
        $used = collect($columns)->flatMap(fn ($c) => DB::table('candidates')->where('programme_id', $programme)->where('exam_year', $yearName)->whereNotNull($c)->pluck($c))->unique();
        $groups = DB::table('examiners_groups')->whereIn('id', $used)->where('group_name', 'not like', 'TEST-%')->orderBy('id')->get();
        $chosen = $groups->firstWhere('id', (int) $request->query('group'));
        $assigned = $chosen ? [$chosen->id] : [];

        $base = "admin/exams/simulation/as/{$examiner->id}";
        $data = ['groups' => $groups, 'sim' => [
            'mark' => url("$base/mark/$exam"), 'candidates' => url("$base/candidates/$exam"), 'examined' => url("$base/examined"),
            'note' => "Marking {$label} as {$examiner->name} ({$examiner->examiner_id}). What you submit is saved as a simulated mark only.",
            'results' => url("admin/exams/simulation/results/$exam"),
        ]];

        if ($exam === 'mcs') {
            $placed = Schema::hasColumn('exams_groups', 'station_number')
                ? DB::table('exams_groups')->where('exm_id', $examiner->id)->where('year_id', $yearId)->whereNotNull('station_number')->pluck('station_number', 'group_id')->all() : [];

            return view('examiner.examiner_form', $data + ['header_title' => 'Simulation: MCS Form', 'stations' => $this->stationsFor('mcs'),
                'examinerGroupIds' => $assigned, 'stationForGroup' => $placed, 'practiceOnly' => false]);
        }
        if ($exam === 'gs') {
            $placed = Schema::hasColumn('exams_groups', 'station_number')
                ? DB::table('exams_groups')->where('exm_id', $examiner->id)->where('year_id', User::getCurrentYearId())->whereNotNull('station_number')->pluck('station_number', 'group_id')->all() : [];

            return view('examiner.general_surgery', $data + \App\Services\GsStations::forForm($this->stationsFor('gs'))
                + ['header_title' => 'Simulation: GS Form', 'examinerGroupIds' => $assigned, 'stationForGroup' => $placed]);
        }
        $format = $format === 'viva' ? 'viva' : 'clinical';
        $formConfig = \App\Services\ExamFormConfig::get($exam, $format);

        return view('examiner.universal_exam_form', $data + ['header_title' => "Simulation: FCS $name - " . ucfirst($format), 'exam_name' => $name, 'exam_type' => $exam,
            'form_type' => $format, 'cases_count' => count($formConfig['cases']), 'programme_id' => $programme, 'stations' => $this->stationsFor($exam, $format),
            'formConfig' => $formConfig, 'assignedGroups' => $assigned]);
    }

    public function simCandidates($simExaminer, $exam, $groupId)
    {
        abort_unless(isset(self::EXAMS[$exam]), 404);

        return match ($exam) {
            'mcs' => $this->getMcsCandidatesByGroup($groupId),
            'gs' => $this->getGsCandidatesByGroup($groupId),
            default => $this->getExamCandidatesByGroup($exam, $groupId),
        };
    }

    public function simExamined(Request $request, $simExaminer, $kind)
    {
        return $this->examinedMarks($request, $kind);
    }

    public function simMark(Request $request, $simExaminer, $exam)
    {
        abort_unless(isset(self::EXAMS[$exam]), 404);
        abort_unless($this->actingExaminer(), 404, 'That examiner does not exist.');

        if ($exam === 'mcs') {
            return $this->storeEvaluation($request);
        }
        if ($exam === 'gs') {
            return $this->storegsEvaluation($request);
        }
        $request->merge(['exam_type' => $exam]);

        return $this->submitExamEvaluation($request);
    }

    // ── Results of the simulation (the real screens over the simulated marks, nothing can be changed) ──

    public function simResults($exam)
    {
        abort_unless(isset(self::EXAMS[$exam]), 404);
        [$label, $programme, $table, $view, $name] = self::EXAMS[$exam];
        $path = match ($exam) { 'mcs' => 'exam-results/mcs', 'gs' => 'exam-results/gs', default => "exam-results/fcs/{$programme}/{$table}" };
        $response = $this->simApi->get($path, ['simulation' => 1]);
        if ($response->failed()) {
            return redirect('admin/exams/simulation')->with('error', $response->json('message') ?? 'Could not load the simulation results.');
        }
        $d = $response->object();
        $j = $response->json() ?? [];
        $data = [
            'header_title' => "Simulation: $label results", 'getResults' => collect($d->results ?? []), 'allYears' => collect($d->all_years ?? []),
            'selectedYearId' => $d->selected_year_id ?? 0, 'selectedYearName' => $d->selected_year_name ?? date('Y'), 'programmeName' => $name,
            'simulation' => $this->simulationView($exam, "$label results from simulated marks. These are not real results, and nothing can be changed here."),
        ];
        if ($exam === 'mcs') {
            $data += ['rows' => $j['rows'] ?? [], 'stations' => $j['stations'] ?? [], 'groups' => $j['groups'] ?? [],
                'passMarks' => $j['pass_marks'] ?? ['total' => null, 'station' => null, 'max_total' => 160], 'analysis' => $j['analysis'] ?? []];
        }

        return view("admin.exams.$view", $data);
    }

    public function simStation($exam, $candidate, $station, $format = null)
    {
        abort_unless(isset(self::EXAMS[$exam]), 404);
        $fcs = ! in_array($exam, ['mcs', 'gs'], true);
        abort_if($fcs && ! in_array($format, ['clinical', 'viva'], true), 404);
        $path = $fcs ? "exam-results/fcs-station/{$candidate}/{$station}/{$format}/" . self::EXAMS[$exam][2] : "exam-results/{$exam}-station/{$candidate}/{$station}";
        $response = $this->simApi->get($path, ['simulation' => 1]);
        $d = $response->successful() ? $response->object() : null;
        if (empty($d->candidate_result) && empty($d->all_results)) {
            return redirect("admin/exams/simulation/results/$exam")->with('error', 'There are no simulated marks for that station.');
        }
        $data = [
            'candidateResult' => $d->candidate_result ?? null, 'allResults' => collect($d->all_results ?? []),
            'header_title' => 'Simulation: station results', 'stations' => collect($d->stations ?? []),
            'simulation' => $this->simulationView($exam, 'Simulated marks at one station. These are not real results.'),
        ];

        return view('admin.exams.' . ($fcs ? 'fcs_station_results' : ($exam === 'gs' ? 'gs_station_results' : 'station_results')), $data);
    }

    private function simulationView(string $exam, string $note): array
    {
        return ['note' => $note, 'results' => url("admin/exams/simulation/results/$exam"), 'station' => url("admin/exams/simulation/results/$exam/station")];
    }
}
