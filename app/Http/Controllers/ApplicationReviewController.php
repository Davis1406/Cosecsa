<?php

namespace App\Http\Controllers;

use App\Services\ApiClient;
use Illuminate\Http\Request;

/**
 * Reviewing Salesforce applications inside the MIS. One controller, three doors: Country Representatives come in by
 * country-rep/applications (they see only their own countries), Programme Directors by programme-director/applications (only the applications
 * to their hospital, and only where the country has no working Country Representative), the Secretariat by admin/salesforce/review (everything).
 * The API re-checks who is asking; this only picks the mode from the address.
 */
class ApplicationReviewController extends Controller
{
    public function __construct(private ApiClient $api) {}

    private function staff(Request $request): bool
    {
        return $request->is('admin/*');
    }

    private function pd(Request $request): bool
    {
        return $request->is('programme-director/*');
    }

    private function mode(Request $request): string
    {
        return $this->staff($request) ? 'staff' : ($this->pd($request) ? 'programme_director' : 'country_rep');
    }

    private function base(Request $request): string
    {
        return $this->staff($request) ? 'admin/salesforce/review' : ($this->pd($request) ? 'programme-director/applications' : 'country-rep/applications');
    }

    private function home(Request $request): string
    {
        return $this->staff($request) ? 'admin/salesforce' : ($this->pd($request) ? 'programme-director/dashboard' : 'country-rep/dashboard');
    }

    /**
     * For a Programme Director: are applications shared with them (their country has no Country Representative with a login)?
     * Asked of the API (which owns that rule) and remembered for a few minutes, for the menu and the dashboard.
     */
    public static function sharedWithProgrammeDirector(): ?object
    {
        $id = auth()->id();
        if (! $id) {
            return null;
        }
        $a = \Illuminate\Support\Facades\Cache::remember("rv_pd_access_{$id}", 600, function () {
            $r = app(ApiClient::class)->get('salesforce/review/access', ['mode' => 'programme_director'], 20);

            return $r->successful() ? $r->json() : ['allowed' => false, 'waiting' => 0];
        });

        return ! empty($a['allowed']) ? (object) $a : null;
    }

    public function queue(Request $request)
    {
        $r = $this->api->get('salesforce/review/queue', $request->only(['tile', 'q', 'year', 'programme', 'hospital', 'country', 'late', 'sort']) + ['mode' => $this->mode($request)], 60);
        if ($r->failed()) {
            return redirect($this->home($request))->with('error', $r->json('message') ?: 'Could not load the applications.');
        }
        $user = auth()->user();

        return view('review.queue', ['tourSeen' => (bool) $r->json('tour_seen'), 'q' => $r->object(), 'base' => $this->base($request), 'home' => $this->home($request), 'pd' => $this->pd($request), 'staff' => $this->staff($request), 'filters' => $request->only(['tile', 'q', 'year', 'programme', 'hospital', 'country', 'late', 'sort']),
            'header_title' => 'Applications to review', 'userRoles' => $user->getRoles(), 'activeRole' => $user->getActiveRole(), 'photo' => $user->photoUrl()]);
    }

    public function show(Request $request, int $id)
    {
        $r = $this->api->get("salesforce/review/{$id}", $request->only(['tile', 'q', 'year', 'programme', 'hospital', 'country', 'refresh']) + ['mode' => $this->mode($request)], 90);
        if ($r->failed()) {
            return redirect($this->base($request))->with('error', $r->json('message') ?: 'Could not open that application.');
        }

        return view('review.show', ['tourSeen' => (bool) $r->json('tour_seen'), 'd' => $r->object(), 'base' => $this->base($request), 'staff' => $this->staff($request), 'filters' => $request->only(['tile', 'q', 'year', 'programme', 'hospital', 'country']),
            'header_title' => 'Review application', 'home' => $this->home($request), 'pd' => $this->pd($request)]);
    }

    // ── The "Show me around" tour: remembered on the server, so the Secretariat can reset it ─────────────

    /** The person closed the tour. Never recorded while the Secretariat is looking in as someone: that would use up their tour. */
    public function tourSeen(Request $request)
    {
        if (! session('impersonator_id') && ! $this->staff($request)) {
            $this->api->post('salesforce/review/tour/seen', ['page' => $request->input('page') === 'show' ? 'show' : 'queue', 'mode' => $this->mode($request)]);
        }

        return response()->json(['ok' => true]);
    }

    public function tourPeople(Request $request)
    {
        abort_unless($this->staff($request), 403);
        $r = $this->api->get('salesforce/review/tour', ['mode' => 'staff']);

        return response()->json($r->json() ?: ['people' => []], $r->status() ?: 502);
    }

