<?php

namespace App\Http\Controllers;

use App\Services\ApiClient;
use Illuminate\Http\Request;

// Certifying an uploaded document, a certificate for example (admin/transcripts/documents): upload it, drag the Certified True Copy
// stamp onto it, keep, download and share the certified copy with the Country Co-ordinators. It uses the same page and the same
// share dialog as a certified transcript (TranscriptCertifyController); the rules live in cosecsa-api (internal/transcripts/documents).
class CertifyDocumentController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function index()
    {
        return view('admin.transcripts.documents', [
            'header_title' => 'Certify a Document',
            'documents' => $this->api->get('transcripts/documents')->json('documents') ?? [],
            'canManage' => request()->user()->hasPermission('transcripts.manage'),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate(['file' => 'required|file|max:15360|mimes:pdf,jpg,jpeg,png', 'title' => 'nullable|string|max:150', 'holder_name' => 'nullable|string|max:150'],
            ['file.required' => 'Choose the file to certify.', 'file.mimes' => 'Upload a PDF, or a picture as JPG or PNG.', 'file.max' => 'The file can be 15 MB at most.']);
        $r = $this->api->postWithFile('transcripts/documents', $request->only(['title', 'holder_name']), ['file' => $request->file('file')]);
        if ($r->failed()) {
            return back()->withInput()->with('error', $r->json('message') ?? 'The document could not be uploaded.');
        }

        return redirect('admin/transcripts/documents/' . $r->json('id'));
    }

    public function page($id)
    {
        $r = $this->api->get("transcripts/documents/{$id}");
        if ($r->failed()) {
            return redirect('admin/transcripts/documents')->with('error', 'That document was not found.');
        }
        $d = $r->json('document');
        $name = trim(($d['title'] ?? '') . ' ' . ($d['holder_name'] ? '— ' . $d['holder_name'] : '')) ?: $d['original_name'];

        return view('admin.transcripts.certify', [
            'header_title' => 'Certify a Document', 'userId' => 0, 'name' => $name, 'certifications' => [], 'canManage' => request()->user()->hasPermission('transcripts.manage'),
            'heading' => 'Certify document', 'subtitle' => 'Drag the stamp to where it should go, set the date, then certify. The upload is kept as it was, and the certified copy as it is.',
            'backUrl' => url('admin/transcripts/documents'), 'backLabel' => 'Back to documents',
            'pdfUrl' => url("admin/transcripts/documents/{$id}/pdf"), 'makeUrl' => url("admin/transcripts/documents/{$id}/certify"), 'listUrl' => url("admin/transcripts/documents/{$id}/list"),
        ]);
    }

    public function pdf($id)
    {
        $r = $this->api->get("transcripts/documents/{$id}/file");
        abort_unless($r->successful(), 404, 'That document was not found.');

        return response($r->body(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="document.pdf"', 'Cache-Control' => 'private, max-age=0, must-revalidate']);
    }

    public function certify(Request $request, $id)
    {
        $r = $this->api->post("transcripts/documents/{$id}/certify", $request->only(['date', 'page', 'x', 'y', 'width']), 90);

        return response()->json($r->json() ?? ['message' => 'The certified copy could not be made.'], $r->status() ?: 502);
    }

    public function list($id)
    {
        return response()->json($this->api->get("transcripts/documents/{$id}/certifications")->json() ?? ['certifications' => []]);
    }
}
