<?php

namespace App\Http\Controllers;

use App\Services\ApiClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * The "Add / send login" window of the Examiners pages. The work is done by cosecsa-api (internal/examiners/invite/*).
 * Everything here shows or sets passwords, so it all needs examiners.manage, the reading calls too.
 */
class ExaminerInviteController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function options()
    {
        return $this->relay(fn () => $this->api->get('examiners/invite/options'));
    }

    public function search(Request $request)
    {
        return $this->relay(fn () => $this->api->get('examiners/invite/search', ['q' => (string) $request->query('q', '')]));
    }

    // How the chosen people stand now. Nothing is changed.
    public function people(Request $request)
    {
        return $this->relay(fn () => $this->api->post('examiners/invite/people', array_filter(
            $request->only(['draft_email_id', 'examiner_ids', 'user_id', 'trainer_id', 'name', 'email']), fn ($v) => $v !== null && $v !== '')));
    }

    // One person: add if needed, faculty, exams, password, and the e-mail.
    public function send(Request $request)
    {
        $data = array_filter(
            $request->only(['draft_email_id', 'examiner_id', 'user_id', 'trainer_id', 'name', 'email', 'faculty', 'availability', 'password']),
            fn ($v) => $v !== null && $v !== '' && $v !== []
        ) + ['approved' => $request->boolean('approved')];

        return $this->relay(fn () => $this->api->post('examiners/invite/send', $data));
    }

    private function relay(callable $call)
    {
        abort_unless(Auth::user()->hasPermission('examiners.manage'), 403, 'You do not have permission to manage examiners.');

        try {
            $response = $call();
        } catch (ConnectionException $e) {
            return response()->json(['message' => 'The server took too long to answer, so it is not known whether this was done. Search for the person again to see: a login that went out shows as "sent today".'], 504);
        }

        return response()->json($response->json() ?? ['message' => 'No answer from the server.'], $response->status());
    }
}
