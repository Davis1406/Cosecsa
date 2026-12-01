<?php

namespace App\Http\Controllers;

use App\Services\ApiClient;
use App\Services\FcsResultsWorkbook;
use App\Services\PasswordConfirm;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Examinations > FCS Reports (admin/exams/fcs_report/{exam}): an FCS exam's results with the MCS settings (pass mark,
// absent, candidate and group stations, clearing marks), the Excel results sheet and the printable exam report. The
// scoring and the rules live in cosecsa-api (internal/exam-results/report/*). Access follows the examiners permission
// (admin/exams prefix): GET needs view, POST needs manage.
class FcsReportController extends Controller
{
    private const ACTIONS = ['pass-marks', 'scoring', 'questions', 'absent', 'clear', 'group-stations', 'candidate-stations'];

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

    public function update(Request $request, string $exam, string $action)
    {
        abort_unless(in_array($action, self::ACTIONS, true), 404);
        // clearing marks (not the count asked for first) takes the user's own password
        if ($action === 'clear' && ! $request->boolean('dry_run') && ($refused = PasswordConfirm::refused($request))) {
            return $refused;
        }
        $response = $this->api->post("exam-results/report/{$exam}/{$action}",
            $request->only(['year_id', 'total_pass_mark', 'candidate_ids', 'absent', 'scope', 'station', 'group_id', 'dry_run', 'stations', 'mode', 'scoring', 'clinical', 'viva']), 90);

        return response()->json($response->json() ?? ['message' => 'The change could not be saved.'], $response->status() ?: 502);
    }
}
