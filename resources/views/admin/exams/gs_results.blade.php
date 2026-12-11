@extends('layout.app')

@section('content')

<div class="wrapper">
    <div class="content-wrapper">
        <section class="content-header">
        </section>

        <div class="col-md-12">
            @include('_message')
            @includeWhen(!empty($simulation), 'admin.exams._sim_banner', ['note' => $simulation['note'] ?? ''])
        </div>

        <section class="content">
            <div class="container-wrapper">
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem;">
                                <h3 class="card-title mb-0 mr-auto">GS Results — {{ $selectedYearName }}</h3>
                                @include('admin.exams._names_toggle')
                                @if (empty($simulation))
                                <a class="btn btn-sm btn-success" href="{{ url('admin/exams/fcs_report/gs') }}?year_id={{ $selectedYearId }}"><i class="fas fa-file-excel mr-1"></i> Settings &amp; reports</a>
                                <form method="GET" action="{{ url('admin/exams/gs_results') }}" class="d-flex align-items-center flex-shrink-0" style="gap:.4rem;">
                                    <select name="year_id" class="form-control form-control-sm flex-shrink-0" style="width:110px;">
                                        @foreach($allYears as $yr)
                                            <option value="{{ $yr->id }}" {{ $selectedYearId == $yr->id ? 'selected' : '' }}>
                                                {{ $yr->year_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn btn-danger flex-shrink-0" style="white-space:nowrap;padding:4px 12px;font-size:.85rem;">
                                        Filter
                                    </button>
                                </form>
                                @endif
                            </div>

                            <div class="card-body">
                                <div class="mb-3 d-flex flex-wrap align-items-center" style="gap:.5rem;">
                                    {{-- Stations 1-4 are the morning session, 5-8 the afternoon one --}}
                                    <span class="small font-weight-bold text-muted">Session:</span>
                                    <div class="btn-group btn-group-sm mr-3" role="group" aria-label="Session">
                                        @foreach (['all' => 'All', 'am' => 'Morning (1-4)', 'pm' => 'Afternoon (5-8)'] as $key => $label)
                                            <button type="button" class="btn gs-session {{ $key === 'all' ? 'btn-primary active' : 'btn-outline-primary' }}" data-session="{{ $key }}" aria-pressed="{{ $key === 'all' ? 'true' : 'false' }}">{{ $label }}</button>
                                        @endforeach
                                    </div>
                                    <label class="mb-0 small font-weight-bold text-muted">Min Total Score:</label>
                                    <input type="number" id="gsMinScore" class="form-control form-control-sm"
                                           min="0" placeholder="e.g. 150" style="width:110px;">
                                    <button id="gsClearScore" class="btn btn-sm btn-outline-secondary">
                                        <i class="fas fa-times mr-1"></i>Clear
                                    </button>
                                    <small class="text-muted ml-2" id="gsFilteredCount"></small>
                                    <div class="ml-auto">@include('admin.exams._questions_note')</div>
                                </div>
                                <table id="gsresultstable" class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th>Candidate ID</th>
                                            <th class="cand-name">Name</th>
                                            @for ($i = 1; $i <= 8; $i++)
                                                <th>Station {{ $i }}</th>
                                            @endfor
                                            <th>Total Marks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($getResults as $value)
                                        @php
                                            $all = collect($value->stations);
                                            $gsTotal = $all->sum('total_sum');
                                            // each session's total; empty when the candidate has no mark in it
                                            $morning = $all->filter(fn ($s) => $s->station_id <= 4);
                                            $afternoon = $all->filter(fn ($s) => $s->station_id > 4);
                                        @endphp
                                        <tr data-total="{{ $gsTotal }}" data-am="{{ $morning->isEmpty() ? '' : $morning->sum('total_sum') }}" data-pm="{{ $afternoon->isEmpty() ? '' : $afternoon->sum('total_sum') }}">
                                            <td class="text-nowrap">{{ $value->candidate_id }}@if (empty($simulation))<button type="button" class="cs-sum-open" data-exam="gs" data-id="{{ $value->cnd_id }}" data-year="{{ $selectedYearId }}" title="Summary of every station" aria-label="Summary of {{ $value->candidate_id }}"><i class="fas fa-clipboard-list"></i></button>@endif</td>
                                            <td class="cand-name">{{ $value->fullname }}</td>
                                            @for ($i = 1; $i <= 8; $i++)
                                                <td>
                                                    @php
                                                        $station = collect($value->stations)->firstWhere('station_id', $i);
                                                    @endphp
                                                    @if ($station)
                                                        <a href="{{ (!empty($simulation) ? $simulation['station'] : url('admin/exams/gs_station_results')) . '/' . $value->cnd_id . '/' . $station->station_id }}"
                                                           class="ex-tip" data-examiners="{{ json_encode($station->examiners ?? []) }}" style="color: inherit; text-decoration: none;">
                                                           {{ $station->total_sum }}
                                                        </a>
                                                    @else
                                                        {{ ' ' }}
                                                    @endif
                                                </td>
                                            @endfor
                                            <td><b>{{ collect($value->stations)->sum('total_sum') }}</b></td>
                                        </tr>
                                        @endforeach                                        
                                        
                                    </tbody>
                                    
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

    @include('admin.exams._examiner_hover')
    @includeWhen(empty($simulation), 'admin.exams._candidate_drawer')
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    // all | am | pm, remembered in this browser, as the table remembers which columns it hid
    var SESSION_KEY = 'cosecsa.gsResultsSession', session = 'all';
    try { session = localStorage.getItem(SESSION_KEY) || 'all'; } catch (e) {}
    if (session !== 'am' && session !== 'pm') session = 'all';

    // the stations of the other session are hidden and left out of the exports; the total is the session's own
    function showSession() {
        var dt = $('#gsresultstable').DataTable();
        for (var station = 1; station <= 8; station++) {
            var column = dt.column(station + 1), shown = session === 'all' || (session === 'am') === (station <= 4);
            $(column.header()).toggleClass('session-off', !shown);
            column.visible(shown, false);
        }
        dt.rows().every(function () {
            var total = $(this.node()).attr(session === 'all' ? 'data-total' : 'data-' + session);
            dt.cell(this.index(), 10).data('<b>' + (total === '' ? '' : total) + '</b>');
        });
        var label = session === 'am' ? 'Morning Total' : (session === 'pm' ? 'Afternoon Total' : 'Total Marks');
        $(dt.column(10).header()).text(label);
        dt.settings()[0].aoColumns[10].sTitle = label;   // the label of the row shown under a candidate on narrow screens
        $('.gs-session').removeClass('btn-primary active').addClass('btn-outline-primary').attr('aria-pressed', 'false');
        $('.gs-session[data-session="' + session + '"]').removeClass('btn-outline-primary').addClass('btn-primary active').attr('aria-pressed', 'true');
        dt.columns.adjust();
        if (dt.responsive && dt.responsive.recalc) dt.responsive.recalc();
        redraw();
    }

    function redraw() {
        var dt   = $('#gsresultstable').DataTable();
        dt.draw();
        var info = dt.page.info();
        $('#gsFilteredCount').text(
            info.recordsDisplay < info.recordsTotal
                ? 'Showing ' + info.recordsDisplay + ' of ' + info.recordsTotal : ''
        );
    }

    $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
        if (settings.nTable.id !== 'gsresultstable') return true;
        var $row = $($(settings.nTable).DataTable().row(dataIndex).node());
        var total = $row.attr(session === 'all' ? 'data-total' : 'data-' + session);
        if (session !== 'all' && total === '') return false;   // no mark in this session
        var min = parseInt($('#gsMinScore').val(), 10);
        return isNaN(min) || parseInt(total, 10) >= min;
    });

    $('.gs-session').on('click', function () {
        session = $(this).data('session');
        try { localStorage.setItem(SESSION_KEY, session); } catch (e) {}
        showSession();
    });

    $('#gsMinScore').on('input', redraw);
    $('#gsClearScore').on('click', function () {
        $('#gsMinScore').val('');
        redraw();
        $('#gsFilteredCount').text('');
    });

    $('[data-toggle="popover"]').popover();

    // "All" is what the page arrives as, so the table is only touched for a chosen session
    if (session !== 'all' && $.fn.dataTable.isDataTable('#gsresultstable')) showSession();
});
</script>
@endpush
