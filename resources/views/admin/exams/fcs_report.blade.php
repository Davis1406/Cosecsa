{{-- Examinations > FCS Reports: an FCS exam's results, the MCS settings and the report downloads. --}}
@extends('layout.app')

@php
    $canManage = Auth::user()->hasPermission('examiners.manage');
    $rows = $rows ?? [];
    $a = $analysis;
    $hasViva = collect($stations)->contains(fn ($s) => $s['format'] === 'viva');
    $num = fn ($v) => $v === null ? '–' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    $base = url("admin/exams/fcs_report/{$exam}");
    $scoring = $scoring ?? null;
    $questions = isset($questions) ? (array) $questions : null;
    $entered = (array) ($question_counts ?? []);
    $singles = $scoring === 'sum' ? collect($rows)->sum(fn ($r) => collect($r['stations'])->filter(fn ($c) => $c['counted'] && count($c['examiners']) === 1)->count()) : 0;
@endphp

@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid d-flex flex-wrap align-items-center" style="gap:.6rem;">
            <h1 class="mb-0 mr-auto" style="font-size:1.35rem;">{{ $name }} &mdash; Results report {{ $year }}</h1>
            <select id="frExam" class="form-control form-control-sm" style="width:auto;" aria-label="Exam">
                @foreach ($exams as $e)<option value="{{ $e['key'] }}" @selected($e['key'] === $exam)>{{ $e['name'] }}</option>@endforeach
            </select>
            <select id="frYear" class="form-control form-control-sm" style="width:auto;" aria-label="Year">
                @foreach ($all_years as $y)<option value="{{ $y['id'] }}" @selected($y['id'] == $year_id)>{{ $y['year_name'] }}</option>@endforeach
            </select>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            @include('_message')
            <div id="frMsg" role="status"></div>

            @include('admin.exams._questions_note', ['questions' => $questions])
            <div class="row">
                @foreach ([['Candidates', $a['candidates']], ['Marked', $a['marked']], ['Passed', $a['passed']], ['Failed', $a['failed']], ['Pass rate', $a['pass_rate'] === null ? '–' : $num($a['pass_rate']) . '%'], ['Average', $a['mean'] === null ? '–' : $num($a['mean']) . '%']] as [$label, $value])
                    <div class="col-6 col-md-2"><div class="card mb-2"><div class="card-body py-2 text-center">
                        <div class="h5 mb-0">{{ $value }}</div><small class="text-muted">{{ $label }}</small>
                    </div></div></div>
                @endforeach
            </div>

            <div class="card">
                <div class="card-body py-2 d-flex flex-wrap align-items-center" style="gap:.5rem;">
                    @if ($canManage)
                        <div class="input-group input-group-sm" style="width:auto;">
                            <div class="input-group-prepend"><span class="input-group-text">Pass mark %</span></div>
                            <input type="number" id="frPass" class="form-control" style="max-width:80px;" min="0" max="100" step="0.5" value="{{ $pass_mark === null ? '' : $num($pass_mark) }}" aria-label="Pass mark">
                            <div class="input-group-append"><button type="button" class="btn btn-primary" id="frSavePass">Save</button></div>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="frAbsent"><i class="fas fa-user-slash mr-1"></i> Mark absent</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="frPresent"><i class="fas fa-user-check mr-1"></i> Not absent</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="frCandStations"><i class="fas fa-sliders-h mr-1"></i> Candidate stations</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="frGroupStations"><i class="fas fa-layer-group mr-1"></i> Group stations</button>
                        <button type="button" class="btn btn-sm btn-outline-danger" id="frClear"><i class="fas fa-eraser mr-1"></i> Clear marks</button>
                    @else
                        <span class="small text-muted">Pass mark: {{ $pass_mark === null ? 'not set' : $num($pass_mark) . '%' }}</span>
                    @endif
                    @if ($scoring)
                        @if ($canManage)
                            <div class="d-flex align-items-center" style="gap:.35rem;">
                                <span class="small text-muted">Station score</span>
                                <div class="btn-group btn-group-sm" role="group" aria-label="Station score">
                                    @foreach (['average' => 'Average', 'sum' => 'Sum'] as $key => $label)
                                        <button type="button" class="btn fr-scoring {{ $scoring === $key ? 'btn-primary active' : 'btn-outline-primary' }}" data-scoring="{{ $key }}" aria-pressed="{{ $scoring === $key ? 'true' : 'false' }}">{{ $label }}</button>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <span class="small text-muted">Station score: {{ ucfirst($scoring) }}</span>
                        @endif
                    @endif
                    @if ($questions !== null && $canManage)
                        {{-- count each mark as X questions: the average of those answered × X; empty = as entered --}}
                        <div class="d-flex flex-wrap align-items-center" style="gap:.35rem;">
                            @foreach (array_merge(['clinical' => $hasViva ? 'Clinical' : 'Questions per mark'], $hasViva ? ['viva' => 'Viva'] : []) as $format => $label)
                                @php $have = (array) ($entered[$format] ?? []); @endphp
                                <label class="small text-muted mb-0" for="frQ{{ $format }}" title="{{ $have ? 'Entered: ' . collect($have)->map(fn ($n, $q) => "$n mark" . ($n == 1 ? '' : 's') . " with $q questions")->implode(', ') : 'No marks yet' }}">{{ $hasViva ? $label . ' questions' : $label }}</label>
                                <input type="number" id="frQ{{ $format }}" class="form-control form-control-sm fr-questions" data-format="{{ $format }}" data-saved="{{ $questions[$format] ?? '' }}" value="{{ $questions[$format] ?? '' }}" min="1" max="12" step="1" placeholder="as entered" style="width:105px;">
                            @endforeach
                            <button type="button" class="btn btn-sm btn-outline-primary" id="frQuestions"><i class="fas fa-calculator mr-1"></i> Apply</button>
                        </div>
                    @endif
                    <span class="ml-auto"></span>
                    @if ($canManage)<a class="btn btn-sm btn-outline-primary" href="{{ url('admin/exams/missing_marks') }}"><i class="fas fa-envelope mr-1"></i> Missing marks reminder</a>@endif
                    @include('admin.exams._names_toggle')
                    <a class="btn btn-sm btn-success" href="{{ $base }}/excel?year_id={{ $year_id }}"><i class="fas fa-file-excel mr-1"></i> Excel results</a>
                    <a class="btn btn-sm btn-outline-primary" href="{{ $base }}/print?year_id={{ $year_id }}" target="_blank"><i class="fas fa-print mr-1"></i> Exam report</a>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center" style="gap:.5rem;">
                    <input type="search" id="frSearch" class="form-control form-control-sm" style="max-width:300px;" placeholder="Search number, name, group or examiner" list="frExaminers" autocomplete="off">
                    {{-- the examiners of this report, offered while typing --}}
                    <datalist id="frExaminers">
                        @foreach (collect($rows)->flatMap(fn ($r) => collect($r['stations'])->flatMap(fn ($c) => collect($c['examiners'])->reject(fn ($m) => ! empty($m['second']))->pluck('name')))->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE) as $examiner)<option value="{{ $examiner }}"></option>@endforeach
                    </datalist>
                    <select id="frResult" class="form-control form-control-sm" style="width:auto;" aria-label="Result">
                        <option value="">All results</option><option>Pass</option><option>Fail</option><option>Incomplete</option><option>Absent</option>
                    </select>
                    <small class="text-muted" id="frShown"></small>
                    <small class="text-muted ml-auto">{{ $scoring === 'sum' ? "A station adds up the marks entered, out of two examiners' marks." : "A station counts as two examiners' marks (the average of those who marked)." }} Grade = % &divide; 10.</small>
                </div>
                @if ($singles)
                    <div class="alert alert-warning rounded-0 mb-0 py-2 small"><i class="fas fa-exclamation-triangle mr-1"></i> {{ $singles }} station score{{ $singles === 1 ? ' has' : 's have' }} only one entry, so the second counts as zero (marked <sup>1</sup> below). Where no second examiner marked, use <b>Duplicate score</b> on the station page.</div>
                @endif
                <div class="card-body p-0 table-responsive fr-scroll" style="max-height:70vh;">
                    <table class="table table-sm table-bordered table-hover mb-0 fr-table">
                        <thead>
                            <tr>
                                @if ($canManage)<th><input type="checkbox" id="frAll" aria-label="Tick everyone shown"></th>@endif
                                <th>Candidate</th><th>Group</th>
                                @foreach ($stations as $s)<th title="{{ $s['name'] }}">{{ $s['short'] }}</th>@endforeach
                                @if ($hasViva)<th>Clinical</th><th>Viva</th>@endif
                                <th>Total</th><th>Out of</th><th>%</th><th>Grade</th><th>Result</th><th title="Stations marked, of those the candidate is judged on">Stations</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse ($rows as $r)
                            <tr data-id="{{ $r['id'] }}" data-result="{{ $r['result'] }}" data-text="{{ $r['number'] . ' ' . $r['name'] . ' group ' . $r['group'] . ' ' . $r['afternoon_group'] . ' | ' . collect($r['stations'])->flatMap(fn ($c) => collect($c['examiners'])->pluck('name'))->unique()->implode(' | ') }}" data-number="{{ $r['number'] }}">
                                @if ($canManage)<td><input type="checkbox" class="fr-pick" aria-label="Tick {{ $r['number'] }}"></td>@endif
                                <td class="text-left text-nowrap"><strong>{{ $r['number'] }}</strong><div class="small text-muted cand-name">{{ $r['name'] }}</div></td>
                                <td class="text-nowrap">{{ $r['group'] ?? '–' }}{{ $r['afternoon_group'] ? ' / ' . $r['afternoon_group'] : '' }}</td>
                                @foreach ($stations as $s)
                                    @php $cell = $r['stations'][$s['key']] ?? null; $wanted = in_array($s['key'], $r['required'], true); @endphp
                                    @if ($cell)
                                        @php
                                            // the single station view, which brings the admin back here
                                            $open = url($exam === 'gs' ? "admin/exams/gs_station_results/{$r['id']}/{$s['number']}" : "admin/exams/fcs-station-results/{$r['id']}/{$s['number']}/{$s['format']}/{$exam}_results")
                                                . '?from=report&year_id=' . $year_id;
                                            $who = collect($cell['examiners'])->map(fn ($m) => ['name' => $m['name'], 'total' => $m['total'], 'max' => $m['max']])->values();
                                        @endphp
                                        <td class="{{ $cell['counted'] ? '' : 'fr-off' }}" data-who="{{ $who->pluck('name')->implode(' | ') }}"><a href="{{ $open }}" class="fr-open ex-tip" data-examiners="{{ $who->toJson() }}" @if (! $cell['counted']) data-note="Not counted in the total" @endif aria-label="Open {{ $r['number'] }}, {{ $s['name'] }}: {{ $num($cell['points']) }}">{{ $num($cell['points']) }}@if (count($cell['examiners']) !== 2)<sup class="text-warning">{{ count($cell['examiners']) }}</sup>@endif</a></td>
                                    @else
                                        <td class="{{ $wanted ? 'text-muted' : 'fr-off' }}">–</td>
                                    @endif
                                @endforeach
                                @if ($hasViva)<td>{{ $num($r['clinical']) }}</td><td>{{ $num($r['viva']) }}</td>@endif
                                <td><strong>{{ $r['percent'] === null ? '–' : $num($r['points']) }}</strong></td>
                                <td>{{ $r['percent'] === null ? '–' : $num($r['out_of']) }}</td>
                                <td>{{ $num($r['percent']) }}</td>
                                <td>{{ $num($r['grade']) }}</td>
                                <td>@if ($r['result'])<span class="fr-res {{ $r['result'] }}">{{ $r['result'] }}</span>@endif</td>
                                <td class="text-nowrap {{ $r['percent'] !== null && $r['marked'] < $r['expected'] ? 'text-warning font-weight-bold' : '' }}">{{ $r['marked'] }}/{{ $r['expected'] }}
                                    @if ($r['restricted'])<i class="fas fa-filter text-info" title="Judged on fewer stations (set for the {{ $r['restricted'] }})"></i>@endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ count($stations) + 12 }}" class="text-muted p-3">No candidates for this exam and year.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer small text-muted">
                    A small number beside a station score shows it was marked by that many examiners instead of two. Point at a score to see each examiner's mark; click it to open the station. Searching an examiner's name highlights the scores they gave.
                </div>
            </div>
        </div>
    </section>
