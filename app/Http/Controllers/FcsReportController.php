<?php

namespace App\Http\Controllers;

use App\Services\ApiClient;
use App\Services\FcsResultsWorkbook;
use App\Services\PasswordConfirm;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Examinations > FCS Reports (admin/exams/fcs_report/{exam}): an FCS exam's results with the MCS settings (pass mark,
// absent, candidate and group stations, clearing marks), finalizing the results and e-mailing them to the candidates, the
// Excel results sheet and the printable exam report. The
// scoring and the rules live in cosecsa-api (internal/exam-results/report/*). Access follows the examiners permission
// (admin/exams prefix): GET needs view, POST needs manage.
class FcsReportController extends Controller
{
    private const ACTIONS = ['pass-marks', 'scoring', 'questions', 'absent', 'clear', 'group-stations', 'candidate-stations', 'finalize', 'reopen'];

    private const EMAIL_ACTIONS = ['template', 'preview', 'test', 'send'];

    public function __construct(private ApiClient $api) {}

    private function report(string $exam, Request $request): ?array
    {
        $response = $this->api->get("exam-results/report/{$exam}", array_filter(['year_id' => $request->input('year_id')]), 90);

        return $response->successful() ? $response->json() : null;
    }

    private function unavailable()
    {
        return redirect('admin/exams/gs_results')->with('error', 'The results report could not be loaded.');
    }

    public function index(Request $request, string $exam)
    {
        $data = $this->report($exam, $request);

        return $data ? view('admin.exams.fcs_report', $data + ['header_title' => $data['name'] . ' — Results report']) : $this->unavailable();
    }

    public function printable(Request $request, string $exam)
    {
        $data = $this->report($exam, $request);

        return $data ? view('admin.exams.fcs_report_print', $data) : $this->unavailable();
    }

    // The drawer on the results pages: one candidate's stations, each examiner's marks and comments (JSON)
    public function candidate(Request $request, string $exam, int $candidate)
    {
        $response = $this->api->get("exam-results/report/{$exam}/candidate/{$candidate}", array_filter(['year_id' => $request->input('year_id')]), 60);

        return response()->json($response->json() ?? ['message' => 'The candidate summary could not be loaded.'], $response->status() ?: 502);
    }

    // The same drawer on the MCS results page (JSON)
    public function mcsCandidate(Request $request, int $candidate)
    {
        $response = $this->api->get("exam-results/mcs/candidate/{$candidate}", array_filter(['year_id' => $request->input('year_id')]), 60);

        return response()->json($response->json() ?? ['message' => 'The candidate summary could not be loaded.'], $response->status() ?: 502);
    }

    // One candidate's printable score sheet (print, or save as PDF from the print window)
    public function sheet(Request $request, string $exam, int $candidate)
    {
        $response = $this->api->get("exam-results/report/{$exam}/candidate/{$candidate}", array_filter(['year_id' => $request->input('year_id')]), 60);
        if (! $response->successful()) {
            return redirect("admin/exams/fcs_report/{$exam}")->with('error', $response->json('message') ?: 'The score sheet could not be loaded.');
        }
        $data = $response->json();

        return view('admin.exams.fcs_candidate_sheets', $data + ['sheets' => [$data['row']], 'title' => $data['row']['number'] . ' score sheet']);
    }

