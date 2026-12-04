<?php

namespace App\Http\Controllers;

use App\Services\ApiClient;
use App\Services\PasswordConfirm;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

// Fellows > Promote graduates (admin/associates/fellows/graduates): the candidates who passed an FCS exam, per specialty, to select
// and promote to Fellows by examination, with an optional check against a list (an Excel sheet or pasted names). The rules live in
// cosecsa-api (internal/fellows/graduates). Access follows the fellows permission (GET needs view, POST needs manage).
class FellowGraduatesController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function index(Request $request)
    {
        $response = $this->api->get('fellows/graduates', array_filter(['year_id' => $request->input('year_id')]), 120);
        if (! $response->successful()) {
            return redirect('admin/associates/fellows/list')->with('error', $response->json('message') ?: 'The graduates could not be loaded.');
        }
        $data = $response->json();

        return view('admin.associates.fellows.graduates', $data + ['header_title' => 'Promote graduates to Fellows', 'canManage' => $request->user()->hasPermission('fellows.manage')]);
    }

    // POST …/compare {year_id, exam, text | file}: the names in a list, checked against the graduates of one specialty
    public function compare(Request $request)
    {
        $request->validate(['exam' => 'required|string', 'text' => 'nullable|string|max:60000', 'file' => 'nullable|file|max:2048|mimes:xlsx,xls,csv,txt']);
        $entries = $request->hasFile('file') ? $this->fromFile($request->file('file')->getRealPath(), (string) $request->input('specialty')) : $this->fromText((string) $request->input('text'));
        if (! $entries) {
            return response()->json(['message' => 'No names were found in the list. Paste one name per line, or upload a sheet with a Name column.'], 422);
        }
        $response = $this->api->post('fellows/graduates/compare', ['year_id' => $request->input('year_id'), 'exam' => $request->input('exam'), 'entries' => $entries], 90);

        return response()->json(($response->json() ?? ['message' => 'The check could not be made.']) + ['read' => count($entries)], $response->status() ?: 502);
    }

    // POST …/promote {year_id, exam, candidate_ids[], tentative, meeting, graduation_date, current_password}
    public function promote(Request $request)
    {
        if ($refused = PasswordConfirm::refused($request, 'promote the graduates', 'Nobody was promoted.')) {
            return $refused;
        }
        $response = $this->api->post('fellows/graduates/promote', $request->only(['year_id', 'exam', 'candidate_ids', 'tentative', 'meeting', 'graduation_date']), 150);

        return response()->json($response->json() ?? ['message' => 'The server did not answer. Reload the page to see what was done.'], $response->status() ?: 502);
    }

    // one name per line; "name, country" or "name<TAB>country" gives the country too
    private function fromText(string $text): array
    {
        $out = [];
        foreach (preg_split('/\R/', $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = array_values(array_filter(array_map('trim', preg_split('/\t|;|,/', $line)), fn ($p) => $p !== ''));
            $out[] = ['name' => $parts[0] ?? $line, 'country' => $parts[1] ?? null];
        }

        return array_slice($out, 0, 500);
    }

    // a sheet: the Name (and Country, Specialty) columns by their headings, else the first text column (after a list number)
    private function fromFile(string $path, string $specialty): array
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $rows = $reader->load($path)->getActiveSheet()->toArray(null, true, true, false);
        $text = fn ($v) => trim((string) $v);
        $head = null;
        foreach (array_slice($rows, 0, 10, true) as $i => $row) {
            $cols = array_map(fn ($c) => Str::lower($text($c)), $row);
            $name = collect($cols)->search(fn ($c) => $c !== '' && str_contains($c, 'name') && ! str_contains($c, 'hospital') && ! str_contains($c, 'user'));
            if ($name !== false) {
                $head = ['row' => $i, 'name' => $name, 'country' => collect($cols)->search(fn ($c) => str_contains($c, 'countr')), 'specialty' => collect($cols)->search(fn ($c) => $c !== '' && (str_contains($c, 'special') || str_contains($c, 'programme')))];
                break;
            }
        }
        $out = [];
        foreach ($rows as $i => $row) {
            if ($head && $i <= $head['row']) {
                continue;
            }
            if ($head) {
                $name = $text($row[$head['name']] ?? '');
                $country = $head['country'] !== false ? $text($row[$head['country']] ?? '') : '';
                $spec = $head['specialty'] !== false ? $text($row[$head['specialty']] ?? '') : '';
            } else {
                $cells = array_values(array_filter(array_map($text, $row), fn ($c) => $c !== ''));
                if ($cells && preg_match('/^\d+[.)]?$/', $cells[0])) {
                    array_shift($cells);
                }
                [$name, $country, $spec] = [$cells[0] ?? '', $cells[1] ?? '', ''];
            }
            if ($name !== '' && ! preg_match('/^(no\.?|name|#)$/i', $name)) {
                $out[] = ['name' => $name, 'country' => $country ?: null, 'specialty' => $spec];
            }
        }
        // a sheet of every specialty: keep the rows of the one being checked (when none says so, all are kept)
        if ($specialty !== '' && collect($out)->contains(fn ($e) => $e['specialty'] !== '')) {
            $want = Str::lower(preg_replace('/^fcs\s+/i', '', $specialty));
            $mine = array_values(array_filter($out, fn ($e) => $this->sameSpecialty(Str::lower(preg_replace('/^fcs\s+/i', '', $e['specialty'])), $want)));
            $out = $mine ?: $out;
        }

        return array_slice(array_map(fn ($e) => ['name' => $e['name'], 'country' => $e['country']], $out), 0, 500);
    }

    private function sameSpecialty(string $a, string $b): bool
    {
        $ent = fn ($s) => str_contains($s, 'otorhino') || preg_match('/\bent\b/', $s);

        return $a !== '' && ($a === $b || str_contains($b, $a) || str_contains($a, $b) || ($ent($a) && $ent($b)));
    }
}
