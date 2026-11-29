<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;

// Thin wrapper around Laravel's HTTP client for server-to-server calls
// to api.cosecsamis.org. All requests carry the internal machine token.
class ApiClient
{
    private string $baseUrl;
    private ?string $token;
    private ?string $host;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.cosecsa_api.url'), '/');
        $this->token   = config('services.cosecsa_api.token');
        $this->host    = config('services.cosecsa_api.host');
    }

    // $timeout: seconds; raise it only for a call known to take long (e.g. one over every recipient of an e-mail).
    public function get(string $path, array $query = [], int $timeout = 30): Response
    {
        return $this->pending()
            ->timeout($timeout)
            ->get($this->url($path), $query);
    }

    /**
     * Several GETs to the same path, sent concurrently. Returns responses
     * keyed like $queries; a request that couldn't connect comes back as
     * null rather than a Response.
     */
    public function getMany(string $path, array $queries): array
    {
        $headers = $this->actorHeaders() + $this->hostHeader();

        $responses = Http::pool(fn (Pool $pool) => collect($queries)->map(
            fn ($query, $key) => $pool->as((string) $key)
                ->withToken($this->token)->withHeaders($headers)->timeout(30)
                ->get($this->url($path), $query)
        )->all());

        return collect($queries)->mapWithKeys(fn ($q, $key) => [
            $key => ($responses[(string) $key] ?? null) instanceof Response ? $responses[(string) $key] : null,
        ])->all();
    }

    /**
     * GETs to different paths, sent concurrently: ['key' => [path, query]].
     * Returns responses keyed the same way; one that couldn't connect is null.
     */
    public function getAll(array $requests): array
    {
        $headers = $this->actorHeaders() + $this->hostHeader();

        $responses = Http::pool(fn (Pool $pool) => collect($requests)->map(
            fn ($req, $key) => $pool->as((string) $key)
                ->withToken($this->token)->withHeaders($headers)->timeout(30)
                ->get($this->url($req[0]), $req[1] ?? [])
        )->all());

        return collect($requests)->mapWithKeys(fn ($r, $key) => [
            $key => ($responses[(string) $key] ?? null) instanceof Response ? $responses[(string) $key] : null,
        ])->all();
    }

    public function post(string $path, array $data = [], int $timeout = 30): Response
    {
        return $this->pending()
            ->timeout($timeout)
            ->post($this->url($path), $data);
    }

    public function put(string $path, array $data = []): Response
    {
        return $this->pending()
            ->timeout(30)
            ->put($this->url($path), $data);
    }

    public function delete(string $path): Response
    {
        return $this->pending()
            ->timeout(30)
            ->delete($this->url($path));
    }

    // Multipart upload of one large file (e.g. a course video), streamed from
    // disk instead of read into memory like postWithFile() does.
    public function postStream(string $path, array $data, string $field, UploadedFile $file, int $timeout = 600): Response
    {
        $request = $this->pending()->timeout($timeout)->asMultipart()
            ->attach($field, fopen($file->getRealPath(), 'r'), $file->getClientOriginalName());

        foreach ($data as $key => $value) {
            if ($value !== null && $value !== '') {
                $request = $request->attach($key, (string) $value);
            }
        }

        return $request->post($this->url($path));
    }

    // Multipart upload: sends scalar $data fields + one or more $files.
    // $files values may be a single UploadedFile OR an array keyed by ID
    // (e.g. ['cv' => [123 => $file1, 456 => $file2]]) for bulk forms.
    public function postWithFile(string $path, array $data = [], array $files = []): Response
    {
        $request = $this->pending()->timeout(60)->asMultipart();

        foreach ($data as $key => $value) {
            if ($value === null) continue;

            if (is_array($value)) {
                // Recursively attach nested arrays using bracket notation
                // e.g. examination_years[] or year_programme[2024][] or year_role[2024][Specialty]
                $request = $this->attachArray($request, $key, $value);
            } elseif ($value !== '' && $value !== '0' && $value !== 0 && $value !== false) {
                // Skip falsy scalars. Laravel's attach() stores each part through
                // array_filter(), which drops the 'contents' key for any falsy value
                // ('', '0', 0, false) — Guzzle then throws "A 'contents' key is
                // required" (a 500). The API treats an absent field as unchanged/null,
                // so it's safe — and necessary — to omit them.
                $request = $request->attach($key, (string) $value);
            }
        }

        foreach ($files as $fieldName => $file) {
            if ($file instanceof UploadedFile) {
                $contents = file_get_contents($file->getRealPath());
                if ($contents !== false && $contents !== '') {
                    $request = $request->attach(
                        $fieldName,
                        $contents,
                        $file->getClientOriginalName()
                    );
                }
            } elseif (is_array($file)) {
                foreach ($file as $key => $nestedFile) {
                    if ($nestedFile instanceof UploadedFile && $nestedFile->isValid()) {
                        $contents = file_get_contents($nestedFile->getRealPath());
                        if ($contents !== false && $contents !== '') {
                            $request = $request->attach(
                                "{$fieldName}[{$key}]",
                                $contents,
                                $nestedFile->getClientOriginalName()
                            );
                        }
                    }
                }
            }
        }

        return $request->post($this->url($path));
    }

    // Like get() but bypasses the internal token — for public API endpoints.
    public function getPublic(string $path, array $query = []): Response
    {
        return Http::withHeaders($this->hostHeader())->timeout(30)->get($this->publicUrl($path), $query);
    }

    // Like post() but bypasses the internal token — for public API endpoints.
    public function postPublic(string $path, array $data = []): Response
    {
        return Http::withHeaders($this->hostHeader())->timeout(30)->post($this->publicUrl($path), $data);
    }

    // Recursively attach a (possibly nested) array as multipart fields.
    // Scalar leaves become individual attach() calls with bracket-notation keys,
    // preserving the exact same structure PHP's $_POST would reconstruct on the
    // receiving end (e.g. year_role[2024][General Surgery] => 'Examiner').
    private function attachArray($request, string $key, array $value)
    {
        foreach ($value as $subKey => $subValue) {
            $fullKey = "{$key}[{$subKey}]";
            if (is_array($subValue)) {
                $request = $this->attachArray($request, $fullKey, $subValue);
            } elseif ($subValue !== null && $subValue !== '' && $subValue !== '0' && $subValue !== 0 && $subValue !== false) {
                $request = $request->attach($fullKey, (string) $subValue);
            }
        }
        return $request;
    }

    // Every internal-token request also carries who, in the MIS session, is
    // actually making it — the API has no Sanctum-authenticated user of its
    // own on these machine-token calls (see InternalTokenAuth), so without
    // this every write the API performs would be attributed to nobody in
    // the System Logs "Changes" tab (App\Services\SystemLogger on this side,
    // its cosecsa-api counterpart on the other).
    private function pending()
    {
        return Http::withToken($this->token)
            ->withHeaders($this->actorHeaders() + $this->hostHeader());
    }

    private function actorHeaders(): array
    {
        return Auth::check()
            ? ['X-Actor-Id' => Auth::id(), 'X-Actor-Name' => Auth::user()->name]
            : [];
    }

    // When COSECSA_API_URL points at the loopback vhost (http://127.0.0.1:8081,
    // same server, no TLS handshake per call) the API still has to see its own
    // hostname.
    private function hostHeader(): array
    {
        return $this->host ? ['Host' => $this->host] : [];
    }

    private function publicUrl(string $path): string
    {
        return $this->baseUrl . '/api/' . ltrim($path, '/');
    }

    private function url(string $path): string
    {
        // No trailing slash: Apache answers 'x/' with a 301 to the public
        // http:// host, which would leave the loopback and drop the token.
        return $this->baseUrl . '/api/internal/' . trim($path, '/');
    }
}
