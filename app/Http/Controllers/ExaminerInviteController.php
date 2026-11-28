<?php

namespace App\Http\Controllers;

use App\Services\ApiClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Examiners > Confirm & Send Logins. The work is done by cosecsa-api (internal/examiners/invite/*). */
class ExaminerInviteController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function page(Request $request)
    {
        // opening it needs the same permission as using it
        if (! Auth::user()->hasPermission('examiners.manage')) {
            return redirect('admin/dashboard')->with('error', 'You do not have permission to access that page.');
        }
        $response = $this->api->get('examiners/invite/options');
        if ($response->failed()) {
            return redirect('admin/exams/examiners')->with('error', $response->json('message') ?? 'This page cannot be opened.');
        }

        return view('admin.exams.invite_examiners', [
            'header_title' => 'Confirm & Send Logins',
            'year' => $response->json('year'),
            'drafts' => $response->json('drafts') ?? [],
            // examiners ticked on the Examiners list
            'ids' => array_values(array_filter(array_map('intval', explode(',', (string) $request->query('ids', ''))))),
        ]);
    }

    // What would happen to each pasted line. Nothing is changed.
    public function check(Request $request)
    {
        $response = $this->api->post('examiners/invite/check', array_filter(
            $request->only(['draft_email_id', 'lines', 'examiner_ids']), fn ($v) => $v !== null && $v !== ''));

        return response()->json($response->json() ?? ['message' => 'No answer from the server.'], $response->status());
    }

    // One person: add if needed, confirm, set the password and e-mail the login.
    public function send(Request $request)
    {
        try {
            $response = $this->api->post('examiners/invite/send', [
                'draft_email_id' => (int) $request->input('draft_email_id'),
                'line' => (string) $request->input('line'),
                'availability' => (array) $request->input('availability', []),
                'approved' => $request->boolean('approved'),
                'new_password' => $request->boolean('new_password'),
            ]);
        } catch (ConnectionException $e) {
            return response()->json(['message' => 'The server took too long to answer, so it is not known whether this one went out. Check the list again: anyone sent shows as "sent in the last 24 hours".'], 504);
        }

        return response()->json($response->json() ?? ['message' => 'No answer from the server.'], $response->status());
    }
}