</div>

@include('admin.exams._examiner_hover')

@if ($canManage)
{{-- Candidate stations --}}
<div class="modal fade" id="frCandModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Candidate stations</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body">
        <p class="small text-muted" id="frCandWho"></p>
        <div class="custom-control custom-radio"><input type="radio" class="custom-control-input" name="frMode" id="frModeSet" value="set" checked><label class="custom-control-label" for="frModeSet">Judge on the stations ticked below</label></div>
        <div class="custom-control custom-radio"><input type="radio" class="custom-control-input" name="frMode" id="frModeMarked" value="marked"><label class="custom-control-label" for="frModeMarked">Judge each on the stations they have marks at</label></div>
        <div class="custom-control custom-radio mb-2"><input type="radio" class="custom-control-input" name="frMode" id="frModeClear" value="clear"><label class="custom-control-label" for="frModeClear">Back to their group's stations</label></div>
        <div class="d-flex flex-wrap fr-ticks" id="frCandTicks">
            @foreach ($stations as $s)<label><input type="checkbox" value="{{ $s['key'] }}" checked> {{ $s['name'] }}</label>@endforeach
        </div>
        <small class="text-muted">Saved marks are never changed.</small>
    </div>
    <div class="modal-footer"><button class="btn btn-light" data-dismiss="modal">Cancel</button><button class="btn btn-primary" id="frCandSave">Save</button></div>
