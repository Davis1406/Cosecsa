{{--
    The printed copy of a station page: each examiner's scores and comments, a second entry among them, without the page's
    menus and controls. It is on the page hidden, and is all that prints. Candidate names follow "Hide names".
    @param iterable $results  the page's marks: examiner_name, examiner_id (or examin_id), question_mark, total, remarks…
    @param string   $exam     the exam, as it heads the sheet
    @param array    $facts    label => value above the marks (the candidate and the station)
    @param string|null $candidateName
    @param bool     $grades   print the overall grade (MCS)
--}}
@php
    $marksOf = fn ($json) => is_array($m = json_decode((string) $json, true)) ? array_values($m) : [];
    $entries = [];
    foreach ($results as $r) {
        $entries[] = (object) ['name' => $r->examiner_name, 'code' => $r->examin_id ?? $r->examiner_id ?? null, 'created' => $r->created_at ?? null, 'updated' => $r->updated_at ?? null,
            'marks' => $marksOf($r->question_mark), 'total' => $r->counted_total ?? $r->total, 'counted' => $r->counted_as ?? null, 'entered' => $r->total,
            'grade' => $r->overall ?? null, 'remarks' => $r->remarks ?? null, 'of' => null];
        if (empty($simulation) && !empty($r->duplicated)) {
            $s = $r->second ?? null;
            $entries[] = (object) ['name' => $s->examiner_name ?? $r->examiner_name, 'code' => $s ? $s->examiner_code : ($r->examiner_id ?? null), 'created' => null, 'updated' => null,
                'marks' => $marksOf($s->question_mark ?? $r->question_mark), 'total' => $s ? ($s->counted_total ?? $s->total) : ($r->counted_total ?? $r->total),
                'counted' => $s ? $s->counted_as : ($r->counted_as ?? null), 'entered' => $s ? $s->total : $r->total, 'grade' => null, 'remarks' => $s ? $s->remarks : ($r->remarks ?? null),
                'of' => $r->examiner_name];
        }
    }
@endphp
<div class="station-print">
    <div class="sp-head">
        <div class="sp-college">College of Surgeons of East, Central and Southern Africa</div>
        <h1>{{ $exam }}: station scores and comments</h1>
        @if (!empty($simulation))<p class="sp-sim">SIMULATION: not real results</p>@endif
    </div>
    <table class="sp-facts">
        @foreach ($facts as $label => $value)
            <tr><th>{{ $label }}</th><td>{{ $value }}</td></tr>
        @endforeach
        @if (!empty($candidateName))<tr class="cand-name-row"><th>Candidate name</th><td>{{ $candidateName }}</td></tr>@endif
    </table>
    @foreach ($entries as $i => $e)
        <div class="sp-entry">
            <h2>{{ $e->name }}@if ($e->code) <span>({{ $e->code }})</span>@endif{{ $e->of ? ': Second Entry' : '' }}</h2>
            <p class="sp-when">
                @if ($e->of) Second entry of the score submitted by {{ $e->of }}.
                @else Submitted @include('_submitted_at', ['created' => $e->created, 'updated' => $e->updated]) @endif
            </p>
            <table class="sp-marks">
                <tr>
                    @forelse ($e->marks as $q => $mark)<th>Q{{ $q + 1 }}</th>@empty<th>Questions</th>@endforelse
                    <th>Total</th>@if (!empty($grades))<th>Overall grade</th>@endif
                </tr>
                <tr>
                    @forelse ($e->marks as $mark)<td>{{ $mark }}</td>@empty<td>None recorded</td>@endforelse
                    <td><b>{{ $e->total }}</b></td>@if (!empty($grades))<td>{{ $e->grade }}</td>@endif
                </tr>
            </table>
            @if ($e->counted)<p class="sp-when">Counted as {{ $e->counted }} questions; entered total {{ $e->entered }}.</p>@endif
            <div class="sp-remarks"><b>Comments:</b> <span>{{ trim((string) $e->remarks) !== '' ? $e->remarks : 'None' }}</span></div>
        </div>
    @endforeach
    <p class="sp-foot">Printed from the COSECSA MIS on {{ now()->format('d M Y, H:i T') }} by {{ Auth::user()->name }}.</p>
</div>
<style>
    .station-print { display: none; }
    @media print {
        @page { margin: 14mm; }
        /* everything outside the page's content: menus, the footer, side drawers, messages */
        html body > *:not(.wrapper), html body .wrapper > *:not(.content-wrapper), .main-header, .main-sidebar, .main-footer, .control-sidebar, #cs-toast-stack { display: none !important; }
        /* white paper whatever the screen theme: these outrank the dark theme's rules */
        html, html.dark-mode, html body, html body.dark-mode, html body .wrapper, html body .content-wrapper, html body.dark-mode .content-wrapper { background: #fff !important; }
        html body .content-wrapper { margin: 0 !important; padding: 0 !important; min-height: 0 !important; }
        .content-wrapper > *:not(.station-print) { display: none !important; }
        .station-print { display: block !important; font-size: 11pt; }
        .station-print { background: #fff !important; }
        html body .station-print, html body .station-print * { color: #000 !important; background-color: transparent !important; text-shadow: none !important; }
        .station-print .sp-college { font-size: 9pt; text-transform: uppercase; letter-spacing: .04em; }
        .station-print h1 { font-size: 15pt; font-weight: 700; margin: 2mm 0 4mm; }
        .station-print h2 { font-size: 12pt; font-weight: 700; margin: 0 0 1mm; }
        .station-print h2 span { font-weight: normal; }
        .station-print table { width: 100%; border-collapse: collapse; }
        .station-print th, .station-print td { border: 1px solid #555 !important; padding: 1.2mm 2mm; text-align: left; vertical-align: top; }
        .station-print .sp-facts { margin-bottom: 5mm; }
        .station-print .sp-facts th { width: 45mm; }
        .station-print .sp-marks th, .station-print .sp-marks td { text-align: center; }
        .station-print .sp-entry { margin-bottom: 6mm; page-break-inside: avoid; break-inside: avoid; }
        .station-print .sp-when { font-size: 9pt; margin: 0 0 1.5mm; }
        .station-print .sp-when small { display: inline !important; margin-left: 2mm; }
        .station-print .sp-remarks { border: 1px solid #555; border-top: 0; padding: 1.5mm 2mm; min-height: 12mm; }
        .station-print .sp-marks + .sp-when + .sp-remarks { border-top: 1px solid #555; }
        .station-print .sp-remarks span { white-space: pre-line; overflow-wrap: anywhere; }
        .station-print .sp-sim { font-weight: bold; }
        .station-print .sp-foot { font-size: 8.5pt; margin-top: 4mm; }
    }
</style>
