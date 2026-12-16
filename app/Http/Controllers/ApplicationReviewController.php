<?php

namespace App\Http\Controllers;

use App\Services\ApiClient;
use Illuminate\Http\Request;

/**
 * Reviewing Salesforce applications inside the MIS. One controller, two doors: Country Representatives come in by
 * country-rep/applications (they see only their own countries), the Secretariat by admin/salesforce/review (everything).
 * The API re-checks who is asking; this only picks the mode from the address.
 */
class ApplicationReviewController extends Controller
{
    public function __construct(private ApiClient $api) {}

    private function staff(Request $request): bool
    {
        return $request->is('admin/*');
    }

    private function mode(Request $request): string
    {
        return $this->staff($request) ? 'staff' : 'country_rep';
    }

    private function base(Request $request): string
    {
        return $this->staff($request) ? 'admin/salesforce/review' : 'country-rep/applications';
    }

    public function queue(Request $request)
    {
        $r = $this->api->get('salesforce/review/queue', $request->only(['tile', 'q', 'year', 'programme', 'hospital', 'country', 'late', 'sort']) + ['mode' => $this->mode($request)], 60);
        if ($r->failed()) {
            return redirect($this->staff($request) ? 'admin/salesforce' : 'country-rep/dashboard')->with('error', $r->json('message') ?: 'Could not load the applications.');
        }
        $user = auth()->user();

        return view('review.queue', ['q' => $r->object(), 'base' => $this->base($request), 'staff' => $this->staff($request), 'filters' => $request->only(['tile', 'q', 'year', 'programme', 'hospital', 'country', 'late', 'sort']),
            'header_title' => 'Applications to review', 'userRoles' => $user->getRoles(), 'activeRole' => $user->getActiveRole(), 'photo' => $user->photoUrl()]);
    }

    public function show(Request $request, int $id)
    {
        $r = $this->api->get("salesforce/review/{$id}", $request->only(['tile', 'q', 'year', 'programme', 'hospital', 'country', 'refresh']) + ['mode' => $this->mode($request)], 90);
        if ($r->failed()) {
            return redirect($this->base($request))->with('error', $r->json('message') ?: 'Could not open that application.');
        }

        return view('review.show', ['d' => $r->object(), 'base' => $this->base($request), 'staff' => $this->staff($request), 'filters' => $request->only(['tile', 'q', 'year', 'programme', 'hospital', 'country']),
            'header_title' => 'Review application']);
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
}
