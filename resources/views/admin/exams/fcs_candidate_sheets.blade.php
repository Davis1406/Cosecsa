{{--
    Candidate score sheets of an FCS exam: one page per candidate with every station, each examiner's marks (by examiner ID,
    not name) and comments, the station and overall scores and the result. Print, or save as PDF from the print window.
    The COSECSA logo heads each sheet and is a faint watermark behind it. Candidate names follow "Hide names".
    @param array $sheets  report rows (see App\Services\FcsReport::build)
    @param array $stations, $name, $year, $pass_mark, $scoring, $exam, $year_id
--}}
@php
    $num = fn ($v) => $v === null ? '–' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    $hasViva = collect($stations)->contains(fn ($s) => $s['format'] === 'viva');
    $logo = url('dist/img/Cosecsa_Logo.png');
    $when = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d M Y, H:i') : null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title ?? 'Candidate score sheets' }}</title>
<style>
    * { box-sizing: border-box; }
    :root { --ink: #1c2230; --muted: #6b7280; --line: #e4e6eb; --brand: #a02626; --gold: #FEC503; }
    body { margin: 0; background: #eef0f3; color: var(--ink); font: 13px/1.5 "Helvetica Neue", Arial, sans-serif; }
    .tools { max-width: 820px; margin: 14px auto 0; display: flex; gap: .5rem; justify-content: flex-end; align-items: center; padding: 0 12px; }
    .tools button, .tools a { background: var(--brand); color: #fff; border: 0; border-radius: 6px; padding: 7px 16px; font: 600 13px Arial, sans-serif; cursor: pointer; text-decoration: none; }
    .tools .ghost { background: #fff; color: var(--ink); border: 1px solid var(--line); }
    .tools .count { margin-right: auto; color: var(--muted); }
    .sheet { position: relative; overflow: hidden; background: #fff; max-width: 820px; margin: 14px auto; padding: 30px 38px 26px; border-radius: 6px; box-shadow: 0 1px 3px rgba(0, 0, 0, .08); }
    /* the watermark: the logo, faint, behind everything */
    .sheet .wm { position: absolute; left: 50%; top: 52%; width: 440px; height: 440px; margin: -220px 0 0 -220px; opacity: .08; pointer-events: none; }
    .wm-fixed { display: none; }
    .sheet > *:not(.wm) { position: relative; }
    .head { display: flex; align-items: center; gap: 14px; padding-bottom: 14px; border-bottom: 2px solid var(--brand); }
    .head img { width: 54px; height: 54px; }
    .head .college { font-size: 10px; letter-spacing: .07em; text-transform: uppercase; color: var(--muted); }
    .head h1 { margin: 1px 0 0; font-size: 18px; font-weight: 700; }
    .head .yr { margin-left: auto; text-align: right; color: var(--muted); font-size: 11.5px; }
    .head .yr b { display: block; color: var(--brand); font-size: 20px; line-height: 1.1; }
    .facts { display: grid; grid-template-columns: repeat(5, 1fr); gap: 0; margin: 14px 0 6px; border: 1px solid var(--line); border-radius: 6px; }
    .facts > div { padding: 8px 12px; border-right: 1px solid var(--line); }
    .facts > div:last-child { border-right: 0; }
    .facts small { display: block; font-size: 10px; letter-spacing: .05em; text-transform: uppercase; color: var(--muted); }
    .facts b { font-size: 15px; }
    .res { display: inline-block; padding: 1px 10px; border-radius: 99px; font-size: 12px; font-weight: 700; }
    .res.Pass { color: #166534; background: #dcfce7; } .res.Fail { color: #991b1b; background: #fee2e2; }
    .res.Incomplete { color: #92400e; background: #fef3c7; } .res.Absent { color: #374151; background: #e5e7eb; }
    .passbar { position: relative; height: 5px; margin: 6px 0 2px; background: #eef0f3; border-radius: 3px; }
    .passbar i { display: block; height: 100%; background: var(--brand); border-radius: 3px; }
    .passbar u { position: absolute; top: -3px; bottom: -3px; width: 2px; background: var(--ink); }
    .note { font-size: 10.5px; color: var(--muted); margin: 0 0 4px; }
    .part { margin: 16px 0 2px; font-size: 10.5px; letter-spacing: .07em; text-transform: uppercase; color: var(--brand); font-weight: 700; }
    .st { margin-top: 12px; break-inside: avoid; page-break-inside: avoid; }
    .st-h { display: flex; align-items: baseline; gap: 10px; padding-bottom: 3px; border-bottom: 1px solid var(--line); }
    .st-h h2 { margin: 0; font-size: 13.5px; }
    .st-h .sc { margin-left: auto; font-size: 12px; color: var(--muted); }
    .st-h .sc b { color: var(--ink); font-size: 14px; }
    .st.off .st-h h2, .st.none h2 { color: var(--muted); }
    .en { margin-top: 7px; }
    .en-h { display: flex; align-items: baseline; gap: 8px; font-size: 12px; }
    .en-h b { letter-spacing: .02em; }
    .en-h .t { color: var(--muted); font-size: 11px; }
    .tag { font-size: 9.5px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: #7c5a00; background: #fff4c2; border-radius: 3px; padding: 0 5px; }
    .q { width: 100%; border-collapse: collapse; margin-top: 3px; table-layout: fixed; }
    .q th, .q td { border: 1px solid var(--line); padding: 2px 4px; text-align: center; font-size: 11.5px; }
    .q th { font-size: 9.5px; font-weight: 600; color: var(--muted); background: #f8f9fb; }
    .q td.lo { color: var(--brand); font-weight: 700; }
    .q td.tot, .q th.tot { width: 62px; font-weight: 700; }
    .cm { margin: 3px 0 0; padding: 4px 8px; border-left: 3px solid var(--gold); background: #fffdf3; font-size: 12px; white-space: pre-line; overflow-wrap: anywhere; }
    .cm.none { border-left-color: var(--line); background: transparent; color: var(--muted); }
    .foot { margin-top: 16px; padding-top: 8px; border-top: 1px solid var(--line); font-size: 10px; color: var(--muted); }
    @media print {
        @page { size: A4; margin: 9mm 11mm; }
        body { background: #fff; font-size: 11.5px; }
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .tools { display: none !important; }
        .sheet { max-width: none; margin: 0; padding: 0; background: transparent; box-shadow: none; border-radius: 0; overflow: visible; break-after: page; page-break-after: always; }
        .head { padding-bottom: 8px; } .head img { width: 46px; height: 46px; }
        .facts { margin: 10px 0 4px; } .facts > div { padding: 5px 10px; }
        .st { margin-top: 5px; break-inside: auto; page-break-inside: auto; } .st-h { break-after: avoid; page-break-after: avoid; }
        .en { margin-top: 3px; break-inside: avoid; page-break-inside: avoid; }
        .q th, .q td { padding: 0 3px; font-size: 10.5px; line-height: 1.35; } .q th { font-size: 8px; }
        .cm { margin-top: 2px; padding: 1px 7px; font-size: 10.5px; line-height: 1.3; }
        .en-h { font-size: 11px; } .st-h h2 { font-size: 12.5px; } .part { margin-top: 10px; }
        .foot { margin-top: 10px; }
        .sheet:last-of-type { break-after: auto; page-break-after: auto; }
        .sheet .wm { display: none; }
        /* on every printed page, behind the sheet */
        .wm-fixed { display: block; position: fixed; left: 50%; top: 50%; width: 460px; height: 460px; margin: -230px 0 0 -230px; opacity: .065; z-index: 0; }
        .sheet { z-index: 1; }
        .names-toggle { display: none !important; }
    }
</style>
</head>
<body>
<div class="tools">
    <span class="count">{{ count($sheets) }} score sheet{{ count($sheets) === 1 ? '' : 's' }}</span>
    @include('admin.exams._names_toggle')
    <a class="ghost" href="{{ url("admin/exams/fcs_report/{$exam}") }}?year_id={{ $year_id }}">Back to the report</a>
    <button type="button" onclick="window.print()">Print / save as PDF</button>
</div>
<img class="wm-fixed" src="{{ $logo }}" alt="">

@foreach ($sheets as $r)
    @php
        $pct = $r['percent'];
        $stationList = collect($stations)->filter(fn ($s) => isset($r['stations'][$s['key']]) || in_array($s['key'], $r['required'], true))->values();
        $shownPart = null;
    @endphp
    <article class="sheet">
        <img class="wm" src="{{ $logo }}" alt="">
        <div class="head">
            <img src="{{ $logo }}" alt="COSECSA">
            <div>
                <div class="college">College of Surgeons of East, Central and Southern Africa</div>
                <h1>{{ $name }}: candidate score sheet</h1>
            </div>
            <div class="yr">Examination<b>{{ $year }}</b></div>
        </div>

        <div class="facts">
            <div><small>Candidate</small><b>{{ $r['number'] }}</b>@if ($r['name'])<div class="cand-name" style="font-size:11px;color:var(--muted);">{{ $r['name'] }}</div>@endif</div>
            <div><small>Group</small><b>{{ $r['group'] ?? '–' }}{{ $r['afternoon_group'] ? ' / ' . $r['afternoon_group'] : '' }}</b></div>
            <div><small>Score</small><b>{{ $pct === null ? '–' : $num($r['points']) . ' / ' . $num($r['out_of']) }}</b></div>
            <div><small>Percentage</small><b>{{ $pct === null ? '–' : $num($pct) . '%' }}</b>
                @if ($pct !== null)<div class="passbar"><i style="width:{{ min(100, max(0, $pct)) }}%"></i>@if ($pass_mark !== null)<u style="left:{{ min(100, $pass_mark) }}%"></u>@endif</div>@endif</div>
            <div><small>Result</small>@if ($r['result'])<span class="res {{ $r['result'] }}">{{ $r['result'] }}</span>@else<b>–</b>@endif</div>
        </div>
        <p class="note">
            @if ($pass_mark !== null)Pass mark {{ $num($pass_mark) }}%. @endif
            Stations marked {{ $r['marked'] }} of {{ $r['expected'] }}. Examiners are shown by ID.
        </p>

        @foreach ($stationList as $s)
            @php
                $cell = $r['stations'][$s['key']] ?? null;
                $part = $s['format'] === 'viva' ? 'Viva stations' : ($hasViva ? 'Clinical stations' : null);
            @endphp
            @if ($part && $part !== $shownPart)<div class="part">{{ $part }}</div>@php $shownPart = $part; @endphp @endif
            <section class="st {{ ! $cell ? 'none' : ($cell['counted'] ? '' : 'off') }}">
                <div class="st-h">
                    <h2>{{ $s['name'] }}</h2>
                    @if ($cell)
                        <span class="sc">@if (! $cell['counted'])not counted &middot; @endif<b>{{ $num($cell['points']) }}</b> / {{ $num($cell['max']) }} &middot; {{ $num($cell['percent']) }}%</span>
                    @else
                        <span class="sc">no marks yet</span>
                    @endif
                </div>
                @foreach ($cell['examiners'] ?? [] as $m)
                    @php $code = $m['code'] ?: 'Examiner ' . $m['id']; @endphp
                    <div class="en">
                        <div class="en-h">
                            <b>Examiner {{ $code }}</b>
                            @if (! empty($m['second']))<span class="tag">Second entry</span>@endif
                            <span class="t">
                                @if (! empty($m['second']))Second entry of the score submitted by {{ $m['of'] ?: 'the examiner' }}.
                                @elseif ($when($m['submitted']))Submitted {{ $when($m['submitted']) }}@if ($when($m['updated']) && \Carbon\Carbon::parse($m['updated'])->diffInSeconds(\Carbon\Carbon::parse($m['submitted'])) > 120), edited {{ $when($m['updated']) }}@endif
                                @endif
                            </span>
                        </div>
                        <table class="q">
                            <tr>
                                @forelse ($m['marks'] as $i => $v)<th>Q{{ $i + 1 }}</th>@empty<th>Questions</th>@endforelse
                                <th class="tot">Total</th>
                            </tr>
                            <tr>
                                @forelse ($m['marks'] as $v)<td class="{{ $v !== null && $v <= 2 ? 'lo' : '' }}">{{ $v === null ? '–' : $num($v) }}</td>@empty<td>None recorded</td>@endforelse
                                <td class="tot">{{ $num($m['total']) }}</td>
                            </tr>
                        </table>
                        @php $comment = trim((string) ($m['remarks'] ?? '')); @endphp
                        <p class="cm {{ $comment === '' || strcasecmp($comment, 'none') === 0 ? 'none' : '' }}"><b>Comments:</b> {{ $comment !== '' ? $comment : 'None' }}</p>
                    </div>
                @endforeach
            </section>
        @endforeach

        <div class="foot">Printed from the COSECSA MIS on {{ now()->format('d M Y, H:i T') }} by {{ Auth::user()->name }}.</div>
    </article>
@endforeach
</body>
</html>