</div></div></div>

{{-- Group stations --}}
<div class="modal fade" id="frGroupModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Group stations</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body">
        <label for="frGroup">Group</label>
        <select id="frGroup" class="form-control form-control-sm mb-2">
            @foreach ($groups as $g)<option value="{{ $g['id'] }}" data-stations='@json($g['stations'])'>Group {{ $g['name'] }}{{ $g['stations'] ? ' (' . count($g['stations']) . ' stations)' : '' }}</option>@endforeach
        </select>
        <div class="d-flex flex-wrap fr-ticks" id="frGroupTicks">
            @if ($twice)
                @foreach ([1, 2, 3, 4] as $n)<label><input type="checkbox" value="s{{ $n }}" checked> Station {{ $n }}</label>@endforeach
            @else
                @foreach ($stations as $s)<label><input type="checkbox" value="{{ $s['key'] }}" checked> {{ $s['name'] }}</label>@endforeach
            @endif
        </div>
        <small class="text-muted">Untick the stations the group had no examiner at.{{ $twice ? ' A station applies to both of the group\'s sessions (Station 1 is 1 in the morning and 5 in the afternoon).' : '' }} Saved marks are never changed.</small>
    </div>
    <div class="modal-footer"><button class="btn btn-light" data-dismiss="modal">Cancel</button><button class="btn btn-primary" id="frGroupSave">Save</button></div>
