@extends('layout.app')

@section('title', 'Salesforce Application')

@push('styles')
<style>
    /* Programme: a button that looks like the other filter selects */
    .sf-multi-btn { height: 31px; padding: 4px 28.8px 4px 8px; font-size: 14px; line-height: 21px; color: #495057; background-color: #fff; border: 1px solid #ced4da; border-radius: 3.2px; cursor: pointer;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1.5l5 5 5-5' fill='none' stroke='%236b7280' stroke-width='1.6' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
        background-repeat: no-repeat; background-position: calc(100% - 8.8px) 50%; background-size: 10px 7px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .sf-multi-btn:focus { border-color: #a02626; outline: 0; box-shadow: 0 0 0 .15rem rgba(160, 38, 38, .15); }
    .sf-multi-menu { min-width: 100%; max-height: 420px; overflow-y: auto; padding: 8px 12px; font-size: 14px; }
    .sf-multi-menu .custom-control { margin-bottom: 4px; white-space: nowrap; }
    .sf-multi-menu .custom-control-label { font-weight: 400 !important; color: #495057; cursor: pointer; }
    .sf-hero { background:linear-gradient(135deg,#a02626 0%,#7a1f1f 100%); border-radius:10px;
               padding:20px 24px; color:#fff; margin-bottom:1.2rem; }
    .sf-hero h4 { font-weight:700; margin:0 0 4px; }

    .filter-bar { background:#fff; border:1px solid #e9ecef; border-radius:8px;
                  padding:14px 16px; margin-bottom:1.2rem; }
    body.dark-mode .filter-bar { background:#374151; border-color:#4a5568; }

    .stat-card { background: linear-gradient(135deg, #a02626, #c73333); color:#fff;
                 padding: 16px 18px; border-radius: 8px; text-align:center;
                 box-shadow: 0 2px 10px rgba(160,38,38,.25); margin-bottom: 16px; }
    .stat-card.st-good    { background: linear-gradient(135deg, #1a6e3c, #28a05a); box-shadow:0 2px 10px rgba(26,110,60,.25); }
    .stat-card.st-warn    { background: linear-gradient(135deg, #a3690c, #d68f16); box-shadow:0 2px 10px rgba(163,105,12,.25); }
    .stat-card.st-pending  { background: linear-gradient(135deg, #1f6391, #2980b9); box-shadow:0 2px 10px rgba(31,99,145,.25); }
    .stat-card.st-approved { background: linear-gradient(135deg, #004356, #0b6a83); box-shadow:0 2px 10px rgba(0,67,86,.25); }
    .stat-card.st-invoiced { background: linear-gradient(135deg, #6b4f00, #9a7400); box-shadow:0 2px 10px rgba(107,79,0,.25); }
    .stat-link { display:block; color:#fff !important; text-decoration:none !important; transition:transform .12s, box-shadow .12s; }
    .stat-link:hover { transform:translateY(-2px); }
    .stat-link.stat-active { outline:3px solid #FEC503; outline-offset:2px; }
    .stat-card.st-neutral { background: linear-gradient(135deg, #495057, #6c757d); box-shadow:0 2px 10px rgba(73,80,87,.25); }
    .stat-number { font-size: 26px; font-weight: 700; margin-bottom: 2px; }
    .stat-label  { font-size: 12px; opacity: .9; text-transform:uppercase; letter-spacing:.03em; }
    /* One tile per stage: a grid that fits all of them on wide screens and
       wraps evenly on narrow ones; labels may take two lines. */
    .sf-tiles { display:grid; grid-template-columns:repeat(auto-fill, minmax(118px, 1fr)); gap:8px; margin-bottom:16px; }
    @media (min-width: 1200px) {
        /* Wide screens: every tile on one row (--n = number of tiles). */
        .sf-tiles { grid-template-columns:repeat(var(--n), minmax(0, 1fr)); }
    }
    .sf-tiles .stat-card { margin-bottom:0; padding:10px 6px; display:flex; flex-direction:column; justify-content:center; align-items:center; min-height:88px; }
    .sf-tiles .stat-number { font-size:22px; line-height:1.15; }
    .sf-tiles .stat-label { font-size:10px; line-height:1.25; letter-spacing:.02em; word-break:normal; overflow-wrap:anywhere; }
    .stat-card.st-total { background: linear-gradient(135deg, #2d3748, #4a5568); box-shadow:0 2px 10px rgba(45,55,72,.25); }

    .chart-container { background:#fff; border-radius:8px; padding:18px; box-shadow:0 1px 6px rgba(0,0,0,.08); margin-bottom:22px; }
    body.dark-mode .chart-container { background:#374151; }
    .chart-title { font-size:14px; font-weight:700; color:#a02626; margin-bottom:12px; text-transform:uppercase; letter-spacing:.03em; }
    .chart-wrapper { position:relative; height:300px; }
    .chart-wrapper canvas { height:100% !important; width:100% !important; }

    .sf-table thead th { background:#f8f0f0; color:#a02626; font-size:.75rem;
                          text-transform:uppercase; letter-spacing:.04em; }
    .stage-pill { display:inline-block; padding:3px 12px; border-radius:20px; font-weight:600; font-size:.78rem; }
    .stage-received { background:#fff3cd; color:#856404; }
    .stage-complete  { background:#d4edda; color:#155724; }
    .stage-review    { background:#cce5ff; color:#004085; }
    .stage-rejected  { background:#f8d7da; color:#721c24; }
    .stage-default   { background:#e9ecef; color:#495057; }

    /* Small screens: the table folds the less important columns under each row (tap the + / - at the start of the row) */
    #applicationsTable td, #applicationsTable th { vertical-align:middle; }
    #applicationsTable.dtr-inline.collapsed > tbody > tr > td.dtr-control:before,
    #applicationsTable.dtr-inline.collapsed > tbody > tr > th.dtr-control:before { top:50%; margin-top:-9px; }
    #applicationsTable.dtr-inline.collapsed > tbody > tr > td.dtr-control { padding-left:30px; }
    #applicationsTable ul.dtr-details { width:100%; margin:0; padding:0; }
    #applicationsTable ul.dtr-details > li { display:flex; gap:8px; padding:.35rem 0; border-bottom:1px solid #eee; font-size:.85rem; }
    #applicationsTable ul.dtr-details > li:last-child { border-bottom:0; }
    #applicationsTable ul.dtr-details .dtr-title { flex:0 0 38%; font-weight:600; color:#a02626; }
    #applicationsTable ul.dtr-details .dtr-data { flex:1; min-width:0; word-break:break-word; }
    @media (max-width: 767.98px) {
        .sf-table { font-size:.82rem; }
        .dataTables_wrapper .dt-buttons { display:flex; flex-wrap:wrap; gap:4px; margin-bottom:8px; }
        .dataTables_wrapper .dataTables_filter, .dataTables_wrapper .dataTables_length { text-align:left; }
        .dataTables_wrapper .dataTables_filter input { width:100%; margin-left:0; }
        .stage-pill { padding:2px 9px; font-size:.72rem; }
    }

    @media print {
        .no-print { display:none !important; }
        .chart-container { page-break-inside: avoid; }
    }
</style>
@endpush

@section('content')
<div class="wrapper">
    <div class="content-wrapper">
        <section class="content-header"></section>
        <div class="col-md-12">@include('_message')</div>

        <section class="content">
            <div class="container-wrapper">

                <div class="sf-hero d-flex flex-wrap justify-content-between align-items-center no-print">
                    <div>
                        <h4><i class="fas fa-cloud mr-2"></i>Salesforce Application</h4>
                        <div style="font-size:.85rem;opacity:.85;">
                            Applications received from the COSECSA Salesforce CRM (cosecsa2.lightning.force.com)
                        </div>
                    </div>
                    <div class="d-flex" style="gap:.5rem;">
                        <a href="{{ url('admin/salesforce/review') }}" class="btn btn-light btn-sm font-weight-bold">
                            <i class="fas fa-clipboard-check mr-1"></i>Review queue
                        </a>
                        <a href="{{ url('admin/salesforce/populate-trainees') }}" class="btn btn-light btn-sm font-weight-bold">
                            <i class="fas fa-user-graduate mr-1"></i>Populate Trainees
                        </a>
                        <button type="button" onclick="sfPrintReport()" class="btn btn-light btn-sm font-weight-bold">
                            <i class="fas fa-print mr-1"></i>Print / Export Report
                        </button>
                        <form method="POST" action="{{ route('admin.salesforce.sync') }}">
                            @csrf
                            <button type="submit" class="btn btn-light btn-sm font-weight-bold">
                                <i class="fas fa-sync-alt mr-1"></i>Sync Now
                            </button>
                        </form>
                    </div>
                </div>

                {{-- ── Filters ─────────────────────────────────────────────────── --}}
                <div class="filter-bar no-print">
                    <form method="GET" action="{{ url('admin/salesforce') }}"
                          class="d-flex flex-wrap align-items-end" style="gap:.75rem;">
                        @if(!empty($group))<input type="hidden" name="group" value="{{ $group }}">@endif
                        <div style="flex:1;min-width:200px;">
                            <label class="d-block mb-1 small font-weight-bold text-muted">Search</label>
                            <input type="text" name="q" value="{{ $search }}" placeholder="Name, email, entry number..."
                                   class="form-control form-control-sm" onchange="this.form.submit()">
                        </div>
                        <div>
                            <label class="d-block mb-1 small font-weight-bold text-muted">Application Year</label>
                            <select name="application_year" class="form-control form-control-sm" style="width:150px;" onchange="this.form.submit()">
                                @foreach($years as $y)
                                    <option value="{{ $y }}" {{ (string)$appYear === (string)$y ? 'selected' : '' }}>
                                        {{ $y }} @if($y == \App\Http\Controllers\SalesforceSyncController::DEFAULT_APPLICATION_YEAR) (current) @endif
                                    </option>
                                @endforeach
                                <option value="all" {{ $appYear === 'all' ? 'selected' : '' }}>All years</option>
                            </select>
                        </div>
                        <div>
                            <label class="d-block mb-1 small font-weight-bold text-muted">Programme</label>
                            @php $selectedProgrammes = array_values(array_filter((array) $programme)); @endphp
                            {{-- looks like the other filters; opens a list of tick boxes, and the page reloads when it closes with a change --}}
                            <div class="dropdown sf-multi" style="width:260px;">
                                <button type="button" class="form-control form-control-sm text-left sf-multi-btn" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Programme">
                                    <span id="sfProgLabel">All programmes</span>
                                </button>
                                <div class="dropdown-menu sf-multi-menu">
                                    @foreach($programmes as $i => $p)
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input sf-prog" name="programme[]" value="{{ $p }}" id="sfProg{{ $i }}" {{ in_array($p, $selectedProgrammes, true) ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="sfProg{{ $i }}">{{ $p }}</label>
                                        </div>
                                    @endforeach
                                    <div class="dropdown-divider"></div>
                                    <a href="#" id="sfProgClear" class="small">Clear selection</a>
                                </div>
                            </div>
                        </div>
                        <div>
                            <label class="d-block mb-1 small font-weight-bold text-muted">Level</label>
                            <select name="level" class="form-control form-control-sm" style="width:170px;" onchange="this.form.submit()">
                                <option value="">All levels</option>
                                @foreach($levels as $l)
                                    <option value="{{ $l }}" {{ $level == $l ? 'selected' : '' }}>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="d-block mb-1 small font-weight-bold text-muted">Country</label>
                            <select name="country" class="form-control form-control-sm" style="width:160px;" onchange="this.form.submit()">
                                <option value="">All countries</option>
                                @foreach($countries as $c)
                                    <option value="{{ $c }}" {{ $country == $c ? 'selected' : '' }}>{{ $c }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="d-block mb-1 small font-weight-bold text-muted">Hospital</label>
                            <select name="hospital" class="form-control form-control-sm" style="width:220px;" onchange="this.form.submit()">
                                <option value="">All hospitals</option>
                                @foreach($hospitals as $h)
                                    <option value="{{ $h }}" {{ $hospital == $h ? 'selected' : '' }}>{{ $h }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="d-block mb-1 small font-weight-bold text-muted">Stage</label>
                            <select name="stage" class="form-control form-control-sm" style="width:190px;" onchange="if (this.form.group) this.form.group.remove(); this.form.submit()">
                                <option value="">All stages</option>
                                @foreach($stages as $s)
                                    <option value="{{ $s }}" {{ $stage == $s ? 'selected' : '' }}>{{ $s }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="d-block mb-1 small font-weight-bold text-muted">Received</label>
                            <select name="received" class="form-control form-control-sm" style="width:110px;" onchange="this.form.submit()">
                                <option value="">Any</option>
                                <option value="1" {{ $received === '1' ? 'selected' : '' }}>Yes</option>
                                <option value="0" {{ $received === '0' ? 'selected' : '' }}>No</option>
                            </select>
                        </div>
                        <div>
                            <label class="d-block mb-1 small font-weight-bold text-muted">Approved</label>
                            <select name="approved" class="form-control form-control-sm" style="width:110px;" onchange="this.form.submit()">
                                <option value="">Any</option>
                                <option value="1" {{ $approved === '1' ? 'selected' : '' }}>Yes</option>
                                <option value="0" {{ $approved === '0' ? 'selected' : '' }}>No</option>
                            </select>
                        </div>
                        <div>
                            <a href="{{ url('admin/salesforce') }}" class="btn btn-outline-secondary btn-sm">Clear</a>
                        </div>
                    </form>
                </div>

                {{-- ── Stat cards: Total + one per Salesforce stage (click to filter the
                     table; click again to clear). Counts ignore the tile filter. ── --}}
                @php
                    // Tiles in Salesforce process order: label => [stages, colour].
                    // Pending = received + in the approval process. Closed and Withdrawn
                    // have no tile; any other new stage gets its own.
                    $tileDefs = [
                        'Pending'                      => [['Application Received', 'In the Approval Process'], 'st-pending'],
                        'Question'                     => [['Question'], 'st-warn'],
                        'Payment Verification Pending' => [['Payment Verification Pending'], 'st-invoiced'],
                        'Approved'                     => [['Approved'], 'st-approved'],
                        'Invoiced'                     => [['Invoiced'], 'st-invoiced'],
                        'Complete'                     => [['Complete'], 'st-good'],
                        'Rejected'                     => [['Rejected'], ''],
                    ];
                    // No tiles for these (still counted in Total, and in the Stage filter).
                    $covered = collect($tileDefs)->flatMap(fn ($d) => $d[0])->push('Closed', 'Withdrawn by applicant');
                    foreach ($stages as $st) {
                        if (! $covered->contains($st)) {
                            $tileDefs[$st] = [[$st], 'st-neutral'];
                        }
                    }
                    $activeTile = $tile ?? null;
                @endphp
                <div class="sf-tiles" style="--n: {{ count($tileDefs) + 2 }};">
                    <a href="{{ request()->fullUrlWithQuery(['tile' => null, 'group' => null, 'stage' => null]) }}"
                       class="stat-card stat-link st-total {{ !$activeTile && !($group ?? null) ? 'stat-active' : '' }}" title="Show all applications">
                        <div class="stat-number">{{ number_format($total) }}</div>
                        <div class="stat-label">Total Applications</div>
                    </a>
                    @foreach($tileDefs as $label => [$tStages, $cls])
                        @php
                            $key = implode('|', $tStages);
                            $isActive = $activeTile === $key;
                            $n = collect($tStages)->sum(fn ($st) => $stageCounts[$st] ?? 0);
                        @endphp
                        <a href="{{ request()->fullUrlWithQuery(['tile' => $isActive ? null : $key, 'group' => null, 'stage' => null]) }}"
                           class="stat-card stat-link {{ $cls }} {{ $isActive ? 'stat-active' : '' }}"
                           title="Stage: {{ implode(' + ', $tStages) }}">
                            <div class="stat-number">{{ number_format($n) }}</div>
                            <div class="stat-label">{{ $label }}</div>
                        </a>
                    @endforeach
                    {{-- Invoice marked Paid but the application is still Invoiced / Payment Verification Pending: the ones to turn Complete --}}
                    <a href="{{ request()->fullUrlWithQuery(['tile' => ($activeTile ?? null) === 'paid' ? null : 'paid', 'group' => null, 'stage' => null]) }}"
                       class="stat-card stat-link st-good {{ ($activeTile ?? null) === 'paid' ? 'stat-active' : '' }}"
                       title="Invoice marked Paid, but the application is still Invoiced or Payment Verification Pending: ready to turn Complete">
                        <div class="stat-number">{{ number_format($paidCount ?? 0) }}</div>
                        <div class="stat-label">Paid, not yet Complete</div>
                    </a>
                </div>

                @if(($activeTile ?? null) === 'paid')
                    <div class="alert alert-light border py-2 px-3 mb-3" style="font-size:.85rem;">
                        <i class="fas fa-check-circle text-success mr-1"></i>
                        <strong>Paid, not Complete yet.</strong> Invoiced or Payment Verification Pending applications whose invoice is marked <em>Paid</em> in Salesforce. Check the amount paid, then turn them to Complete in Salesforce and Sync Now.
                    </div>
                @endif

                @if($total === 0)
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle mr-2"></i>
                        No applications match the current filters
                        @if($appYear !== 'all')
                            for the <strong>{{ $appYear }}</strong> application window
                        @endif
                        . Try "All years" or clearing filters, or click <strong>Sync Now</strong> to pull the latest data.
                    </div>
                @else

                {{-- ── Visual report (collapsible) ─────────────────────────────── --}}
                <div class="card collapsed-card" id="sfVisualReport">
                    <div class="card-header d-flex justify-content-between align-items-center" style="background:#f8f0f0;">
                        <h6 class="mb-0 font-weight-bold" style="color:#a02626;">
                            <i class="fas fa-chart-pie mr-2"></i>Visual Report
                        </h6>
                        <button type="button" class="btn btn-sm btn-outline-secondary no-print" data-card-widget="collapse" title="Show / hide the charts">
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                    <div class="card-body" style="display:none;">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="chart-container">
                                    <div class="chart-title">By Application Stage</div>
                                    <div class="chart-wrapper"><canvas id="stageChart"></canvas></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="chart-container">
                                    <div class="chart-title">By Application Level</div>
                                    <div class="chart-wrapper"><canvas id="levelChart"></canvas></div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="chart-container">
                                    <div class="chart-title">Top Programmes</div>
                                    <div class="chart-wrapper"><canvas id="programmeChart"></canvas></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="chart-container">
                                    <div class="chart-title">Top Countries</div>
                                    <div class="chart-wrapper"><canvas id="countryChart"></canvas></div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                <div class="chart-container">
                                    <div class="chart-title">
                                        Applications Over Time
                                        {{ $appYear !== 'all' ? '(' . $appYear . ' window, Jul–Jun)' : '(by intake year)' }}
                                    </div>
                                    <div class="chart-wrapper"><canvas id="trendChart"></canvas></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                @php
                    $completeRows = $applications->filter(fn ($a) => strtolower($a->application_stage ?? '') === 'complete');
                    // The admission letter column and its filter belong to the Complete list: shown once Complete is chosen (tile or stage)
                    $hasComplete = $completeRows->isNotEmpty() && (($tile ?? null) === 'Complete' || ($stage ?? null) === 'Complete');
                    // The invoice columns belong to the "Paid, not yet Complete" list
                    $hasInvoice = ($tile ?? null) === 'paid';
                    // The Question / Rejected lists show when it was questioned or rejected and what was written, latest first
                    $hasReason = in_array($tile ?? null, ['Question', 'Rejected'], true);
                    $reasonWord = ($tile ?? null) === 'Rejected' ? 'Rejected' : 'Questioned';
                @endphp
                {{-- ── Data table ──────────────────────────────────────────────── --}}
                <div class="card no-print">
                    @if($hasComplete)
                    {{-- Complete applications: who has had their admission letter and who has not --}}
                    <div class="px-3 py-2 d-flex align-items-center border-bottom" style="gap:8px; font-size:.85rem;">
                        <label for="sfLetterFilter" class="font-weight-bold text-muted mb-0"><i class="fas fa-envelope-open-text mr-1"></i>Admission letter</label>
                        <select id="sfLetterFilter" class="form-control form-control-sm" style="width:auto;" title="Show only the applicants who have, or have not, had their admission letter">
                            <option value="">All</option>
                            <option value="^\s*Sent\s*$">Sent</option>
                            <option value="Not sent">Not sent</option>
                        </select>
                    </div>
                    @endif
                    <div class="card-body p-0">
                        <table id="applicationsTable" class="table table-sm table-bordered table-striped sf-table mb-0" style="width:100%;">
                            <thead>
                                <tr>
                                    <th class="all no-colvis">#</th>
                                    <th class="all no-colvis">Applicant</th>
                                    <th data-priority="8">Email</th>
                                    <th data-priority="5">Programme</th>
                                    <th data-priority="6">Country</th>
                                    <th data-priority="9">Hospital</th>
                                    <th data-priority="4">Entry Number</th>
                                    <th data-priority="7">Date Applied</th>
                                    <th data-priority="2">Stage</th>
                                    @if($hasComplete)<th data-priority="3">Admission letter</th>@endif
                                    @if($hasReason)
                                    <th data-priority="3">{{ $reasonWord }}</th>
                                    <th data-priority="3">{{ $reasonWord === 'Rejected' ? 'Reason' : 'Question' }}</th>
                                    @endif
                                    @if($hasInvoice)
                                    <th data-priority="3">Invoice no.</th>
                                    <th data-priority="3">Invoice status</th>
                                    <th data-priority="4">Invoiced</th>
                                    <th data-priority="3">Paid</th>
                                    <th data-priority="5">Paid on</th>
                                    <th data-priority="6">Method</th>
                                    @endif
                                    <th class="all no-colvis no-export">View</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($applications as $i => $app)
                                @php
                                    $stageLower = strtolower($app->application_stage ?? '');
                                    $pillClass = 'stage-default';
                                    $stageMap = ['complete' => 'stage-complete', 'approved' => 'stage-complete',
                                            'application received' => 'stage-received', 'question' => 'stage-received',
                                            'in the approval process' => 'stage-review', 'invoiced' => 'stage-review', 'payment verification pending' => 'stage-review',
                                            'rejected' => 'stage-rejected', 'withdrawn by applicant' => 'stage-rejected', 'closed' => 'stage-default'];
                                    if (isset($stageMap[$stageLower])) $pillClass = $stageMap[$stageLower];
                                    elseif (str_contains($stageLower, 'complete')) $pillClass = 'stage-complete';
                                    elseif (str_contains($stageLower, 'received')) $pillClass = 'stage-received';
                                    elseif (str_contains($stageLower, 'review') || str_contains($stageLower, 'pending')) $pillClass = 'stage-review';
                                    elseif (str_contains($stageLower, 'reject') || str_contains($stageLower, 'withdrawn')) $pillClass = 'stage-rejected';
                                @endphp
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td>{{ $app->applicant_name ?: '—' }}</td>
                                    <td>{{ $app->applicant_email ?: '—' }}</td>
                                    <td>{{ $app->programme_name ?: '—' }}</td>
                                    <td>{{ $app->country ?: '—' }}</td>
                                    <td>{{ $app->hospital_name ?: '—' }}</td>
                                    <td>
                                        @if($stageLower !== 'complete')
                                            —
                                        @elseif(!empty($app->trainee_entry_number))
                                            {{ $app->trainee_entry_number }}
                                        @elseif(!empty($app->existing_entry_number))
                                            {{-- Not populated as a new trainee because the person is already in the MIS (matched on email): the entry number they already hold --}}
                                            <span title="Already in the MIS: this application was not added as a new trainee, so the entry number they already hold is shown.">{{ $app->existing_entry_number }}</span>
                                        @elseif($app->pen ?: $app->entry_number)
                                            {{-- No trainee record yet: Salesforce's own number, which can differ from the entry number the MIS issues --}}
                                            <span class="text-muted" title="Salesforce PEN. No trainee record yet, so the MIS entry number has not been issued.">{{ $app->pen ?: $app->entry_number }}</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td data-order="{{ $app->date_of_application }}">
                                        {{ $app->date_of_application ? \Carbon\Carbon::parse($app->date_of_application)->format('d M Y') : '—' }}
                                    </td>
                                    <td style="white-space:nowrap;"><span style="display:inline-block;width:1.05rem;text-align:center;margin-right:.25rem;">@include('review._contact', ['c' => $app->contact ?? null, 'stage' => $app->application_stage])</span><span class="stage-pill {{ $pillClass }}">{{ $app->application_stage ?: '—' }}</span></td>
                                    @if($hasComplete)
                                    <td>
                                        @if($stageLower !== 'complete')
                                            —
                                        @elseif(($app->admission_letter ?? null) === 'sent')
                                            <span class="stage-pill stage-complete" title="{{ $app->admission_letter_sent_at ? 'Sent ' . \Carbon\Carbon::parse($app->admission_letter_sent_at)->format('d M Y') . ' from College Letters' : 'Marked as sent (before letters were sent from College Letters)' }}"><i class="fas fa-check mr-1"></i>Sent</span>
                                        @elseif(($app->admission_letter ?? null) === 'pending')
                                            <span class="stage-pill stage-received" title="This new trainee has not been sent an admission letter yet. College Letters > Admission Letter."><i class="far fa-clock mr-1"></i>Not sent</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    @endif
                                    @if($hasReason)
                                    <td data-order="{{ $app->stage_changed_at ?? '' }}" style="white-space:nowrap;">{{ !empty($app->stage_changed_at) ? \Carbon\Carbon::parse($app->stage_changed_at)->format('d M Y') : '—' }}</td>
                                    <td style="min-width:16rem; max-width:28rem;" @if(!empty($app->reason->text)) title="{{ $app->reason->text }}" @endif>
                                        @if(!empty($app->reason->text)){{ \Illuminate\Support\Str::limit($app->reason->text, 300) }}@if(!empty($app->reason->by)) <span class="text-muted">({{ $app->reason->by }}@if(!empty($app->reason->at)), {{ \Carbon\Carbon::parse($app->reason->at)->format('d M') }}@endif)</span>@endif @else <span class="text-muted">—</span> @endif
                                    </td>
                                    @endif
                                    @if($hasInvoice)
                                    <td>{{ $app->entry_invoice_number ?: '—' }}</td>
                                    <td>{{ $app->entry_invoice_status ?: '—' }}</td>
                                    <td data-order="{{ $app->entry_invoice_amount ?? 0 }}">{{ $app->entry_invoice_amount !== null ? number_format((float) $app->entry_invoice_amount, 2) : '—' }}</td>
                                    <td data-order="{{ $app->entry_payment_amount ?? 0 }}">{{ $app->entry_payment_amount !== null ? number_format((float) $app->entry_payment_amount, 2) : '—' }}</td>
                                    <td data-order="{{ $app->entry_payment_date }}">{{ $app->entry_payment_date ? \Carbon\Carbon::parse($app->entry_payment_date)->format('d M Y') : '—' }}</td>
                                    <td>{{ $app->entry_payment_method ?: '—' }}</td>
                                    @endif
                                    <td class="no-export">
                                        <a href="{{ url('admin/salesforce/view/' . $app->id) }}" class="btn btn-xs btn-light border" title="View application">
                                            <i class="fas fa-eye text-info"></i>
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                @endif

            </div>
        </section>
    </div>
</div>

<script type="application/json" id="sfChartData">
{
    "stage":     { "labels": @json($stageCounts->keys()),     "data": @json($stageCounts->values()) },
    "programme": { "labels": @json($programmeCounts->keys()), "data": @json($programmeCounts->values()) },
    "country":   { "labels": @json($countryCounts->keys()),   "data": @json($countryCounts->values()) },
    "trend":     { "labels": @json($trendLabels),              "data": @json($trendCounts) }
}
</script>
<script type="application/json" id="sfLevelData">
{ "labels": @json($applications->countBy('application_level')->keys()), "data": @json($applications->countBy('application_level')->values()) }
</script>
@endsection

@push('scripts')
<script>
// Print / Export Report prints the Visual Report: open it first if it's collapsed.
function sfPrintReport() {
    var $card = $('#sfVisualReport');
    if ($card.length && $card.hasClass('collapsed-card')) {
        $card.CardWidget('expand');
        setTimeout(function () { window.print(); }, 600);
    } else {
        window.print();
    }
}
$(document).ready(function () {
    // Programme: tick several; the page reloads when the list closes after a change
    var progBefore = $('.sf-prog:checked').map(function () { return this.value; }).get().join('|');
    function progLabel() {
        var on = $('.sf-prog:checked').map(function () { return this.value; }).get();
        $('#sfProgLabel').text(on.length === 0 ? 'All programmes' : on.length === 1 ? on[0] : on.length + ' programmes');
    }
    progLabel();
    $('.sf-multi-menu').on('click', function (e) { e.stopPropagation(); });
    $('.sf-prog').on('change', progLabel);
    $('#sfProgClear').on('click', function (e) { e.preventDefault(); $('.sf-prog').prop('checked', false); progLabel(); });
    $('.sf-multi').on('hidden.bs.dropdown', function () {
        var now = $('.sf-prog:checked').map(function () { return this.value; }).get().join('|');
        if (now !== progBefore) { $(this).closest('form').submit(); }
    });

    // Columns to keep visible: chosen with the Columns button and remembered on this browser (by column name)
    var sfKey = 'sf.columns.v1', sfHeads = $('#applicationsTable thead th').map(function () { return $.trim($(this).text()); }).get(), sfSaved = {};
    try { sfSaved = JSON.parse(localStorage.getItem(sfKey) || '{}') || {}; } catch (e) { sfSaved = {}; }
    var sfHidden = [];
    sfHeads.forEach(function (h, i) { if (sfSaved[h] === false && !$('#applicationsTable thead th').eq(i).hasClass('no-colvis')) { sfHidden.push(i); } });
    var sfExport = { columns: ':visible:not(.no-export)' };

    var sfTable = $('#applicationsTable').DataTable({
        dom: 'Blfrtip',
        responsive: { details: { type: 'inline' } },
        autoWidth: false,
        buttons: [
            { extend: 'colvis', text: '<i class="fas fa-columns mr-1"></i>Columns', className: 'btn-sm', columns: ':not(.no-colvis)', postfixButtons: ['colvisRestore'] },
            { extend: 'copyHtml5',  className: 'btn-sm', exportOptions: sfExport },
            { extend: 'csvHtml5',   className: 'btn-sm', title: 'salesforce_applications', exportOptions: sfExport },
            { extend: 'excelHtml5', className: 'btn-sm', title: 'salesforce_applications', exportOptions: sfExport },
            { extend: 'pdfHtml5',   className: 'btn-sm', title: 'Salesforce Applications', orientation: 'landscape', pageSize: 'A4', exportOptions: sfExport },
            { extend: 'print',      className: 'btn-sm', exportOptions: sfExport }
        ],
        columnDefs: [
            { orderable: false, targets: -1 },
            { orderable: false, targets: 0, render: function (data, type, row, meta) { return meta.row + 1; } },
            { visible: false, targets: sfHidden }
        ],
        lengthMenu: [[25, 50, 75, 100], [25, 50, 75, 100]],
        pageLength: 25,
        order: [[{{ $hasReason ? 9 : 7 }}, 'desc']]
    });

    // remember the choice (also when it is put back with "Restore visibility")
    sfTable.on('column-visibility.dt', function () {
        sfTable.columns().every(function (i) { sfSaved[sfHeads[i]] = this.visible(); });   // keeps the choice for columns not on this list too
        try { localStorage.setItem(sfKey, JSON.stringify(sfSaved)); } catch (e) {}
    });

    // Admission letter filter (the column sits right after Stage)
    $('#sfLetterFilter').on('change', function () {
        sfTable.column(9).search(this.value, true, false).draw();
    });

    var raw, levelRaw;
    try {
        raw = JSON.parse(document.getElementById('sfChartData').text);
        levelRaw = JSON.parse(document.getElementById('sfLevelData').text);
    } catch (e) { console.error('chart data parse error', e); return; }

    // Validated sequential burgundy ramp (light -> dark), interpolated per bar by rank.
    var seqLight = [[217,154,154],[199,107,107],[176,69,74],[160,38,38],[110,26,26]];
    function interp(ramp, t) {
        var n = ramp.length - 1;
        var pos = t * n, i = Math.floor(pos), f = pos - i;
        var a = ramp[Math.min(i, n)], b = ramp[Math.min(i + 1, n)];
        var r = Math.round(a[0] + (b[0]-a[0])*f), g = Math.round(a[1] + (b[1]-a[1])*f), bl = Math.round(a[2] + (b[2]-a[2])*f);
        return 'rgb(' + r + ',' + g + ',' + bl + ')';
    }
    function rampColors(count) {
        if (count <= 1) return ['rgb(160,38,38)'];
        var colors = [];
        for (var i = 0; i < count; i++) colors.push(interp(seqLight, i / (count - 1)));
        return colors;
    }

    var sfCharts = [];
    function makeChart(id, config) {
        var el = document.getElementById(id);
        if (!el) return;
        sfCharts.push(new Chart(el.getContext('2d'), config));
    }
    // The report starts collapsed: size the charts once it's opened.
    $('#sfVisualReport').on('expanded.lte.cardwidget', function () {
        sfCharts.forEach(function (c) { c.resize(); });
    });

    // ── Stage breakdown (horizontal bar, sequential ramp by rank) ──────────────
    if (raw.stage.data.length) {
        var stageColors = rampColors(raw.stage.data.length);
        makeChart('stageChart', {
            type: 'bar',
            data: { labels: raw.stage.labels, datasets: [{ data: raw.stage.data, backgroundColor: stageColors, borderRadius: 4, maxBarThickness: 26 }] },
            options: {
                indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    datalabels: { anchor: 'end', align: 'end', color: cosecsaChartText, font: { size: 11, weight: 'bold' } }
                },
                scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
            },
            plugins: [ChartDataLabels]
        });
    }

    // ── Level breakdown (validated 2-color categorical) ────────────────────────
    if (levelRaw.data.length) {
        makeChart('levelChart', {
            type: 'doughnut',
            data: { labels: levelRaw.labels, datasets: [{ data: levelRaw.data, backgroundColor: ['#a02626', '#2b6ca3'], borderWidth: 2, borderColor: '#fff' }] },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' },
                    datalabels: { color: '#fff', font: { weight: 'bold', size: 13 }, formatter: function (v) { return v; } }
                }
            },
            plugins: [ChartDataLabels]
        });
    }

    // ── Top programmes (horizontal bar) ─────────────────────────────────────────
    if (raw.programme.data.length) {
        var progColors = rampColors(raw.programme.data.length);
        makeChart('programmeChart', {
            type: 'bar',
            data: { labels: raw.programme.labels, datasets: [{ data: raw.programme.data, backgroundColor: progColors, borderRadius: 4, maxBarThickness: 22 }] },
            options: {
                indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    datalabels: { anchor: 'end', align: 'end', color: cosecsaChartText, font: { size: 11, weight: 'bold' } }
                },
                scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
            },
            plugins: [ChartDataLabels]
        });
    }

    // ── Top countries (horizontal bar) ──────────────────────────────────────────
    if (raw.country.data.length) {
        var countryColors = rampColors(raw.country.data.length);
        makeChart('countryChart', {
            type: 'bar',
            data: { labels: raw.country.labels, datasets: [{ data: raw.country.data, backgroundColor: countryColors, borderRadius: 4, maxBarThickness: 22 }] },
            options: {
                indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    datalabels: { anchor: 'end', align: 'end', color: cosecsaChartText, font: { size: 11, weight: 'bold' } }
                },
                scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
            },
            plugins: [ChartDataLabels]
        });
    }

    // ── Trend line (single series, no direct labels — hover tooltip carries detail) ──
    if (raw.trend.data.length) {
        makeChart('trendChart', {
            type: 'line',
            data: {
                labels: raw.trend.labels,
                datasets: [{
                    data: raw.trend.data, borderColor: '#a02626', backgroundColor: 'rgba(160,38,38,.08)',
                    borderWidth: 2, fill: true, tension: .25, pointRadius: 4, pointBackgroundColor: '#a02626'
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false }, datalabels: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            },
            plugins: [ChartDataLabels]
        });
    }
});
</script>
@endpush
