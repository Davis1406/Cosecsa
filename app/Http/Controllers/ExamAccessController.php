<?php

namespace App\Http\Controllers;

use App\Services\ApiClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Examinations > Examiners > Exam Access (admin/exams/access): revoke examiners' sign-in and give it back. The list and the
// rules live in cosecsa-api (internal/examiners/access). Only staff who manage examiners: the page names every examiner,
// so it is not for staff who only view.
class ExamAccessController extends Controller
{
    public function __construct(private ApiClient $api) {}

    private function managersOnly(): void
    {
        abort_unless(Auth::user()?->hasPermission('examiners.manage'), 403, 'Only staff who manage examiners can open Exam Access.');
    }

    public function index()
    {
        $this->managersOnly();
        $response = $this->api->get('examiners/access', [], 90);
        if (! $response->successful()) {
            return redirect('admin/exams/examiners')->with('error', $response->json('message') ?? 'Exam Access could not be loaded.');
        }

        return view('admin.exams.exam_access', $response->json() + ['header_title' => 'Exam Access']);
    }

    public function update(Request $request, string $action)
    {
        $this->managersOnly();
        $response = $this->api->post("examiners/access/{$action}", ['examiner_ids' => array_map('intval', (array) $request->input('examiner_ids', []))], 90);

        return response()->json($response->json() ?? ['message' => 'The change could not be saved.'], $response->status() ?: 502);
    }
}
