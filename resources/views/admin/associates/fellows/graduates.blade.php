{{-- Fellows > Promote graduates: the candidates who passed an FCS exam, per specialty, to promote to Fellows by examination. --}}
@extends('layout.app')

@php
    $reports = url('admin/exams/fcs_report');
    $fellowsList = url('admin/associates/fellows/list');
@endphp

@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid d-flex flex-wrap align-items-center" style="gap:.6rem;">
            <h1 class="mb-0 mr-auto" style="font-size:1.35rem;">Promote graduates to Fellows &mdash; FCS {{ $year }}</h1>
            <select id="gpYear" class="form-control form-control-sm" style="width:auto;" aria-label="Exam year">
                @foreach ($years as $y)<option value="{{ $y['id'] }}" @selected($y['id'] == $year_id)>{{ $y['year_name'] }}</option>@endforeach
            </select>
            <a href="{{ $fellowsList }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left mr-1"></i> Fellows</a>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            @include('_message')
            <div id="gpMsg" role="status"></div>

            <div class="alert alert-light border small">
                The graduates are the candidates whose <strong>Pass</strong> is finalized on the <a href="{{ $reports }}/gs?year_id={{ $year_id }}" style="color:#a02626; font-weight:600; text-decoration:underline;">FCS report</a>. Promoting gives each a
                <strong>Fellow by Examination</strong> record on the login they already have, with the next Fellow ID and the details from their candidate and training records, and marks their training record
                <strong>Completed</strong>. Someone who is already a Fellow keeps their Fellow ID: the specialty is added to it. Nothing is e-mailed.
            </div>

            <ul class="nav nav-pills mb-2" id="gpTabs" style="gap:.25rem;">
                @foreach ($specialties as $s)
                    @php $n = count($s['rows']); $ready = ($s['counts']['ready'] ?? 0) + ($s['counts']['additional'] ?? 0); @endphp
                    <li class="nav-item">
                        <button type="button" class="nav-link btn btn-sm gp-tab" data-key="{{ $s['key'] }}">
                            {{ preg_replace('/^FCS /', '', $s['name']) }}
                            <span class="badge {{ $s['finalized'] ? ($ready ? 'badge-warning' : 'badge-success') : 'badge-secondary' }} ml-1" title="{{ $s['finalized'] ? $ready . ' still to promote of ' . $n : 'Not finalized' }}">{{ $s['finalized'] ? $ready . '/' . $n : '–' }}</span>
                        </button>
                    </li>
                @endforeach
            </ul>

            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center" style="gap:.5rem;">
                    <strong id="gpTitle"></strong>
                    <input type="search" id="gpSearch" class="form-control form-control-sm" style="max-width:240px;" placeholder="Search number, name, country…" autocomplete="off">
                    <select id="gpState" class="form-control form-control-sm" style="width:auto;" aria-label="Status">
                        <option value="">Any status</option><option value="todo">Still to promote</option><option value="promoted">Promoted</option><option value="fellow">Already a Fellow</option><option value="blocked">Cannot be promoted</option>
                    </select>
                    <small class="text-muted" id="gpShown"></small>
                    <span class="ml-auto"></span>
                    @if ($canManage)
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="gpTickReady"><i class="fas fa-check-double mr-1"></i> Tick all still to promote</button>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="collapse" data-target="#gpCompare"><i class="fas fa-balance-scale mr-1"></i> Check against a list</button>
                    @endif
                </div>

                @if ($canManage)
                <div class="collapse" id="gpCompare">
                    <div class="card-body border-bottom bg-light">
                        <div class="row">
                            <div class="col-lg-6">
                                <label class="small mb-1" for="gpText">Paste the names (one per line, optionally followed by a comma and the country)</label>
                                <textarea id="gpText" class="form-control form-control-sm" rows="5" placeholder="Abdihakim Hussein Mohamed, Kenya"></textarea>
                            </div>
                            <div class="col-lg-6">
                                <label class="small mb-1" for="gpFile">or upload an Excel / CSV sheet</label>
                                <input type="file" id="gpFile" class="form-control-file form-control-sm" accept=".xlsx,.xls,.csv,.txt">
                                <div class="small text-muted mt-1">A <b>Name</b> column (and <b>Country</b>, <b>Specialty</b> if there are such columns) is found by its heading. A sheet of every specialty is cut down to the one chosen here. Nothing is changed by a check.</div>
                                <button type="button" class="btn btn-sm btn-primary mt-2" id="gpCheck"><i class="fas fa-search mr-1"></i> Check</button>
                                <button type="button" class="btn btn-sm btn-link mt-2 d-none" id="gpClearCheck">Clear the check</button>
                            </div>
                        </div>
                        <div id="gpCheckResult" class="mt-2 small"></div>
                    </div>
                </div>
                @endif

                <div class="card-body p-0 table-responsive" style="max-height:62vh;">
                    <div id="gpEmpty" class="p-3 text-muted d-none"></div>
                    <table class="table table-sm table-hover mb-0" id="gpTable">
                        <thead class="thead-light"><tr>
                            @if ($canManage)<th style="width:34px;"><input type="checkbox" id="gpAll" aria-label="Tick everyone shown who can be promoted"></th>@endif
                            <th>Exam no.</th><th>Name</th><th>Country</th><th>Hospital</th><th class="text-right">%</th><th>Status</th><th class="gp-list-col d-none">On the list</th>
                        </tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
                @if ($canManage)
                <div class="card-footer d-flex flex-wrap align-items-center" style="gap:.6rem;">
                    <div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="gpTentative"><label class="custom-control-label small" for="gpTentative" title="Not counted, not in the public directory and not verifying until approved on the Fellow's page">Hold as tentative until approved</label></div>
                    <input type="text" id="gpMeeting" class="form-control form-control-sm d-none" style="max-width:200px;" maxlength="80" placeholder="Meeting, e.g. Graduation 2026">
                    <div class="d-flex align-items-center" style="gap:.35rem;"><label class="small mb-0" for="gpDate">Graduation date</label><input type="date" id="gpDate" class="form-control form-control-sm" style="max-width:160px;" title="Optional. Left empty, the date set in Certificate QR settings is used."></div>
                    <small class="text-muted ml-auto" id="gpHint"></small>
                    <button type="button" class="btn btn-primary" id="gpPromote" disabled><i class="fas fa-user-graduate mr-1"></i> <span>Promote the ticked</span></button>
                </div>
                @endif
            </div>
        </div>
    </section>
