<?php

namespace App\Http\Controllers;

use App\Services\ApiClient;
use Illuminate\Http\Request;

// Examinations > Missing marks reminder (admin/exams/missing_marks): the examiners whose FCS marks are not showing, and the
// reminder e-mailed to the ones picked. Who is missing and the sending live in cosecsa-api (internal/exam-results/missing-marks).
// Access follows the examiners permission (admin/exams prefix): GET needs view, POST needs manage.
class ExamMissingMarksController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function index()
    {
        $response = $this->api->get('exam-results/missing-marks', [], 90);
        if (! $response->successful()) {
            return redirect('admin/exams/examiners')->with('error', 'The list of missing marks could not be loaded.');
        }

        return view('admin.exams.missing_marks', $response->json() + ['header_title' => 'Missing marks reminder']);
    }

    public function preview(Request $request)
    {
        return $this->forward('preview', $request);
    }

    public function send(Request $request)
    {
        return $this->forward('send', $request);
    }

    // an examiner who is not examining: off the reminder list, or back on it
    public function unavailable(Request $request)
    {
        return $this->forward('unavailable', $request);
    }

    private function forward(string $action, Request $request)
    {
        $response = $this->api->post("exam-results/missing-marks/{$action}", $request->only(['examiner_id', 'exam', 'subject', 'body', 'again', 'unavailable']), 90);

        return response()->json($response->json() ?? ['message' => 'No answer from the server.'], $response->status() ?: 502);
    }
}
