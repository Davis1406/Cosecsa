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
    $canFinalize = ! empty($can_finalize);
    $final = $final ?? null;
    $differs = collect($final['changed'] ?? [])->keyBy('id');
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

            <div class="row">
                @foreach ([['Candidates', $a['candidates']], ['Marked', $a['marked']], ['Passed', $a['passed']], ['Failed', $a['failed']], ['Pass rate', $a['pass_rate'] === null ? '–' : $num($a['pass_rate']) . '%'], ['Average', $a['mean'] === null ? '–' : $num($a['mean']) . '%']] as [$label, $value])
                    <div class="col-6 col-md-2"><div class="card mb-2"><div class="card-body py-2 text-center">
                        <div class="h5 mb-0">{{ $value }}</div><small class="text-muted">{{ $label }}</small>
                    </div></div></div>
                @endforeach
            </div>

            {{-- The toolbar: what decides the results on the left, what is done with them on the right. Anything done to ticked
                 candidates is under "With selected" above the table. --}}
            <div class="card">
                <div class="card-body py-2 d-flex flex-wrap align-items-center" style="gap:.6rem;">
                    @if ($canManage)
                        <div class="input-group input-group-sm" style="width:auto;">
                            <div class="input-group-prepend"><span class="input-group-text">Pass mark %</span></div>
                            <input type="number" id="frPass" class="form-control" style="max-width:80px;" min="0" max="100" step="0.5" value="{{ $pass_mark === null ? '' : $num($pass_mark) }}" aria-label="Pass mark">
                            <div class="input-group-append"><button type="button" class="btn btn-primary" id="frSavePass">Save</button></div>
                        </div>
                    @else
                        <span class="small text-muted">Pass mark: {{ $pass_mark === null ? 'not set' : $num($pass_mark) . '%' }}</span>
                    @endif
                    @if ($scoring)
                        @if ($canManage)
                            <div class="d-flex align-items-center" style="gap:.35rem;">
                                <span class="small text-muted">Station score</span>
                                <div class="btn-group btn-group-sm" role="group" aria-label="Station score">
                                    @foreach (['sum' => 'Sum', 'average' => 'Average'] as $key => $label)
                                        <button type="button" class="btn fr-scoring {{ $scoring === $key ? 'btn-primary active' : 'btn-outline-primary' }}" data-scoring="{{ $key }}" aria-pressed="{{ $scoring === $key ? 'true' : 'false' }}">{{ $label }}</button>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <span class="small text-muted">Station score: {{ ucfirst($scoring) }}</span>
                        @endif
                    @endif

                    <span class="ml-auto"></span>
                    @include('admin.exams._names_toggle')

                    @if ($canManage)
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><i class="fas fa-sliders-h mr-1"></i> Settings</button>
                            <div class="dropdown-menu dropdown-menu-right">
                                <button type="button" class="dropdown-item" id="frGroupStations"><i class="fas fa-layer-group fa-fw mr-2 text-muted"></i>Group stations</button>
                                <a class="dropdown-item" href="{{ url('admin/exams/missing_marks') }}"><i class="fas fa-envelope fa-fw mr-2 text-muted"></i>Missing marks reminder</a>
                            </div>
                        </div>
                    @endif

                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-primary dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><i class="fas fa-file-download mr-1"></i> Reports</button>
                        <div class="dropdown-menu dropdown-menu-right">
                            <a class="dropdown-item" href="{{ $base }}/excel?year_id={{ $year_id }}"><i class="fas fa-file-excel fa-fw mr-2 text-success"></i>Excel results</a>
                            <a class="dropdown-item" href="{{ $base }}/print?year_id={{ $year_id }}" target="_blank"><i class="fas fa-print fa-fw mr-2 text-muted"></i>Exam report</a>
                            <div class="dropdown-divider"></div>
                            <h6 class="dropdown-header">Score sheets: a page per candidate</h6>
                            <a class="dropdown-item" href="{{ $base }}/sheets?year_id={{ $year_id }}" target="_blank">All candidates</a>
                            <a class="dropdown-item" href="{{ $base }}/sheets?year_id={{ $year_id }}&result=Pass" target="_blank">Passed</a>
                            <a class="dropdown-item" href="{{ $base }}/sheets?year_id={{ $year_id }}&result=Fail" target="_blank">Failed</a>
                            <a class="dropdown-item d-none" id="frSheetsShown" href="#" target="_blank">The candidates shown</a>
                            @if ($canManage)<a class="dropdown-item d-none" id="frSheetsPicked" href="#" target="_blank">The candidates ticked</a>@endif
                        </div>
                    </div>

                    @if ($canManage && $canFinalize)
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-primary" id="frFinalize"><i class="fas fa-lock mr-1"></i> {{ $final ? 'Finalize again' : 'Finalize results' }}</button>
                            <button type="button" class="btn btn-primary dropdown-toggle dropdown-toggle-split" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><span class="sr-only">After finalizing</span></button>
                            <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item" href="{{ $base }}/emails?year_id={{ $year_id }}"><i class="fas fa-paper-plane fa-fw mr-2 text-muted"></i>E-mail results</a>
                                @if (Auth::user()->hasPermission('fellows.manage') && $final)<a class="dropdown-item" href="{{ url('admin/associates/fellows/graduates') }}?year_id={{ $year_id }}"><i class="fas fa-user-graduate fa-fw mr-2 text-muted"></i>Promote to Fellows</a>@endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            @if ($final)
                @php $held = count($final['changed']) + count($final['waiting']); @endphp
                <div class="alert {{ $held ? 'alert-warning' : 'alert-success' }} py-2 d-flex flex-wrap align-items-center" style="gap:.5rem;">
                    <div class="mr-auto">
                        <i class="fas {{ $held ? 'fa-exclamation-triangle' : 'fa-lock' }} mr-1"></i>
                        <strong>Finalized</strong> {{ \Carbon\Carbon::parse($final['finalized_at'])->format('d M Y, H:i') }} UTC{{ $final['by'] ? ' by ' . $final['by'] : '' }}:
                        {{ $final['pass'] }} passed, {{ $final['fail'] }} failed.
                        @if ($final['changed'])
                            <div class="small">Changed since: {{ collect($final['changed'])->map(fn ($c) => $c['number'] . ' (finalized ' . trim($c['finalized'] . ' ' . (isset($c['finalized_percent']) ? $num($c['finalized_percent']) . '%' : ''))
                                . ', now ' . trim(($c['now'] ?: 'no result') . ' ' . (isset($c['percent']) ? $num($c['percent']) . '%' : '')) . ')')->implode(', ') }}.</div>
                        @endif
                        @if ($final['waiting'])
                            <div class="small">Not finalized yet: {{ collect($final['waiting'])->map(fn ($c) => $c['number'] . ' (' . $c['now'] . ')')->implode(', ') }}.</div>
                        @endif
                        @if ($held)<div class="small">These are not e-mailed until you press <b>Finalize again</b>.</div>@endif
                    </div>
                    @if ($canManage)<button type="button" class="btn btn-sm btn-light border" id="frReopen"><i class="fas fa-lock-open mr-1"></i> Reopen</button>@endif
                </div>
            @endif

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
                    {{-- General Surgery sat twice: a candidate is found under either of their groups --}}
                    <select id="frGroupOnly" class="form-control form-control-sm" style="width:auto;" aria-label="Group">
                        <option value="">All groups</option>
                        @foreach (collect($rows)->flatMap(fn ($r) => [$r['group'], $r['afternoon_group']])->filter()->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE) as $group)<option value="{{ $group }}">Group {{ $group }}</option>@endforeach
                    </select>
                    <select id="frMarking" class="form-control form-control-sm" style="width:auto;" aria-label="Marking">
                        <option value="">Any marking</option><option value="missing">A station with no mark</option><option value="short">A station with one examiner</option><option value="extra">A station with three or more</option>
                    </select>
                    <input type="number" id="frMin" class="form-control form-control-sm" style="width:90px;" min="0" max="100" step="any" placeholder="Min %" aria-label="Lowest percentage">
                    <input type="number" id="frMax" class="form-control form-control-sm" style="width:90px;" min="0" max="100" step="any" placeholder="Max %" aria-label="Highest percentage">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="frReset" title="Clear the filters and the sorting"><i class="fas fa-times mr-1"></i>Clear</button>
                    @if ($canManage)
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Tick candidates in the table first"><i class="fas fa-check-square mr-1"></i> With selected <span class="badge badge-secondary" id="frPickedN">0</span></button>
                            <div class="dropdown-menu">
                                <h6 class="dropdown-header" id="frPickedHead">No candidate ticked</h6>
                                <button type="button" class="dropdown-item" id="frAbsent"><i class="fas fa-user-slash fa-fw mr-2 text-muted"></i>Mark absent</button>
                                <button type="button" class="dropdown-item" id="frPresent"><i class="fas fa-user-check fa-fw mr-2 text-muted"></i>Not absent</button>
                                <button type="button" class="dropdown-item" id="frCandStations"><i class="fas fa-sliders-h fa-fw mr-2 text-muted"></i>Candidate stations</button>
                                <div class="dropdown-divider"></div>
                                <button type="button" class="dropdown-item text-danger" id="frClear"><i class="fas fa-eraser fa-fw mr-2"></i>Clear marks</button>
                            </div>
                        </div>
                    @endif
                    <small class="text-muted" id="frShown"></small>
                    <div class="d-flex align-items-center ml-auto" style="gap:.5rem;">
                        <small class="text-muted">{{ $scoring === 'sum' ? "A station adds up the marks entered, out of two examiners' marks." : "A station counts as two examiners' marks (the average of those who marked)." }} Grade = % &divide; 10.</small>
                        @include('admin.exams._questions_note', ['questions' => $questions])
                    </div>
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
                            @php
                                $counted = collect($r['stations'])->filter(fn ($c) => $c['counted']);
                                $marking = array_keys(array_filter(['missing' => ! $r['absent'] && $r['marked'] < $r['expected'],
                                    'short' => $counted->contains(fn ($c) => count($c['examiners']) === 1), 'extra' => $counted->contains(fn ($c) => count($c['examiners']) > 2)]));
                            @endphp
                            <tr data-id="{{ $r['id'] }}" data-groups="|{{ $r['group'] }}|{{ $r['afternoon_group'] }}|" data-percent="{{ $r['percent'] }}" data-marking="{{ implode(' ', $marking) }}" data-result="{{ $r['result'] }}" data-text="{{ $r['number'] . ' ' . $r['name'] . ' group ' . $r['group'] . ' ' . $r['afternoon_group'] . ' | ' . collect($r['stations'])->flatMap(fn ($c) => collect($c['examiners'])->pluck('name'))->unique()->implode(' | ') }}" data-number="{{ $r['number'] }}">
                                @if ($canManage)<td><input type="checkbox" class="fr-pick" aria-label="Tick {{ $r['number'] }}"></td>@endif
                                <td class="text-left text-nowrap" data-sort="{{ $r['number'] }}"><strong>{{ $r['number'] }}</strong><button type="button" class="cs-sum-open" data-exam="{{ $exam }}" data-id="{{ $r['id'] }}" data-year="{{ $year_id }}" title="Summary of every station" aria-label="Summary of {{ $r['number'] }}"><i class="fas fa-clipboard-list"></i></button><div class="small text-muted cand-name">{{ $r['name'] }}</div></td>
                                <td class="text-nowrap" data-sort="{{ $r['group'] }} {{ $r['afternoon_group'] }}">{{ $r['group'] ?? '–' }}{{ $r['afternoon_group'] ? ' / ' . $r['afternoon_group'] : '' }}</td>
                                @foreach ($stations as $s)
                                    @php $cell = $r['stations'][$s['key']] ?? null; $wanted = in_array($s['key'], $r['required'], true); @endphp
                                    @if ($cell)
                                        @php
                                            // the single station view, which brings the admin back here
                                            $open = url($exam === 'gs' ? "admin/exams/gs_station_results/{$r['id']}/{$s['number']}" : "admin/exams/fcs-station-results/{$r['id']}/{$s['number']}/{$s['format']}/{$exam}_results")
                                                . '?from=report&year_id=' . $year_id;
                                            $who = collect($cell['examiners'])->map(fn ($m) => ['name' => $m['name'], 'total' => $m['total'], 'max' => $m['max']])->values();
                                        @endphp
                                        <td class="{{ $cell['counted'] ? '' : 'fr-off' }}" data-sort="{{ $cell['points'] }}" data-who="{{ $who->pluck('name')->implode(' | ') }}"><a href="{{ $open }}" class="fr-open ex-tip" data-examiners="{{ $who->toJson() }}" @if (! $cell['counted']) data-note="Not counted in the total" @endif aria-label="Open {{ $r['number'] }}, {{ $s['name'] }}: {{ $num($cell['points']) }}">{{ $num($cell['points']) }}@if (count($cell['examiners']) !== 2)<sup class="text-warning">{{ count($cell['examiners']) }}</sup>@endif</a></td>
                                    @else
                                        <td class="{{ $wanted ? 'text-muted' : 'fr-off' }}" data-sort="">–</td>
                                    @endif
                                @endforeach
                                @if ($hasViva)<td data-sort="{{ $r['percent'] === null ? '' : $r['clinical'] }}">{{ $num($r['clinical']) }}</td><td data-sort="{{ $r['percent'] === null ? '' : $r['viva'] }}">{{ $num($r['viva']) }}</td>@endif
                                <td data-sort="{{ $r['percent'] === null ? '' : $r['points'] }}"><strong>{{ $r['percent'] === null ? '–' : $num($r['points']) }}</strong></td>
                                <td data-sort="{{ $r['percent'] === null ? '' : $r['out_of'] }}">{{ $r['percent'] === null ? '–' : $num($r['out_of']) }}</td>
                                <td data-sort="{{ $r['percent'] }}">{{ $num($r['percent']) }}</td>
                                <td data-sort="{{ $r['grade'] }}">{{ $num($r['grade']) }}</td>
                                <td data-sort="{{ $r['result'] }}">@if ($r['result'])<span class="fr-res {{ $r['result'] }}">{{ $r['result'] }}</span>@endif
                                    @if (isset($differs[$r['id']]))<i class="fas fa-exclamation-triangle text-warning" title="Finalized as {{ $differs[$r['id']]['finalized'] }}{{ isset($differs[$r['id']]['finalized_percent']) ? ' ' . $num($differs[$r['id']]['finalized_percent']) . '%' : '' }}"></i>@endif</td>
                                <td class="text-nowrap {{ $r['percent'] !== null && $r['marked'] < $r['expected'] ? 'text-warning font-weight-bold' : '' }}" data-sort="{{ $r['marked'] }}">{{ $r['marked'] }}/{{ $r['expected'] }}
                                    @if ($r['restricted'])<i class="fas fa-filter text-info" title="Judged on fewer stations (set for the {{ $r['restricted'] }})"></i>@endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ count($stations) + 12 }}" class="text-muted p-3">No candidates for this exam and year.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer small text-muted">
                    A small number beside a station score shows it was marked by that many examiners instead of two. Point at a score to see each examiner's mark; click it to open the station. Searching an examiner's name highlights the scores they gave. Click a column heading to sort by it, and again to reverse.
                </div>
            </div>
        </div>
    </section>
