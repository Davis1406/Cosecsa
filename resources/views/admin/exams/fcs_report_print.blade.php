{{-- The printable exam report of an FCS exam (print, or save as PDF from the print window). --}}
@php
    $a = $analysis;
    $num = fn ($v) => $v === null ? '–' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    $pct = fn ($v) => $v === null ? '–' : $num($v) . '%';
    $judged = $a['passed'] + $a['failed'];
    $topBand = max(1, collect($a['bands'])->max('count'));
    $ranked = collect($rows)->filter(fn ($r) => ! $r['absent'] && $r['percent'] !== null)->sortByDesc('percent')->values();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $name }} examination report {{ $year }}</title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; background: #eef0f3; color: #1f2430; font: 13px/1.45 Arial, Helvetica, sans-serif; }
    main { max-width: 960px; margin: 0 auto; padding: 18px; }
    header { background: #a02626; color: #fff; border-bottom: 4px solid #FEC503; border-radius: 8px 8px 0 0; padding: 18px 22px; }
    header h1 { margin: 2px 0 0; font-size: 21px; }
    section { background: #fff; border: 1px solid #e3e5e9; border-radius: 8px; padding: 14px 18px; margin-top: 12px; }
    h2 { margin: 0 0 10px; font-size: 15px; color: #a02626; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border-bottom: 1px solid #e9ebef; padding: 4px 6px; text-align: right; }
    th { font-size: 11px; text-transform: uppercase; color: #6b7280; }
    th:first-child, td:first-child, .l { text-align: left; }
    .cards { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; }
    .cards div { border: 1px solid #e3e5e9; border-radius: 6px; padding: 8px; text-align: center; }
    .cards b { display: block; font-size: 20px; }
    .bar { display: flex; height: 18px; border-radius: 4px; overflow: hidden; background: #e5e7eb; }
    .pass { background: #16a34a; } .fail { background: #dc2626; }
    .row { display: grid; grid-template-columns: 120px 1fr 90px; gap: 8px; align-items: center; margin: 3px 0; }
    .track { position: relative; height: 12px; background: #eef0f3; border-radius: 3px; }
    .fill { height: 100%; background: #a02626; border-radius: 3px; }
    .mark { position: absolute; top: -2px; bottom: -2px; width: 2px; background: #111; }
    .muted { color: #6b7280; font-size: 11.5px; }
    .tools { text-align: right; margin-bottom: 10px; }
    .tools button { background: #a02626; color: #fff; border: 0; border-radius: 6px; padding: 8px 18px; font-weight: 700; cursor: pointer; }
    @media print {
        body { background: #fff; font-size: 11.5px; }
        main { max-width: none; padding: 0; }
        .tools { display: none; }
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        section { break-inside: avoid; }
        section.long { break-inside: auto; }
        tr { break-inside: avoid; }
    }
</style>
</head>
<body>
<main>
    <div class="tools">@include('admin.exams._names_toggle') <button type="button" onclick="window.print()">Print / save as PDF</button></div>
    <header>
        <div>COSECSA &middot; Examination results report</div>
        <h1>{{ $name }} {{ $year }}</h1>
        <div style="font-size:12px;opacity:.85;">Produced {{ now()->format('d M Y, H:i') }} &middot; Pass mark: {{ $pass_mark === null ? 'not set' : $num($pass_mark) . '%' }} &middot; Station score: {{ ($scoring ?? 'sum') === 'sum' ? 'Sum' : 'Average' }}@foreach (collect((array) ($questions ?? []))->filter() as $format => $x) &middot; Each {{ $format }} mark counted as {{ $x }} questions @endforeach</div>
    </header>

    <section>
        <h2>Outcome</h2>
        <div class="cards">
            @foreach ([['Candidates', $a['candidates']], ['Marked', $a['marked']], ['Absent', $a['absent']], ['Not yet marked', $a['not_marked']], ['Passed', $a['passed']], ['Failed', $a['failed']], ['Pass rate', $pct($a['pass_rate'])], ['Average score', $pct($a['mean'])]] as [$label, $value])
                <div><b>{{ $value }}</b><span class="muted">{{ $label }}</span></div>
            @endforeach
        </div>
        @if ($judged)
            <div class="bar" style="margin-top:12px;" title="Passed and failed">
                <div class="pass" style="width:{{ $a['passed'] / $judged * 100 }}%"></div><div class="fail" style="width:{{ $a['failed'] / $judged * 100 }}%"></div>
            </div>
        @endif
        <p class="muted" style="margin:8px 0 0;">Median {{ $pct($a['median']) }} &middot; standard deviation {{ $num($a['sd']) }} &middot; highest {{ $pct($a['highest']) }} &middot; lowest {{ $pct($a['lowest']) }}.
            @if ($a['partial']) {{ $a['partial'] }} candidate{{ $a['partial'] === 1 ? ' is' : 's are' }} judged with some stations still unmarked. @endif</p>
    </section>

    <section>
        <h2>Score distribution</h2>
        @foreach ($a['bands'] as $band)
            <div class="row"><span>{{ $band['label'] }}</span><div class="track"><div class="fill" style="width:{{ $band['count'] / $topBand * 100 }}%"></div></div><span class="muted">{{ $band['count'] }}</span></div>
        @endforeach
    </section>

    <section>
        <h2>Station performance (average score)</h2>
        @foreach ($a['stations'] as $s)
            @if ($s['candidates'])
                <div class="row"><span>{{ $s['name'] }}</span>
                    <div class="track"><div class="fill" style="width:{{ min(100, $s['mean']) }}%"></div>@if ($pass_mark !== null)<div class="mark" style="left:{{ min(100, $pass_mark) }}%" title="Pass mark"></div>@endif</div>
                    <span class="muted">{{ $pct($s['mean']) }} ({{ $s['candidates'] }})</span></div>
            @endif
        @endforeach
        <table style="margin-top:10px;">
            <tr><th>Station</th><th>Candidates</th><th>Average</th><th>Lowest</th><th>Highest</th></tr>
            @foreach ($a['stations'] as $s)<tr><td>{{ $s['name'] }}</td><td>{{ $s['candidates'] }}</td><td>{{ $pct($s['mean']) }}</td><td>{{ $pct($s['min']) }}</td><td>{{ $pct($s['max']) }}</td></tr>@endforeach
        </table>
        <p class="muted" style="margin:8px 0 0;">The black line is the pass mark.</p>
    </section>

    <section>
        <h2>Pass overview by group{{ $twice ? ' (morning group)' : '' }}</h2>
        <table>
            <tr><th>Group</th><th>Candidates</th><th>Marked</th><th>Absent</th><th>Passed</th><th>Failed</th><th>Average</th></tr>
            @foreach ($a['by_group'] as $g)<tr><td>{{ $g['label'] }}</td><td>{{ $g['candidates'] }}</td><td>{{ $g['marked'] }}</td><td>{{ $g['absent'] }}</td><td>{{ $g['passed'] }}</td><td>{{ $g['failed'] }}</td><td>{{ $pct($g['mean']) }}</td></tr>@endforeach
        </table>
    </section>

    <section class="long">
        <h2>Marking profile by examiner</h2>
        <table>
            <tr><th>Examiner</th><th>Marks given</th><th>Average</th><th>Lowest</th><th>Highest</th><th>Against co-examiners</th></tr>
            @forelse ($a['examiners'] as $e)
                <tr><td>{{ $e['name'] }}</td><td>{{ $e['marks'] }}</td><td>{{ $pct($e['mean']) }}</td><td>{{ $pct($e['min']) }}</td><td>{{ $pct($e['max']) }}</td>
                    <td>@if ($e['difference'] === null) – @else {{ $e['difference'] > 0 ? '+' : '' }}{{ $num($e['difference']) }} pts <span class="muted">({{ $e['paired'] }})</span> @endif</td></tr>
            @empty
                <tr><td colspan="6" class="muted">No marks yet.</td></tr>
            @endforelse
        </table>
        <p class="muted" style="margin:8px 0 0;">Against co-examiners: how many percentage points above (+) or below (−) the other examiner of the same candidate and station, on average, over the number of shared marks in brackets.</p>
    </section>

    <section class="long">
        <h2>Candidate ranking</h2>
        <table>
            <tr><th>Rank</th><th class="l">Candidate</th><th class="l cand-name">Name</th><th>Group</th><th>Total</th><th>%</th><th>Grade</th><th>Stations</th><th>Result</th></tr>
            @php $rank = 0; $last = null; @endphp
            @foreach ($ranked as $i => $r)
                @php if ($last === null || abs($last - $r['percent']) > 0.0001) { $rank = $i + 1; $last = $r['percent']; } @endphp
                <tr><td>{{ $rank }}</td><td class="l">{{ $r['number'] }}</td><td class="l cand-name">{{ $r['name'] }}</td><td>{{ $r['group'] ?? '–' }}</td><td>{{ $num($r['points']) }} / {{ $num($r['out_of']) }}</td><td>{{ $pct($r['percent']) }}</td><td>{{ $num($r['grade']) }}</td><td>{{ $r['marked'] }}/{{ $r['expected'] }}</td><td>{{ $r['result'] ?? '–' }}</td></tr>
            @endforeach
            @foreach (collect($rows)->filter(fn ($r) => $r['absent'] || $r['percent'] === null) as $r)
                <tr><td>–</td><td class="l">{{ $r['number'] }}</td><td class="l cand-name">{{ $r['name'] }}</td><td>{{ $r['group'] ?? '–' }}</td><td>–</td><td>–</td><td>–</td><td>0/{{ $r['expected'] }}</td><td>{{ $r['absent'] ? 'Absent' : 'Not marked' }}</td></tr>
            @endforeach
        </table>
    </section>

    <section>
        <p class="muted" style="margin:0;">Scoring: {{ ($scoring ?? 'sum') === 'sum' ? "a station is the sum of the marks entered, out of two examiners' marks (more where more examiners marked); an examiner's duplicated score counts as a second entry" : "a station is the average of the examiners who marked it and is worth two examiners' marks" }}; the percentage is the total over the maximum of the stations marked; Grade = percentage ÷ 10.@if (collect((array) ($questions ?? []))->filter()->isNotEmpty()) Where a number of questions is set, a mark is the average of the questions answered × that number, to the nearest whole mark.@endif</p>
    </section>
</main>
</body>
</html>