</div></div></div>

{{-- Clear marks --}}
<div class="modal fade" id="frClearModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header" style="border-bottom:3px solid #dc3545;"><h5 class="modal-title text-danger"><i class="fas fa-eraser mr-1"></i> Clear marks &mdash; {{ $name }} {{ $year }}</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body">
        <label for="frScope">What to clear</label>
        <select id="frScope" class="form-control form-control-sm mb-2">
            <option value="candidates">The ticked candidates</option><option value="station">One station</option><option value="group">The marks given in one group</option><option value="all">Every mark of this exam and year</option>
        </select>
        <div id="frClearGroupWrap" class="mb-2 d-none"><label for="frClearGroup">Group</label>
            <select id="frClearGroup" class="form-control form-control-sm">@foreach ($groups as $g)<option value="{{ $g['id'] }}">Group {{ $g['name'] }}</option>@endforeach</select></div>
        <div id="frClearStationWrap" class="mb-2"><label for="frClearStation">Station</label>
            <select id="frClearStation" class="form-control form-control-sm"><option value="">Every station</option>@foreach ($stations as $s)<option value="{{ $s['key'] }}">{{ $s['name'] }}</option>@endforeach</select></div>
        <div class="alert alert-warning py-2 mb-0" id="frClearCount">Checking…</div>
    </div>
    <div class="modal-footer"><button class="btn btn-light" data-dismiss="modal">Cancel</button><button class="btn btn-danger" id="frClearGo" disabled>Clear these marks</button></div>