    // The score sheets of many candidates, one page each: everyone, a result (Pass / Fail), a group, or the ones ticked (ids)
    public function sheets(Request $request, string $exam)
    {
        $data = $this->report($exam, $request);
        if (! $data) {
            return $this->unavailable();
        }
        $ids = collect(explode(',', (string) $request->input('ids')))->map(fn ($v) => (int) $v)->filter()->flip();
        $result = (string) $request->input('result');
        $group = (string) $request->input('group');
        $rows = collect($data['rows'])
            ->filter(fn ($r) => ! $r['absent'] || $result === 'Absent')
            ->when($ids->isNotEmpty(), fn ($c) => $c->filter(fn ($r) => $ids->has($r['id'])))
            ->when($result !== '', fn ($c) => $c->where('result', $result))   // an unknown result matches nobody
            ->when($group !== '', fn ($c) => $c->filter(fn ($r) => $r['group'] === $group || $r['afternoon_group'] === $group))
            ->values()->all();
        if (! $rows) {
            return redirect("admin/exams/fcs_report/{$exam}?year_id=" . (int) $data['year_id'])->with('error', 'No candidates match, so there are no score sheets to print.');
        }

        return view('admin.exams.fcs_candidate_sheets', $data + ['sheets' => $rows, 'title' => $data['name'] . ' score sheets ' . $data['year']]);
    }

    public function excel(Request $request, string $exam)
    {
        $data = $this->report($exam, $request);
        // the second sheet ranks the candidates of every specialty together
        $overall = $data ? $this->api->get('exam-results/report/overall', ['year_id' => $data['year_id']], 90) : null;
        if (! $data || ! $overall->successful()) {
            return $this->unavailable();
        }
        $book = FcsResultsWorkbook::make($data, (array) $overall->json('rows'));
        $name = preg_replace('/[^A-Za-z0-9 ()_-]+/', '', $data['name']) . ' Results ' . $data['year'] . '.xlsx';

        return response()->streamDownload(function () use ($book) {
            $writer = new Xlsx($book);
            // the results of the formulas are saved in the file too, so they show where nothing recalculates (Excel's
            // Protected View, phone and e-mail previews)
            $writer->setPreCalculateFormulas(true);
            $writer->save('php://output');
        }, $name, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Cache-Control' => 'no-store']);
    }

    // The two result e-mails: edit, preview each candidate's, send a test, and send the finalized results
    public function emails(Request $request, string $exam)
    {
        abort_unless($request->user()->hasPermission('examiners.manage'), 403);
        $response = $this->api->get("exam-results/report/{$exam}/emails", array_filter(['year_id' => $request->input('year_id')]), 90);
        if (! $response->successful()) {
            return redirect("admin/exams/fcs_report/{$exam}")->with('error', $response->json('message') ?: 'The result e-mails could not be loaded.');
        }
        $data = $response->json();

        return view('admin.exams.fcs_result_emails', $data + ['header_title' => $data['name'] . ' — Result e-mails']);
    }

    public function emailAction(Request $request, string $exam, string $do)
    {
        abort_unless(in_array($do, self::EMAIL_ACTIONS, true), 404);
        $response = $this->api->post("exam-results/report/{$exam}/emails/{$do}",
            $request->only(['year_id', 'kind', 'subject', 'body', 'venue', 'candidate_id', 'to', 'candidate_ids', 'again', 'copy']), 150);

        return response()->json($response->json() ?? ['message' => 'The server did not answer. Reload the page to see what was done.'], $response->status() ?: 502);
    }

    public function update(Request $request, string $exam, string $action)
    {
        abort_unless(in_array($action, self::ACTIONS, true), 404);
        // clearing marks, finalizing and reopening (not the count asked for first) take the user's own password
        $confirm = ['clear' => ['clear marks', 'Nothing was cleared.'], 'finalize' => ['finalize the results', 'Nothing was finalized.'], 'reopen' => ['reopen the results', 'Nothing was changed.']];
        if (isset($confirm[$action]) && ! $request->boolean('dry_run') && ($refused = PasswordConfirm::refused($request, ...$confirm[$action]))) {
            return $refused;
        }
        $response = $this->api->post("exam-results/report/{$exam}/{$action}",
            $request->only(['year_id', 'total_pass_mark', 'candidate_ids', 'absent', 'scope', 'station', 'group_id', 'dry_run', 'stations', 'mode', 'scoring', 'clinical', 'viva', 'expect_pass', 'expect_fail']), 90);

        return response()->json($response->json() ?? ['message' => 'The change could not be saved.'], $response->status() ?: 502);
    }
}