    public function tourReset(Request $request)
    {
        abort_unless($this->staff($request), 403);
        $r = $this->api->post('salesforce/review/tour/reset', array_filter(['user_id' => $request->input('user_id')]) + ['mode' => 'staff']);

        return response()->json($r->json() ?: ['message' => 'Could not reset.'], $r->status() ?: 502);
    }

    /** Secretariat: add the applicant's reply to a question (the documents asked for, and a note) to the application. */
    public function reply(Request $request, int $id)
    {
        abort_unless($this->staff($request), 403);
        $request->validate(['files' => 'nullable|array|max:10', 'files.*' => 'file|max:20480', 'note' => 'nullable|string|max:4000']);

        $r = $this->api->postWithFile("salesforce/review/{$id}/reply", ['note' => $request->input('note'), 'mode' => 'staff'], ['files' => array_values($request->file('files', []))]);
        $back = redirect($this->base($request) . "/{$id}?" . http_build_query($request->only(['tile', 'q', 'year', 'programme', 'hospital', 'country'])));
        if ($r->failed()) {
            $errors = $r->json('errors');

            return $back->with('error', $errors ? collect($errors)->flatten()->first() : ($r->json('message') ?: 'The reply could not be added.'));
        }
        $n = (int) $r->json('files');

        return $back->with('success', 'Reply added' . ($n ? " ({$n} document" . ($n === 1 ? '' : 's') . ')' : '') . '. The Country Representative sees it at the top of their list.');
    }

    /** Secretariat: e-mail the applicant a question about their application (the e-mail goes out in the sender's name). */
    public function messageApplicant(Request $request, int $id)
    {
        abort_unless($this->staff($request), 403);
        $request->validate(['subject' => 'required|string|max:200', 'body' => 'required|string|max:8000']);

        $r = $this->api->post("salesforce/review/{$id}/message", ['subject' => $request->input('subject'), 'body' => $request->input('body'), 'mode' => 'staff'], 60);
        $back = redirect($this->base($request) . "/{$id}?" . http_build_query($request->only(['tile', 'q', 'year', 'programme', 'hospital', 'country'])));
        if ($r->failed()) {
            $errors = $r->json('errors');

            return $back->with('error', $errors ? collect($errors)->flatten()->first() : ($r->json('message') ?: 'The e-mail could not be sent.'))->withInput();
        }

        return $back->with('success', 'E-mailed to ' . $r->json('to') . '. A copy is in your inbox, and their reply will arrive there too: add it to the application when it comes.');
    }

    public function refresh(Request $request, int $id)
    {
        $this->api->post("salesforce/review/{$id}/refresh", ['mode' => $this->mode($request)], 90);

        return redirect($this->base($request) . "/{$id}?" . http_build_query($request->only(['tile', 'q', 'year', 'programme', 'hospital', 'country']) + ['refresh' => 1]))->with('success', 'Read again from Salesforce.');
    }

    /** Called by the page (fetch): answers JSON so the reviewer is not taken away from what they are doing. */
    public function decide(Request $request, int $id)
    {
        $r = $this->api->post("salesforce/review/{$id}/decision", $request->only(['decision', 'reason', 'comment']) + ['mode' => $this->mode($request)], 90);
        if ($r->failed()) {
            return response()->json(['message' => $r->json('message') ?: 'The decision could not be saved.'], $r->status() ?: 500);
        }

        return response()->json(['review' => $r->json('review')]);
    }

    public function undo(Request $request, int $reviewId)
    {
        $r = $this->api->post("salesforce/review/reviews/{$reviewId}/undo", ['mode' => $this->mode($request)]);
        if ($request->expectsJson()) {
            return response()->json(['cancelled' => (bool) $r->json('cancelled')], $r->failed() ? 422 : 200);
        }

        return back()->with($r->successful() && $r->json('cancelled') ? 'success' : 'error', $r->successful() && $r->json('cancelled') ? 'The decision was taken back.' : 'That decision has already been sent to Salesforce.');
    }

    /** Staff: send what is waiting to Salesforce now. */
    public function push(Request $request, ?int $reviewId = null)
    {
        $r = $this->api->post('salesforce/review/push' . ($reviewId ? "/{$reviewId}" : ''), ['mode' => 'staff'], 180);

        return back()->with($r->successful() ? 'success' : 'error', $r->successful()
            ? ($reviewId ? 'Sent to Salesforce.' : (int) $r->json('sent') . ' decision(s) sent to Salesforce.')
            : ($r->json('message') ?: 'Could not send to Salesforce.'));
    }