</div></div></div>
@endif
@endsection

@push('styles')
<style>
    .fr-table th, .fr-table td { text-align: center !important; vertical-align: middle; font-size: .82rem; }
    .fr-table td.text-left { text-align: left !important; }
    .fr-table thead th { position: sticky; top: 0; z-index: 2; background: #f4f6f9; }
    .fr-table td.fr-off { background: #e9ecef; color: #8a8f95; }
    .fr-table td.fr-hit { background: #FEC503; color: #1f2430; font-weight: 700; }
    .fr-table a.fr-open { display: block; color: inherit; border-radius: 4px; }
    .fr-table a.fr-open:hover, .fr-table a.fr-open:focus { background: rgba(160, 38, 38, .12); }
    .fr-res { padding: 2px 8px; border-radius: 10px; font-weight: 600; font-size: .75rem; }
    .fr-res.Pass { background: #dcfce7; color: #166534; } .fr-res.Fail { background: #fee2e2; color: #991b1b; }
    .fr-res.Incomplete { background: #fef3c7; color: #92400e; } .fr-res.Absent { background: #e5e7eb; color: #374151; }
    .fr-ticks label { width: 33%; font-weight: normal; margin-bottom: .35rem; }
    body.dark-mode .fr-table thead th { background: #2d3748; }
    body.dark-mode .fr-table td.fr-off { background: #3a4458; color: #b8c0cc; }
    body.dark-mode .fr-table td.fr-hit { background: #FEC503; color: #1f2430; }
    body.dark-mode .fr-table td.fr-hit a { color: #1f2430; }
</style>
@endpush

@push('scripts')
<script>
$(function () {
    var base = @json($base), year = {{ (int) $year_id }}, token = @json(csrf_token());
    var esc = function (t) { return $('<div>').text(t == null ? '' : t).html(); };

    // as typed or not: accents, capitals and double spaces make no difference
    function plain(t) { return String(t == null ? '' : t).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/\s+/g, ' ').trim(); }
    function filter() {
        var q = plain($('#frSearch').val()), res = $('#frResult').val(), shown = 0, rows = $('.fr-table tbody tr[data-id]');
        rows.each(function () {
            var row = $(this), text = row.data('plain');
            if (text === undefined) { text = plain(row.attr('data-text')); row.data('plain', text); }
            var ok = (!q || text.indexOf(q) !== -1) && (!res || row.data('result') === res);
            row.toggle(ok); if (ok) shown++;
        });
        // the station scores an examiner found by the search gave
        $('.fr-table td[data-who]').each(function () { $(this).toggleClass('fr-hit', q.length >= 3 && plain($(this).attr('data-who')).indexOf(q) !== -1); });
        $('#frShown').text(q || res ? shown + ' of ' + rows.length : rows.length + ' candidates');
    }
    $('#frSearch').on('input', filter); $('#frResult').on('change', filter); filter();
    // opening a station remembers the search, the filter and the place, for "Back to Report"
    var viewKey = 'cosecsa.fcsReport:' + base + ':' + year;
    $('.fr-table').on('click', '.fr-open', function () {
        var box = $('.fr-scroll');
        try { sessionStorage.setItem(viewKey, JSON.stringify({ q: $('#frSearch').val(), result: $('#frResult').val(), top: box.scrollTop(), left: box.scrollLeft(), page: window.scrollY })); } catch (e) {}
    });
    if (location.hash === '#back') {
        var was = null;
        try { was = JSON.parse(sessionStorage.getItem(viewKey)); } catch (e) {}
        if (was) {
            $('#frSearch').val(was.q); $('#frResult').val(was.result); filter();
            $('.fr-scroll').scrollTop(was.top).scrollLeft(was.left); window.scrollTo(0, was.page);
        }
    }
    $('#frExam').on('change', function () { location.href = base.replace(/[a-z_]+$/, this.value) + '?year_id=' + year; });
    $('#frYear').on('change', function () { location.href = base + '?year_id=' + this.value; });

    var saved = sessionStorage.getItem('frMsg');
    if (saved) { sessionStorage.removeItem('frMsg'); say(saved, 'success'); }
    function say(text, kind) { $('#frMsg').html('<div class="alert alert-' + kind + ' alert-dismissible py-2">' + esc(text) + '<button type="button" class="close" data-dismiss="alert">&times;</button></div>'); window.scrollTo({ top: 0, behavior: 'smooth' }); }
    function post(action, data) { return $.ajax({ method: 'POST', url: base + '/' + action, dataType: 'json', headers: { 'X-CSRF-TOKEN': token }, data: $.extend({ year_id: year }, data) }); }
    function failed(x) { $('.modal').modal('hide'); say((x.responseJSON && x.responseJSON.message) || 'That could not be saved. Please try again.', 'danger'); }
    function done(r) { sessionStorage.setItem('frMsg', r.message); location.reload(); }
    function ticked() { return $('.fr-pick:checked').closest('tr'); }
    function ids() { return ticked().map(function () { return $(this).data('id'); }).get(); }
    function names() { var n = ticked().map(function () { return $(this).data('number'); }).get(); return n.length > 8 ? n.slice(0, 8).join(', ') + ' and ' + (n.length - 8) + ' more' : n.join(', '); }
    function needTicks() { if (ids().length) return false; say('Tick one or more candidates first.', 'warning'); return true; }
    function ticks(box) { return $(box + ' input:checked').map(function () { return this.value; }).get(); }

    // only the candidates in view are ticked together, so nobody hidden by a search is changed
    $('#frAll').on('change', function () { var on = this.checked; $('.fr-table tbody tr:visible .fr-pick').prop('checked', on); });
    $('#frSearch, #frResult').on('input change', function () { $('.fr-pick, #frAll').prop('checked', false); });

    $('.fr-scoring').on('click', function () {
        var scoring = $(this).data('scoring');
        if ($(this).hasClass('active')) return;
        var ask = scoring === 'sum'
            ? "Score by Sum? Each station adds up the marks entered, out of two examiners' marks, so a station with one entry counts the other as zero."
            : "Score by Average? Each station is the average of the examiners who marked it, counted as two examiners' marks.";
        CosecsaAlert.confirm(ask + ' Percentages and Pass / Fail can change on this report, its Excel results and the printed report, for everyone.', { variant: 'question', confirmText: scoring === 'sum' ? 'Use Sum' : 'Use Average' })
            .then(function (ok) { if (ok) post('scoring', { scoring: scoring }).done(done).fail(failed); });
    });
    // what it would change is asked for first, and only then is it saved
    $('#frQuestions').on('click', function () {
        var data = { clinical: '', viva: '' }, changed = false;
        $('.fr-questions').each(function () { data[$(this).data('format')] = this.value.trim(); if (this.value.trim() !== String($(this).data('saved'))) changed = true; });
        if (!changed) return say('Type the number of questions each mark should count as, or empty the box to use the marks as entered.', 'warning');
        var btn = $(this).prop('disabled', true);
        post('questions', $.extend({ dry_run: 1 }, data)).done(function (r) {
            var ask = (r.said || 'Marks count as entered') + '. ' + (r.said ? r.marks + ' saved mark' + (r.marks === 1 ? ' has' : 's have') + ' a different number of questions. ' : '')
                + 'Scores change for ' + r.scores + ' candidate' + (r.scores === 1 ? '' : 's') + ' (' + r.to_pass + ' to Pass, ' + r.to_fail + ' to Fail). This applies to the results pages, this report, its Excel results and the printed report, for everyone. Saved marks are unchanged.';
            CosecsaAlert.confirm(ask, { variant: 'question', confirmText: 'Apply' }).then(function (ok) { if (ok) post('questions', data).done(done).fail(failed); });
        }).fail(failed).always(function () { btn.prop('disabled', false); });
    });
    $('#frSavePass').on('click', function () { post('pass-marks', { total_pass_mark: $('#frPass').val() }).done(done).fail(failed); });
    function setAbsent(absent) {
        if (needTicks()) return;
        var list = ids();
        CosecsaAlert.confirm(absent ? 'Mark ' + names() + ' absent? They show as Absent and are left out of the averages and the pass rate. Saved marks are kept.' : 'Put ' + names() + ' back? They show with their result again.',
            { variant: 'question', confirmText: absent ? 'Mark absent' : 'Put back' })
            .then(function (ok) { if (ok) post('absent', { candidate_ids: list, absent: absent ? 1 : 0 }).done(done).fail(failed); });
    }
    $('#frAbsent').on('click', function () { setAbsent(true); });
    $('#frPresent').on('click', function () { setAbsent(false); });

    $('#frCandStations').on('click', function () { if (needTicks()) return; $('#frCandWho').text('For ' + names()); $('#frCandModal').modal('show'); });
    $('[name=frMode]').on('change', function () { $('#frCandTicks').toggleClass('d-none', $('[name=frMode]:checked').val() !== 'set'); });
    $('#frCandSave').on('click', function () { post('candidate-stations', { candidate_ids: ids(), mode: $('[name=frMode]:checked').val(), stations: ticks('#frCandTicks') }).done(done).fail(failed); });

    function showGroup() {
        var own = $('#frGroup option:selected').data('stations');
        $('#frGroupTicks input').each(function () { this.checked = !own || own.indexOf(this.value) !== -1; });
    }
    $('#frGroupStations').on('click', function () { showGroup(); $('#frGroupModal').modal('show'); });
    $('#frGroup').on('change', showGroup);
    $('#frGroupSave').on('click', function () {
        if (!ticks('#frGroupTicks').length) { $('#frGroupModal').modal('hide'); return say('Leave at least one station ticked.', 'warning'); }
        post('group-stations', { group_id: $('#frGroup').val(), stations: ticks('#frGroupTicks') }).done(done).fail(failed);
    });

    var asked = 0;
    function clearData() {
        var scope = $('#frScope').val(), data = { scope: scope };
        if (scope === 'candidates') data.candidate_ids = ids();
        if (scope === 'group') data.group_id = $('#frClearGroup').val();
        if (scope !== 'all' && $('#frClearStation').val()) data.station = $('#frClearStation').val();
        return data;
    }
    // how many marks would go is asked for first, and only then can they be cleared
    function count() {
        var scope = $('#frScope').val(), turn = ++asked, data = clearData();
        $('#frClearGroupWrap').toggleClass('d-none', scope !== 'group');
        $('#frClearStationWrap').toggleClass('d-none', scope === 'all');
        $('#frClearGo').prop('disabled', true);
        if (scope === 'candidates' && !ids().length) return $('#frClearCount').text('Close this and tick the candidates first.');
        if (scope === 'station' && !data.station) return $('#frClearCount').text('Choose the station.');
        $('#frClearCount').text('Checking…');
        post('clear', $.extend({ dry_run: 1 }, data)).done(function (r) {
            if (turn !== asked) return;
            $('#frClearCount').text(r.marks ? r.marks + ' saved mark' + (r.marks === 1 ? '' : 's') + ' for ' + r.candidates + ' candidate' + (r.candidates === 1 ? '' : 's') + ' will be removed. A copy is kept on the server.' : 'There are no saved marks for that selection.');
            $('#frClearGo').prop('disabled', !r.marks);
        }).fail(function (x) { if (turn === asked) $('#frClearCount').text((x.responseJSON && x.responseJSON.message) || 'Could not check.'); });
    }
    $('#frClear').on('click', function () { $('#frScope').val(ids().length ? 'candidates' : 'station'); $('#frClearStation').val(''); count(); $('#frClearModal').modal('show'); });
    $('#frScope, #frClearStation, #frClearGroup').on('change', count);
    $('#frClearGo').on('click', function () { $(this).prop('disabled', true); post('clear', clearData()).done(done).fail(failed); });
});
</script>
@endpush
