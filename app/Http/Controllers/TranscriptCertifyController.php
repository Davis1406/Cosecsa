<?php

namespace App\Http\Controllers;

use App\Services\ApiClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Certifying a transcript (admin/transcripts/certify/{userId}): the "Certified True Copy of the Original" stamp and a date placed
// where the user drags it, the certified copy kept, downloaded and shared with Country Representatives, who open it from their page
// (country-rep/certified/{id}). The stamping and the rules live in cosecsa-api (internal/transcripts/…).
class TranscriptCertifyController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function page($userId)
    {
        $edit = $this->api->get("transcripts/{$userId}");
        if ($edit->status() === 422 || ! ($edit->json('record_exists') ?? false)) {
            return redirect("admin/transcripts/edit/{$userId}")->with('error', 'Save the transcript details first (Share Transcript), then certify it.');
        }
        $certs = $this->api->get("transcripts/{$userId}/certifications")->json('certifications') ?? [];

        return view('admin.transcripts.certify', [
            'header_title' => 'Certify Transcript',
            'userId' => $userId,
            'name' => $edit->json('record.full_name'),
            'certifications' => $certs,
            'canManage' => request()->user()->hasPermission('transcripts.manage'),
        ]);
    }

    public function stamp(Request $request, $userId)
    {
        $r = $this->api->get("transcripts/{$userId}/certify/stamp", ['date' => (string) $request->query('date')]);

        return $r->successful()
            ? response($r->body(), 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'private, max-age=3600'])
            : response($r->json('message') ?? 'The stamp could not be drawn.', $r->status() ?: 502);
    }

    public function certify(Request $request, $userId)
    {
        $r = $this->api->post("transcripts/{$userId}/certify", $request->only(['date', 'page', 'x', 'y', 'width']), 90);

        return response()->json($r->json() ?? ['message' => 'The certified copy could not be made.'], $r->status() ?: 502);
    }

    public function list($userId)
    {
        return response()->json($this->api->get("transcripts/{$userId}/certifications")->json() ?? ['certifications' => []]);
    }

    public function countryReps()
    {
        return response()->json($this->api->get('transcripts/certify/country-reps')->json() ?? ['country_reps' => []]);
    }

    public function share(Request $request, $id)
    {
        $r = $this->api->post("transcripts/certified/{$id}/share", $request->only(['user_ids', 'note']));

        return response()->json($r->json() ?? ['message' => 'It could not be shared.'], $r->status() ?: 502);
    }

    public function unshare($id, $userId)
    {
        $r = $this->api->delete("transcripts/certified/{$id}/share/{$userId}");

        return response()->json($r->json() ?? ['message' => 'It could not be changed.'], $r->status() ?: 502);
    }

    // staff: the certified copy
    public function file($id)
    {
        return $this->pdf($this->api->get("transcripts/certified/{$id}/file"));
    }

    // a Country Representative: only a copy that was shared with them
    public function repFile(Request $request, $id)
    {
        $uid = (int) $request->user()->id;
        abort_unless(DB::table('transcript_certification_shares')->where('certification_id', (int) $id)->where('shared_with', $uid)->exists(), 404);

        return $this->pdf($this->api->get("transcripts/certified/{$id}/file", ['as' => $uid]));
    }

    private function pdf($response)
    {
        abort_unless($response->successful(), 404, 'That certified copy was not found.');
        $filename = 'COSECSA Transcript (Certified).pdf';
        if (preg_match('/filename="([^"]+)"/', (string) $response->header('Content-Disposition'), $m)) {
            $filename = $m[1];
        }

        return response($response->body(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }
}