</div>

@if ($canManage)
<div class="modal fade" id="gpModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="gpModalTitle">Promote to Fellows</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body">
        <div id="gpModalText"></div>
        @include('admin.exams._confirm_password', ['id' => 'gpPass'])
        <div id="gpModalResult" class="small mt-2"></div>
    </div>
    <div class="modal-footer"><button class="btn btn-light" data-dismiss="modal" id="gpModalClose">Cancel</button><button class="btn btn-primary" id="gpGo" disabled>Promote</button></div>
</div></div></div>
@endif
@endsection

@push('styles')
<style>
    #gpTable td, #gpTable th { vertical-align: middle; font-size: .85rem; }
    #gpTable thead th { position: sticky; top: 0; z-index: 2; }
    .gp-tab { border: 1px solid #dee2e6; background: #fff; }
    .gp-tab.active { background: #a02626; border-color: #a02626; color: #fff; }
    .gp-state { padding: 2px 8px; border-radius: 10px; font-weight: 600; font-size: .75rem; white-space: nowrap; }
    .gp-state.ready { background: #fef3c7; color: #92400e; } .gp-state.additional { background: #dbeafe; color: #1e40af; }
    .gp-state.promoted { background: #dcfce7; color: #166534; } .gp-state.fellow { background: #e5e7eb; color: #374151; }
    .gp-state.changed, .gp-state.no_login, .gp-state.full { background: #fee2e2; color: #991b1b; }
    .gp-list.on { color: #166534; } .gp-list.check { color: #92400e; font-weight: 600; } .gp-list.off { color: #991b1b; }
    body.dark-mode .gp-tab { background: #343a40; border-color: #4b545c; color: #e9ecef; } body.dark-mode .gp-tab.active { background: #a02626; }
</style>
@endpush

@push('scripts')
<script>
$(function () {
    var base = @json(url('admin/associates/fellows/graduates')), year = {{ (int) $year_id }}, token = @json(csrf_token()), canManage = @json($canManage);
    var specialties = @json($specialties), current = null, listing = null;   // listing: the last check of the current specialty
    var esc = function (t) { return $('<div>').text(t == null ? '' : t).html(); };
    var LABEL = { ready: 'Ready', additional: 'Add specialty', promoted: 'Promoted', fellow: 'Already a Fellow', changed: 'Result changed', no_login: 'No login', full: 'No specialty left' };
    var TODO = ['ready', 'additional'];

    function say(text, kind) { $('#gpMsg').html('<div class="alert alert-' + kind + ' alert-dismissible py-2">' + esc(text) + '<button type="button" class="close" data-dismiss="alert">&times;</button></div>'); window.scrollTo({ top: 0, behavior: 'smooth' }); }
    function spec() { return specialties.filter(function (s) { return s.key === current; })[0]; }
    function plain(t) { return String(t || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/\s+/g, ' ').trim(); }

    function show(key) {
        current = key; listing = null; sessionStorage.setItem('gpTab', key);
        $('.gp-tab').removeClass('active').filter('[data-key=' + key + ']').addClass('active');
        var s = spec();
        $('#gpTitle').text(s.name + ' — ' + s.rows.length + ' graduate' + (s.rows.length === 1 ? '' : 's'));
        $('#gpCheckResult').empty(); $('#gpClearCheck').addClass('d-none'); $('.gp-list-col').addClass('d-none');
        draw();
    }
    function row(r) {
        var l = listing && listing.graduates[r.id], tick = canManage && TODO.indexOf(r.state) !== -1;
        var fellow = r.fellow_id_number ? ' <small class="text-muted">Fellow ' + esc(r.fellow_id_number) + (r.fellow_year ? ' (' + esc(r.fellow_year) + ')' : '') + '</small>' : '';
        var onList = '';
        if (listing) {
            if (!l) onList = '<span class="gp-list off"><i class="fas fa-times mr-1"></i>Not on the list</span>';
            else if (l.kind === 'possible' || l.kind === 'partial' || l.country_differs) onList = '<span class="gp-list check" title="Listed as ' + esc(l.listed_as) + '"><i class="fas fa-question-circle mr-1"></i>Check: ' + esc(l.listed_as) + (l.country_differs ? ' (other country)' : '') + '</span>';
            else onList = '<span class="gp-list on"><i class="fas fa-check mr-1"></i>On the list</span>';
        }
        return '<tr data-id="' + r.id + '" data-state="' + r.state + '" data-text="' + esc(plain(r.number + ' ' + r.name + ' ' + r.country + ' ' + r.hospital)) + '">'
            + (canManage ? '<td><input type="checkbox" class="gp-pick" ' + (tick ? '' : 'disabled') + ' aria-label="Tick ' + esc(r.number) + '"></td>' : '')
            + '<td class="text-nowrap"><strong>' + esc(r.number) + '</strong></td><td>' + esc(r.name) + '</td><td>' + esc(r.country || '–') + '</td><td>' + esc(r.hospital || '–') + '</td>'
            + '<td class="text-right">' + (r.percent == null ? '–' : (+r.percent).toFixed(2).replace(/\.?0+$/, '')) + '</td>'
            + '<td><span class="gp-state ' + r.state + '" title="' + esc(r.note || '') + '">' + LABEL[r.state] + '</span>' + fellow + '</td>'
            + '<td class="gp-list-col ' + (listing ? '' : 'd-none') + '">' + onList + '</td></tr>';
    }
    function draw() {
        var s = spec(), body = $('#gpTable tbody');
        $('#gpEmpty').toggleClass('d-none', s.finalized && s.rows.length > 0);
        if (!s.finalized) $('#gpEmpty').html('The results of this exam are not finalized, so it has no graduates yet. Press <b>Finalize results</b> on its <a href="' + @json($reports) + '/' + s.key + '?year_id=' + year + '">report</a>.');
        else if (!s.rows.length) $('#gpEmpty').text('Nobody passed this exam.');
        body.html(s.rows.map(row).join('')); filter();
    }
    function filter() {
        var q = plain($('#gpSearch').val()), st = $('#gpState').val(), shown = 0, rows = $('#gpTable tbody tr');
        rows.each(function () {
            var r = $(this), state = r.attr('data-state');
            var inState = !st || (st === 'todo' ? TODO.indexOf(state) !== -1 : st === 'blocked' ? ['changed', 'no_login', 'full'].indexOf(state) !== -1 : state === st);
            var ok = inState && (!q || r.attr('data-text').indexOf(q) !== -1); r.toggle(ok); if (ok) shown++;
        });
        $('#gpShown').text(shown === rows.length ? rows.length + ' shown' : shown + ' of ' + rows.length);
        ready();
    }
    function ticked() { return $('.gp-pick:checked').closest('tr'); }
    function ready() {
        var n = ticked().length, adds = ticked().filter('[data-state=additional]').length;
        $('#gpPromote').prop('disabled', !n).find('span').text(n ? 'Promote the ticked (' + n + ')' : 'Promote the ticked');
        $('#gpHint').text(n ? (n - adds) + ' new Fellow' + (n - adds === 1 ? '' : 's') + (adds ? ' and ' + adds + ' specialt' + (adds === 1 ? 'y' : 'ies') + ' added' : '') : 'Tick the graduates to promote.');
    }
    $('.gp-tab').on('click', function () { show($(this).data('key')); });
    $('#gpSearch').on('input', function () { $('.gp-pick, #gpAll').prop('checked', false); filter(); });
    $('#gpState').on('change', function () { $('.gp-pick, #gpAll').prop('checked', false); filter(); });
    $('#gpTable').on('change', '.gp-pick', ready);
    $('#gpAll').on('change', function () { $('#gpTable tbody tr:visible .gp-pick:enabled').prop('checked', this.checked); ready(); });
    $('#gpTickReady').on('click', function () { $('#gpState').val('todo'); filter(); $('#gpTable tbody tr:visible .gp-pick:enabled').prop('checked', true); ready(); });
    $('#gpYear').on('change', function () { location.href = base + '?year_id=' + this.value; });
    $('#gpTentative').on('change', function () { $('#gpMeeting').toggleClass('d-none', !this.checked); });

    // ── the check against a list ──
    $('#gpCheck').on('click', function () {
        var data = new FormData(), file = $('#gpFile')[0].files[0], s = spec();
        data.append('year_id', year); data.append('exam', s.key); data.append('specialty', s.name); data.append('_token', token);
        if (file) data.append('file', file); else data.append('text', $('#gpText').val());
        var button = $(this).prop('disabled', true);
        $.ajax({ method: 'POST', url: base + '/compare', data: data, processData: false, contentType: false, dataType: 'json', headers: { 'X-CSRF-TOKEN': token } }).done(function (r) {
            listing = r; var m = r.summary;
            $('.gp-list-col').removeClass('d-none'); $('#gpClearCheck').removeClass('d-none'); draw();
            var lines = ['<strong>' + m.matched + ' of ' + m.graduates + ' graduates are on the list</strong> (' + m.listed + ' names read).'];
            if (m.to_check) lines.push(m.to_check + ' matched only loosely (a name left out, another country): marked <b>Check</b>, and not ticked for you.');
            var notListed = s.rows.filter(function (x) { return !r.graduates[x.id]; });
            if (notListed.length) lines.push('<span class="text-danger">On the system but not on the list (' + notListed.length + '):</span> ' + notListed.map(function (x) { return esc(x.number + ' ' + x.name); }).join('; '));
            var lost = r.entries.filter(function (e) { return e.matched === null; });
            if (lost.length) lines.push('<span class="text-danger">On the list but not among the graduates (' + lost.length + '):</span> ' + lost.map(function (e) { return esc(e.name + (e.country ? ' (' + e.country + ')' : '')); }).join('; '));
            if (!notListed.length && !lost.length && !m.to_check) lines.push('<span class="text-success">The list and the system agree.</span>');
            lines.push('<button type="button" class="btn btn-xs btn-outline-primary mt-1" id="gpTickList">Tick the ones on the list that are still to promote</button>');
            $('#gpCheckResult').html(lines.join('<br>'));
        }).fail(function (x) { $('#gpCheckResult').html('<span class="text-danger">' + esc((x.responseJSON && x.responseJSON.message) || 'The check could not be made.') + '</span>'); })
          .always(function () { button.prop('disabled', false); });
    });
    $('#gpCheckResult').on('click', '#gpTickList', function () {
        $('.gp-pick').prop('checked', false);
        $('#gpTable tbody tr').each(function () {
            var id = $(this).data('id'), l = listing && listing.graduates[id];
            if (l && l.kind !== 'possible' && l.kind !== 'partial' && !l.country_differs) $(this).find('.gp-pick:enabled').prop('checked', true);
        }); ready();
    });
    $('#gpClearCheck').on('click', function () { listing = null; $('#gpCheckResult').empty(); $(this).addClass('d-none'); $('.gp-list-col').addClass('d-none'); draw(); });

    // ── promoting ──
    var ids = [];
    $('#gpPromote').on('click', function () {
        var s = spec(), rows = ticked(), adds = rows.filter('[data-state=additional]').length, n = rows.length;
        ids = rows.map(function () { return $(this).data('id'); }).get();
        $('#gpModalResult').empty(); $('#gpPass').val(''); $('#gpPassError').text(''); $('#gpPassWrap').show(); $('#gpGo').prop('disabled', true).removeClass('d-none').text('Promote ' + n); $('#gpModalClose').text('Cancel');
        $('#gpModalText').html('<p>Promote <strong>' + (n - adds) + ' graduate' + (n - adds === 1 ? '' : 's') + '</strong> of ' + esc(s.name) + ' to <strong>Fellow by Examination</strong>'
            + (adds ? ' and add the specialty to <strong>' + adds + '</strong> who ' + (adds === 1 ? 'is already a Fellow' : 'are already Fellows') : '') + '?</p>'
            + '<ul class="small"><li>Each gets the next Fellow ID' + ($('#gpTentative').prop('checked') ? ', held as <b>tentative</b>' : '') + '.</li><li>Their training record is marked Completed.</li><li>Nothing is e-mailed.</li></ul>'
            + '<p class="small text-muted mb-0">Fellow IDs are also logins, so this cannot be undone from here. A Fellow can be edited or removed on their own page.</p>');
        $('#gpModal').modal('show');
    });
    function goReady() { $('#gpGo').prop('disabled', !$('#gpPass').val()); }
    $('#gpPass').on('input', goReady).on('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); $('#gpGo:enabled').trigger('click'); } });
    $('#gpModal').on('hidden.bs.modal', function () { $('#gpPass').val(''); if ($('#gpGo').hasClass('d-none')) location.reload(); });
    $('#gpGo').on('click', function () {
        var button = $(this).prop('disabled', true);
        $.ajax({ method: 'POST', url: base + '/promote', dataType: 'json', headers: { 'X-CSRF-TOKEN': token },
            data: { year_id: year, exam: current, candidate_ids: ids, tentative: $('#gpTentative').prop('checked') ? 1 : 0, meeting: $('#gpMeeting').val(), graduation_date: $('#gpDate').val(), current_password: $('#gpPass').val() } })
        .done(function (r) {
            var bad = r.results.filter(function (x) { return x.status === 'skipped' || x.status === 'failed'; });
            $('#gpModalText').html('<div class="alert alert-success py-2 mb-2">' + esc(r.message) + '</div>'); $('#gpPassWrap').hide(); button.addClass('d-none'); $('#gpModalClose').text('Close');
            $('#gpModalResult').html('<div style="max-height:220px; overflow:auto;">' + r.results.map(function (x) {
                return '<div class="' + (x.status === 'promoted' || x.status === 'added' ? '' : 'text-danger') + '"><strong>' + esc(x.number || x.id) + '</strong> ' + esc(x.message) + '</div>'; }).join('') + '</div>');
        }).fail(function (x) {
            var j = x.responseJSON || {};
            if (j.password) { $('#gpPass').val('').trigger('focus'); $('#gpPassError').text(j.message); goReady(); return; }
            $('#gpModalText').html('<div class="alert alert-danger py-2 mb-0">' + esc(j.message || 'That could not be done. Reload the page to see what was done.') + '</div>'); $('#gpPassWrap').hide(); button.addClass('d-none'); $('#gpModalClose').text('Close');
        });
    });

    var first = sessionStorage.getItem('gpTab');
    show(specialties.some(function (s) { return s.key === first; }) ? first : (specialties.filter(function (s) { return s.rows.length; })[0] || specialties[0]).key);
});
</script>
@endpush
