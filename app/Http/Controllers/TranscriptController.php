<?php

namespace App\Http\Controllers;

use App\Services\ApiClient;
use Illuminate\Http\Request;

class TranscriptController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function search(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $results = collect();

        if ($q) {
            $response = $this->api->get('transcripts/search', ['q' => $q]);
            $results = collect($response->json('results') ?? []);
        }

        return view('admin.transcripts.search', [
            'header_title' => 'Transcripts',
            'q'            => $q,
            'results'      => $results,
            'history'      => collect($this->api->get('transcripts/history')->json('history') ?? []),
        ]);
    }

    public function searchLive(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        if (! $q) return response()->json([]);

        $response = $this->api->get('transcripts/search-live', ['q' => $q]);
        return response()->json($response->json(), $response->status());
    }

    public function edit($userId)
    {
        $response = $this->api->get("transcripts/{$userId}");

        if ($response->status() === 422) {
            return redirect('admin/transcripts')->with('error', $response->json('message'));
        }

        $data = $response->object();

        return view('admin.transcripts.edit', [
            'header_title'  => 'Issue Transcript',
            'record'        => $data->record,
            'recordExists'  => $data->record_exists ?? false,
            'courses'       => collect($data->courses ?? []),
            'templates'     => collect($data->templates ?? []),
            'userId'        => $userId,
            // certified copies of this transcript, newest first; "current" ones still say what the transcript says now
            'certifications' => ($data->record_exists ?? false) ? ($this->api->get("transcripts/{$userId}/certifications")->json('certifications') ?? []) : [],
        ]);
    }

    // The editor's buttons: Save keeps the details; Certify keeps them and goes on to place the Certified True Copy stamp; Share keeps
    // them, then emails the PDF to the fellow (the certified copy, if one was chosen) and the API keeps the sent copy on their profile.
    public function save(Request $request, $userId)
    {
        $action = in_array($request->input('action'), ['save', 'certify'], true) ? $request->input('action') : 'share';
        $response = $this->api->post("transcripts/{$userId}", $request->except(['_token', 'action', 'certification_id']));

        if ($response->failed()) {
            return back()->withInput()->with('error', $response->json('message') ?? 'Error saving transcript.');
        }
        if ($action === 'save') {
            return redirect("admin/transcripts/edit/{$userId}")->with('success', 'Transcript details saved. It has not been sent to anyone.');
        }
        if ($action === 'certify') {
            return redirect("admin/transcripts/certify/{$userId}");
        }

        $sent = $this->api->post("transcripts/{$userId}/send", array_filter(['certification_id' => $request->input('certification_id')]));

        if ($sent->failed()) {
            return redirect("admin/transcripts/edit/{$userId}")
                ->with('error', 'Transcript details saved, but it was not shared: ' . ($sent->json('message') ?? 'unknown error.'));
        }

        return redirect("admin/transcripts/edit/{$userId}")->with('success', $sent->json('message') ?? 'Transcript shared.');
    }

    public function preview(Request $request, $userId)
    {
        $response = $this->api->post("transcripts/{$userId}/preview", $request->except('_token'));

        if ($response->failed()) {
            return response($response->json('message') ?? 'Could not render the preview.', $response->status());
        }

        return response($response->body(), 200, [
            'Content-Type'  => 'application/pdf',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    // Transcript section of a fellow's profile (loaded when its tab is opened).
    public function profile($userId)
    {
        $data = $this->api->get("transcripts/{$userId}/history")->json();

        return view('admin.transcripts._profile', [
            'userId' => $userId,
            'record' => $data['record'] ?? null,
            'shares' => collect($data['shares'] ?? []),
        ]);
    }

    public function destroy($userId)
    {
        $response = $this->api->delete("transcripts/{$userId}");

        return back()->with($response->failed() ? 'error' : 'success',
            $response->json('message') ?? ($response->failed() ? 'Could not delete the transcript.' : 'Transcript deleted.'));
    }

    public function destroyShare($userId, $dispatchId)
    {
        $response = $this->api->delete("transcripts/{$userId}/shares/{$dispatchId}");

        return back()->with($response->failed() ? 'error' : 'success',
            $response->json('message') ?? ($response->failed() ? 'Could not delete the shared transcript.' : 'Shared transcript deleted.'));
    }

    public function sentCopy(Request $request, $userId)
    {
        $response = $this->api->get("transcripts/{$userId}/copy", $request->only('dispatch'));

        if ($response->failed()) {
            return back()->with('error', $response->json('message') ?? 'No sent transcript found.');
        }

        $filename = 'COSECSA Transcript.pdf';
        if ($cd = $response->header('Content-Disposition')) {
            if (preg_match('/filename="([^"]+)"|filename=([^;\s]+)/', $cd, $m)) {
                $filename = $m[1] ?: $m[2];
            }
        }

        return response($response->body(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
            'Cache-Control'       => 'private, max-age=0, must-revalidate',
        ]);
    }

    public function pdf($userId)
    {
        $response = $this->api->get("transcripts/{$userId}/pdf");

        $filename = "COSECSA Transcript.pdf";
        if ($cd = $response->header('Content-Disposition')) {
            if (preg_match('/filename="([^"]+)"|filename=([^;\s]+)/', $cd, $m)) {
                $filename = $m[1] ?: $m[2];
            }
        }

        return response($response->body(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
            'Cache-Control'       => 'private, max-age=0, must-revalidate',
        ]);
    }
}