    /** A document, passed through so it opens in the page's own viewer (the browser is never given a Salesforce address). */
    public function file(Request $request, int $fileId)
    {
        $r = $this->api->get("salesforce/review/files/{$fileId}", ['mode' => $this->mode($request), 'download' => $request->boolean('download') ? 1 : 0], 120);
        if ($r->failed()) {
            abort($r->status() ?: 502, $r->json('message') ?: 'The document could not be opened.');
        }

        return response($r->body(), 200, [
            'Content-Type' => $r->header('Content-Type') ?: 'application/octet-stream',
            'Content-Disposition' => $r->header('Content-Disposition') ?: 'inline',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    // ── Secretariat: take the list out, remind the reviewers ─────────────────────────────────────────────

    /** The list as the Secretariat is looking at it (same filters), as a spreadsheet-friendly CSV. */
    public function exportList(Request $request)
    {
        abort_unless($this->staff($request), 403);
        $r = $this->api->get('salesforce/review/queue', $request->only(['tile', 'q', 'year', 'programme', 'hospital', 'country', 'late', 'sort']) + ['mode' => 'staff'], 60);
        abort_if($r->failed(), 502, 'Could not read the list.');
        $rows = $r->json('rows') ?? [];

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Applicant', 'E-mail', 'Application', 'Country', 'Hospital', 'Programme', 'Level', 'Applied', 'Days waiting', 'Stage']);
            foreach ($rows as $a) {
                fputcsv($out, [$a['applicant_name'] ?: $a['name'], $a['applicant_email'], $a['name'], $a['country'], $a['hospital_name'], $a['programme_name'], $a['application_level'] ?? '', $a['date_of_application'], $a['waiting_days'] ?? '', $a['effective_stage']]);
            }
            fclose($out);
        }, 'applications-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** The documents of that list in one zip (what is already on the server), with the list inside it. */
    public function exportDocuments(Request $request)
    {
        abort_unless($this->staff($request), 403);
        $r = $this->api->get('salesforce/review/export/documents', $request->only(['tile', 'q', 'year', 'programme', 'hospital', 'country', 'late']) + ['mode' => 'staff'], 300);
        if ($r->failed()) {
            return back()->with('error', $r->json('message') ?: 'The documents could not be packed.');
        }

        return response($r->body(), 200, ['Content-Type' => 'application/zip', 'Content-Disposition' => 'attachment; filename="applications-' . now()->format('Y-m-d') . '.zip"']);
    }

    /** The page where the reminder is written, previewed, copied to other channels and sent. */
    public function remindPage(Request $request)
    {
        abort_unless($this->staff($request), 403);
        $r = $this->api->get('salesforce/review/reminders', ['mode' => 'staff'], 60);
        if ($r->failed()) {
            return redirect('admin/salesforce/review')->with('error', $r->json('message') ?: 'Could not load the reminders.');
        }

        return view('review.remind', ['d' => $r->json(), 'header_title' => 'Remind reviewers', 'me' => auth()->user()?->name]);
    }

    public function addRecipient(Request $request)
    {
        abort_unless($this->staff($request), 403);
        $r = $this->api->post('salesforce/review/reminders/recipients', $request->only(['country', 'email', 'name', 'role']) + ['mode' => 'staff']);

        return response()->json($r->json() ?: ['message' => 'Could not add that person.'], $r->status() ?: 502);
    }

    public function removeRecipient(Request $request)
    {
        abort_unless($this->staff($request), 403);
        $r = $this->api->post('salesforce/review/reminders/recipients/remove', $request->only(['country', 'email']) + ['mode' => 'staff']);

        return response()->json($r->json() ?: ['message' => 'Could not take that person off.'], $r->status() ?: 502);
    }

    /** Who would be reminded, and the e-mail as it would go (JSON for the box on the page). */
    public function reminders(Request $request)
    {
        abort_unless($this->staff($request), 403);
        $r = $this->api->get('salesforce/review/reminders', ['mode' => 'staff'], 60);

        return response()->json($r->json() ?: ['message' => 'Could not load the reminders.'], $r->status() ?: 502);
    }

    public function sendReminders(Request $request)
    {
        abort_unless($this->staff($request), 403);
        $data = $request->validate(['keys' => 'required_without:selected|array', 'keys.*' => 'string', 'selected' => 'sometimes|array|min:1|max:300', 'selected.*.key' => 'required|string|max:200', 'selected.*.email' => 'required|string|max:190', 'subject' => 'required|string|max:250', 'body' => 'required|string', 'test' => 'sometimes|boolean', 'again' => 'sometimes|boolean',
            'credentials' => 'sometimes|in:new,all', 'joint_subject' => 'nullable|string|max:250', 'joint_body' => 'nullable|string|max:10000']);
        $r = $this->api->post('salesforce/review/reminders', $data + ['mode' => 'staff'], 120);

        return response()->json($r->json() ?: ['message' => 'The reminders could not be sent.'], $r->status() ?: 502);
    }
}