</div>

@include('admin.exams._examiner_hover')
@include('admin.exams._candidate_drawer')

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

{{-- Finalize, and reopen --}}
@if ($canFinalize)
<div class="modal fade" id="frFinalModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="frFinalTitle">Finalize results</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body">
        <div id="frFinalText" class="mb-0">Checking…</div>
        @include('admin.exams._confirm_password', ['id' => 'frFinalPass'])
    </div>
    <div class="modal-footer"><button class="btn btn-light" data-dismiss="modal">Cancel</button><button class="btn btn-primary" id="frFinalGo" disabled>Finalize</button></div>
</div></div></div>
@endif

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
        @include('admin.exams._confirm_password', ['id' => 'frClearPass'])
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
    .fr-table th.fr-sort { cursor: pointer; user-select: none; white-space: nowrap; }
    .fr-table th.fr-sort:hover, .fr-table th.fr-sort:focus { color: #a02626; }
    .fr-table th.fr-sort::after { content: '\2195'; font-size: .7em; margin-left: 3px; opacity: .35; }
    .fr-table th.fr-sort[aria-sort="ascending"]::after { content: '\25B2'; opacity: 1; }
    .fr-table th.fr-sort[aria-sort="descending"]::after { content: '\25BC'; opacity: 1; }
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
        var q = plain($('#frSearch').val()), res = $('#frResult').val(), group = $('#frGroupOnly').val(), marking = $('#frMarking').val(),
            min = parseFloat($('#frMin').val()), max = parseFloat($('#frMax').val()), shown = 0, rows = $('.fr-table tbody tr[data-id]');
        rows.each(function () {
            var row = $(this), text = row.data('plain');
            if (text === undefined) { text = plain(row.attr('data-text')); row.data('plain', text); }
            var percent = parseFloat(row.attr('data-percent'));   // none: not marked yet, so outside any range
            var ok = (!q || text.indexOf(q) !== -1) && (!res || row.data('result') === res)
                && (!group || row.attr('data-groups').indexOf('|' + group + '|') !== -1)
                && (!marking || (' ' + row.attr('data-marking') + ' ').indexOf(' ' + marking + ' ') !== -1)
                && (isNaN(min) || percent >= min) && (isNaN(max) || percent <= max);
            row.toggle(ok); if (ok) shown++;
        });
        // the station scores an examiner found by the search gave
        $('.fr-table td[data-who]').each(function () { $(this).toggleClass('fr-hit', q.length >= 3 && plain($(this).attr('data-who')).indexOf(q) !== -1); });
        $('#frShown').text(q || res || group || marking || ! isNaN(min) || ! isNaN(max) ? shown + ' of ' + rows.length : rows.length + ' candidates');
    }
    $('#frSearch, #frMin, #frMax').on('input', filter); $('#frResult, #frGroupOnly, #frMarking').on('change', filter); filter();

    // sorting: click a heading (or press Enter on it), again to reverse. Candidates without a value stay at the bottom.
    var headings = $('.fr-table thead th').filter(function () { return !$(this).find('input').length; }), sorted = null;
    var asNumbers = function (th) { return ['Candidate', 'Group', 'Result'].indexOf(th.text().trim()) === -1; };
    $('.fr-table tbody tr[data-id]').each(function (i) { $(this).data('at', i); });
    function sortBy(column, up) {
        var th = headings.filter(function () { return this.cellIndex === column; }), numbers = asNumbers(th), body = $('.fr-table tbody');
        var rows = body.children('tr[data-id]').get();
        rows.sort(function (a, b) {
            var x = String($(a.cells[column]).attr('data-sort') || '').trim(), y = String($(b.cells[column]).attr('data-sort') || '').trim();
            if (x === '' || y === '') return (x === '') - (y === '') || $(a).data('at') - $(b).data('at');
            var order = numbers ? parseFloat(x) - parseFloat(y) : x.localeCompare(y, undefined, { numeric: true, sensitivity: 'base' });
            return (up ? order : -order) || $(a).data('at') - $(b).data('at');
        });
        body.append(rows);
        headings.attr('aria-sort', 'none');
        th.attr('aria-sort', up ? 'ascending' : 'descending');
        sorted = { column: column, up: up };
    }
    headings.addClass('fr-sort').attr({ tabindex: 0, 'aria-sort': 'none' }).on('click keydown', function (e) {
        if (e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') return;
        e.preventDefault();
        var column = this.cellIndex;
        // numbers start with the highest, names and groups from A
        sortBy(column, sorted && sorted.column === column ? !sorted.up : !asNumbers($(this)));
    });
    $('#frReset').on('click', function () {
        $('#frSearch, #frMin, #frMax').val(''); $('#frResult, #frGroupOnly, #frMarking').val('');
        var body = $('.fr-table tbody');
        body.append(body.children('tr[data-id]').get().sort(function (a, b) { return $(a).data('at') - $(b).data('at'); }));
        headings.attr('aria-sort', 'none'); sorted = null;
        $('.fr-pick, #frAll').prop('checked', false); pickedCount();
        filter();
    });
    // opening a station remembers the search, the filter and the place, for "Back to Report"
    var viewKey = 'cosecsa.fcsReport:' + base + ':' + year;
    $('.fr-table').on('click', '.fr-open', function () {
        var box = $('.fr-scroll');
        try { sessionStorage.setItem(viewKey, JSON.stringify({ q: $('#frSearch').val(), result: $('#frResult').val(), group: $('#frGroupOnly').val(), marking: $('#frMarking').val(), min: $('#frMin').val(), max: $('#frMax').val(), sort: sorted, top: box.scrollTop(), left: box.scrollLeft(), page: window.scrollY })); } catch (e) {}
    });
    if (location.hash === '#back') {
        var was = null;
        try { was = JSON.parse(sessionStorage.getItem(viewKey)); } catch (e) {}
        if (was) {
            $('#frSearch').val(was.q); $('#frResult').val(was.result); $('#frGroupOnly').val(was.group || ''); $('#frMarking').val(was.marking || ''); $('#frMin').val(was.min || ''); $('#frMax').val(was.max || ''); filter();
            if (was.sort) sortBy(was.sort.column, was.sort.up);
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
    // how many candidates are ticked, shown on "With selected"
    function pickedCount() {
        var n = $('.fr-pick:checked').length;
        $('#frPickedN').text(n).toggleClass('badge-danger', n > 0).toggleClass('badge-secondary', n === 0);
        $('#frPickedHead').text(n ? n + ' candidate' + (n === 1 ? '' : 's') + ' ticked' : 'No candidate ticked: tick them in the table');
    }
    $(document).on('change', '.fr-pick, #frAll', pickedCount);
    $('#frSearch, #frResult, #frGroupOnly, #frMarking, #frMin, #frMax').on('input change', function () { $('.fr-pick, #frAll').prop('checked', false); pickedCount(); });

    // Score sheets: besides everyone, a result, the candidates a filter shows and the ones ticked
    $('#frSheetsShown').closest('.btn-group').on('show.bs.dropdown', function () {
        var all = $('.fr-table tbody tr[data-id]');
        function offer(sel, rows, label) {
            var el = $(sel);
            if (!rows.length || rows.length === all.length) { el.addClass('d-none'); return; }
            var ids = rows.map(function () { return $(this).attr('data-id'); }).get().join(',');
            el.removeClass('d-none').attr('href', base + '/sheets?year_id=' + year + '&ids=' + ids).text(label + ' (' + rows.length + ')');
        }
        offer('#frSheetsShown', all.filter(':visible'), 'The candidates shown');
        offer('#frSheetsPicked', ticked(), 'The candidates ticked');
    });

    $('.fr-scoring').on('click', function () {
        var scoring = $(this).data('scoring');
        if ($(this).hasClass('active')) return;
        var ask = scoring === 'sum'
            ? "Score by Sum? Each station adds up the marks entered, out of two examiners' marks, so a station with one entry counts the other as zero."
            : "Score by Average? Each station is the average of the examiners who marked it, counted as two examiners' marks.";
        CosecsaAlert.confirm(ask + ' Percentages and Pass / Fail can change on this report, its Excel results and the printed report, for everyone.', { variant: 'question', confirmText: scoring === 'sum' ? 'Use Sum' : 'Use Average' })
            .then(function (ok) { if (ok) post('scoring', { scoring: scoring }).done(done).fail(failed); });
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

    // finalizing: first what it would write down, then the password; reopening asks for the password too
    var asking = { action: 'finalize', data: {} };
    function finalReady() { $('#frFinalGo').prop('disabled', !($('#frFinalPass').val() && asking.ready)); }
    function finalOpen(action, title, button) {
        asking = { action: action, data: {}, ready: false };
        $('#frFinalTitle').text(title); $('#frFinalGo').text(button); $('#frFinalPass').val(''); $('#frFinalPassError').text('');
        $('#frFinalPassWrap').hide(); finalReady(); $('#frFinalModal').modal('show');
    }
    function finalShow(html) { $('#frFinalText').html(html); $('#frFinalPassWrap').show(); asking.ready = true; finalReady(); }
    $('#frFinalize').on('click', function () {
        finalOpen('finalize', 'Finalize results', 'Finalize');
        $('#frFinalText').text('Checking…');
        post('finalize', { dry_run: 1 }).done(function (r) {
            asking.data = { expect_pass: r.pass, expect_fail: r.fail };
            var list = function (label, numbers) { return numbers.length ? '<div class="alert alert-warning py-2 small mb-2">' + label + ': ' + esc(numbers.join(', ')) + '</div>' : ''; };
            finalShow('<p>Write down the results of ' + esc(@json($name . ' ' . $year)) + ' as they are now: <strong>' + r.pass + ' passed</strong> and <strong>' + r.fail + ' failed</strong>.</p>'
                + list('Fewer stations marked than expected', r.partial) + list('No result (incomplete), left out', r.incomplete) + list('Absent, left out', r.absent)
                + '<p class="small text-muted mb-0">Only finalized results can be e-mailed. Marks are not locked: a result or percentage that changes afterwards is held back until you finalize again.</p>');
        }).fail(function (x) { $('#frFinalText').text((x.responseJSON && x.responseJSON.message) || 'Could not check.'); });
    });
    $('#frReopen').on('click', function () {
        finalOpen('reopen', 'Reopen results', 'Reopen');
        finalShow('<p class="mb-0">Take the finalization away? Nothing more can be e-mailed until the results are finalized again. E-mails already sent are not taken back.</p>');
    });
    $('#frFinalPass').on('input', finalReady).on('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); $('#frFinalGo:enabled').trigger('click'); } });
    $('#frFinalModal').on('hidden.bs.modal', function () { $('#frFinalPass').val(''); });
    $('#frFinalGo').on('click', function () {
        $(this).prop('disabled', true);
        post(asking.action, $.extend({ current_password: $('#frFinalPass').val() }, asking.data)).done(done).fail(function (x) {
            if (!(x.responseJSON && x.responseJSON.password)) return failed(x);
            $('#frFinalPass').val('').trigger('focus'); $('#frFinalPassError').text(x.responseJSON.message); finalReady();
        });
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
        $('#frClearGo').prop('disabled', true).data('marks', 0);
        $('#frClearPassWrap').hide(); $('#frClearPassError').text('');
        if (scope === 'candidates' && !ids().length) return $('#frClearCount').text('Close this and tick the candidates first.');
        if (scope === 'station' && !data.station) return $('#frClearCount').text('Choose the station.');
        $('#frClearCount').text('Checking…');
        post('clear', $.extend({ dry_run: 1 }, data)).done(function (r) {
            if (turn !== asked) return;
            $('#frClearCount').text(r.marks ? r.marks + ' saved mark' + (r.marks === 1 ? '' : 's') + ' for ' + r.candidates + ' candidate' + (r.candidates === 1 ? '' : 's') + ' will be removed. A copy is kept on the server.' : 'There are no saved marks for that selection.');
            $('#frClearGo').data('marks', r.marks || 0); $('#frClearPassWrap').toggle(!!r.marks); readyToClear();
        }).fail(function (x) { if (turn === asked) $('#frClearCount').text((x.responseJSON && x.responseJSON.message) || 'Could not check.'); });
    }
    $('#frClear').on('click', function () { $('#frScope').val(ids().length ? 'candidates' : 'station'); $('#frClearStation').val(''); count(); $('#frClearModal').modal('show'); });
    $('#frScope, #frClearStation, #frClearGroup').on('change', count);
    // ready only with something to clear and the password typed
    function readyToClear() { $('#frClearGo').prop('disabled', !($('#frClearGo').data('marks') > 0 && $('#frClearPass').val())); }
    $('#frClearPass').on('input', readyToClear).on('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); $('#frClearGo:enabled').trigger('click'); } });
    $('#frClearModal').on('show.bs.modal hidden.bs.modal', function () { $('#frClearPass').val(''); $('#frClearPassError').text(''); readyToClear(); });
    $('#frClearGo').on('click', function () {
        $(this).prop('disabled', true);
        post('clear', $.extend({ current_password: $('#frClearPass').val() }, clearData())).done(done).fail(function (x) {
            // a wrong password keeps the dialog open to try again
            if (!(x.responseJSON && x.responseJSON.password)) return failed(x);
            $('#frClearPass').val('').trigger('focus'); $('#frClearPassError').text(x.responseJSON.message); readyToClear();
        });
    });
});
</script>
@endpush
