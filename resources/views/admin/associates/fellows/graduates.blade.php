{{-- Fellows > Promote Graduates: the candidates who passed an FCS exam, per specialty, to promote to Fellows by examination. --}}
@extends('layout.app')

@php
    $reports = url('admin/exams/fcs_report');
    $fellowsList = url('admin/associates/fellows/list');
@endphp

@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <a href="{{ $fellowsList }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left mr-1"></i> Back to Fellows</a>
                </div>
                <div class="col-sm-6 text-right">
                    @if ($canManage)
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="gpOpenCompare"><i class="fas fa-balance-scale mr-1"></i> Check against a list</button>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <div class="col-md-12">@include('_message')</div>
    <div class="col-md-12" id="gpMsg" role="status"></div>

    <section class="content">
        <div class="container-fluid">

            {{-- Filter bar --}}
            <div class="card card-outline card-secondary mb-2 shadow-sm">
                <div class="card-body py-2 d-flex flex-wrap align-items-center" style="gap:.5rem;">
                    <select id="gpSpec" class="form-control form-control-sm" style="width:auto;" aria-label="Specialty">
                        @foreach ($specialties as $s)
                            @php $todo = ($s['counts']['ready'] ?? 0) + ($s['counts']['additional'] ?? 0); @endphp
                            <option value="{{ $s['key'] }}">{{ preg_replace('/^FCS /', '', $s['name']) }} — {{ $s['finalized'] ? count($s['rows']) . ($todo ? ' (' . $todo . ' to promote)' : '') : 'not finalized' }}</option>
                        @endforeach
                    </select>
                    <select id="gpYear" class="form-control form-control-sm" style="width:auto;" aria-label="Exam year">
                        @foreach ($years as $y)<option value="{{ $y['id'] }}" @selected($y['id'] == $year_id)>{{ $y['year_name'] }}</option>@endforeach
                    </select>
                    <select id="gpState" class="form-control form-control-sm" style="width:auto;" aria-label="Status">
                        <option value="">Any status</option><option value="todo">To promote</option><option value="promoted">Promoted</option><option value="fellow">Already a Fellow</option><option value="blocked">Cannot be promoted</option>
                    </select>
                    <input type="search" id="gpSearch" class="form-control form-control-sm" style="max-width:260px;" placeholder="Search number, name, country…" autocomplete="off">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="gpReset"><i class="fas fa-times mr-1"></i> Clear</button>
                </div>
            </div>

            @if ($canManage)
            {{-- Bulk bar --}}
            <div class="card card-outline card-info mb-2 shadow-sm">
                <div class="card-body py-2 d-flex flex-wrap align-items-center" style="gap:.6rem;">
                    <strong class="mr-1"><i class="fas fa-user-graduate mr-1"></i> Promote to Fellows</strong>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="gpTickReady">Select everyone to promote</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="gpClearTicks" style="display:none;">Clear selection</button>
                    <span class="text-muted small" id="gpHint">Tick graduates in the list below.</span>
                    <span class="ml-auto"><button type="button" class="btn btn-sm btn-success" id="gpPromote" disabled><i class="fas fa-level-up-alt mr-1"></i> <span>Promote</span></button></span>
                </div>
            </div>
            @endif

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0" id="gpTitle">Graduates</h3>
                    <small class="text-muted" id="gpShown"></small>
                </div>
                <div class="card-body">
                    <p id="gpEmpty" class="text-muted d-none mb-0"></p>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped" id="gpTable">
                            <thead><tr>
                                @if ($canManage)<th style="width:34px;"><input type="checkbox" id="gpAll" aria-label="Tick everyone shown who can be promoted"></th>@endif
                                <th>Exam No.</th><th>Name</th><th>Country</th><th>Hospital</th><th class="text-right">%</th><th>Status</th><th class="gp-list-col d-none">On the list</th>
                            </tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer small text-muted">
                    Graduates are the candidates whose Pass is finalized on the <a href="{{ $reports }}/gs?year_id={{ $year_id }}">FCS report</a>. Promoting gives each a Fellow by Examination record on their existing login and marks their training record Completed. Nothing is e-mailed.
                </div>
            </div>
        </div>
    </section>
</div>

@if ($canManage)
{{-- Check against a list --}}
<div class="modal fade" id="gpCompareModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Check against a list</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body">
        <p class="small text-muted">Compare an official list with the graduates of <strong id="gpCompareSpec"></strong>. Nothing is changed by a check.</p>
        <div class="row">
            <div class="col-md-6 mb-2">
                <label class="small mb-1" for="gpText">Paste the names, one per line (a comma and the country may follow)</label>
                <textarea id="gpText" class="form-control form-control-sm" rows="7" placeholder="Abdihakim Hussein Mohamed, Kenya"></textarea>
            </div>
            <div class="col-md-6 mb-2">
                <label class="small mb-1" for="gpFile">or upload an Excel / CSV sheet</label>
                <input type="file" id="gpFile" class="form-control-file" accept=".xlsx,.xls,.csv,.txt">
                <p class="small text-muted mt-2 mb-0">The Name column (and Country, Specialty) is found by its heading. A sheet of every specialty is cut down to the one chosen.</p>
            </div>
        </div>
        <div id="gpCheckResult" class="small mt-1"></div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-sm btn-link mr-auto d-none" id="gpClearCheck">Clear the check</button>
        <button type="button" class="btn btn-sm btn-light" data-dismiss="modal">Close</button>
        <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="gpTickList">Select those on the list</button>
        <button type="button" class="btn btn-sm btn-primary" id="gpCheck">Check</button>
    </div>
</div></div></div>

{{-- Promote --}}
<div class="modal fade" id="gpModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Promote to Fellows</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body">
        <div id="gpModalText"></div>
        <div id="gpOptions">
            <div class="form-group mb-2">
                <label class="small mb-1" for="gpDate">Graduation date <span class="text-muted">(optional; otherwise the date in Certificate QR settings)</span></label>
                <input type="date" id="gpDate" class="form-control form-control-sm" style="max-width:180px;">
            </div>
            <div class="custom-control custom-checkbox">
                <input type="checkbox" class="custom-control-input" id="gpTentative"><label class="custom-control-label small" for="gpTentative">Hold as tentative until approved (not counted or public until then)</label>
            </div>
            <input type="text" id="gpMeeting" class="form-control form-control-sm mt-2 d-none" style="max-width:260px;" maxlength="80" placeholder="Meeting, e.g. Graduation 2026">
        </div>
        @include('admin.exams._confirm_password', ['id' => 'gpPass'])
        <div id="gpModalResult" class="small mt-2"></div>
    </div>
    <div class="modal-footer"><button class="btn btn-sm btn-light" data-dismiss="modal" id="gpModalClose">Cancel</button><button class="btn btn-sm btn-primary" id="gpGo" disabled>Promote</button></div>
</div></div></div>
@endif
@endsection

@push('styles')
<style>
    #gpTable td, #gpTable th { vertical-align: middle; }
    .gp-list.check { color: #b45309; }
    .gp-list.off { color: #dc3545; }
    .gp-list.on { color: #28a745; }
</style>
@endpush

@push('scripts')
<script>
$(function () {
    var base = @json(url('admin/associates/fellows/graduates')), year = {{ (int) $year_id }}, token = @json(csrf_token()), canManage = @json($canManage);
    var reports = @json($reports), specialties = @json($specialties), current = null, listing = null;   // listing: the last check of the current specialty
    var esc = function (t) { return $('<div>').text(t == null ? '' : t).html(); };
    var LABEL = { ready: ['To promote', 'secondary'], additional: ['Add specialty', 'info'], promoted: ['Promoted', 'success'], fellow: ['Already a Fellow', 'secondary'], changed: ['Result changed', 'danger'], no_login: ['No login', 'danger'], full: ['No specialty left', 'danger'] };
    var TODO = ['ready', 'additional'];

    function say(text, kind) { $('#gpMsg').html('<div class="alert alert-' + kind + ' alert-dismissible py-2">' + esc(text) + '<button type="button" class="close" data-dismiss="alert">&times;</button></div>'); window.scrollTo({ top: 0, behavior: 'smooth' }); }
    function spec() { return specialties.filter(function (s) { return s.key === current; })[0]; }
    function plain(t) { return String(t || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/\s+/g, ' ').trim(); }
    function pct(v) { return v == null ? '–' : (+v).toFixed(2).replace(/\.?0+$/, ''); }

    function show(key) {
        current = key; listing = null; sessionStorage.setItem('gpSpec', key); $('#gpSpec').val(key);
        $('#gpCheckResult').empty(); $('#gpClearCheck, #gpTickList').addClass('d-none'); $('.gp-list-col').addClass('d-none'); $('#gpCompareSpec').text(spec().name);
        $('#gpTitle').text('Graduates — ' + spec().name + ' ' + @json($year));
        draw();
    }
    function row(r, i) {
        var l = listing && listing.graduates[r.id], tick = canManage && TODO.indexOf(r.state) !== -1, st = LABEL[r.state];
        var fellow = r.fellow_id_number ? '<div class="small text-muted">Fellow ' + esc(r.fellow_id_number) + (r.fellow_year ? ' (' + esc(r.fellow_year) + ')' : '') + '</div>' : '';
        var onList = '';
        if (listing) {
            if (!l) onList = '<span class="gp-list off">Not on the list</span>';
            else if (l.kind === 'possible' || l.kind === 'partial' || l.country_differs) onList = '<span class="gp-list check" title="Listed as ' + esc(l.listed_as) + '">Check: ' + esc(l.listed_as) + (l.country_differs ? ' (other country)' : '') + '</span>';
            else onList = '<span class="gp-list on">On the list</span>';
        }
        return '<tr data-id="' + r.id + '" data-state="' + r.state + '" data-text="' + esc(plain(r.number + ' ' + r.name + ' ' + r.country + ' ' + r.hospital)) + '">'
            + (canManage ? '<td><input type="checkbox" class="gp-pick" ' + (tick ? '' : 'disabled') + ' aria-label="Tick ' + esc(r.number) + '"></td>' : '')
            + '<td class="text-nowrap">' + esc(r.number) + '</td><td>' + esc(r.name) + '</td><td>' + esc(r.country || '–') + '</td><td>' + esc(r.hospital || '–') + '</td>'
            + '<td class="text-right">' + pct(r.percent) + '</td>'
            + '<td><span class="badge badge-' + st[1] + '" title="' + esc(r.note || '') + '">' + st[0] + '</span>' + fellow + '</td>'
            + '<td class="gp-list-col ' + (listing ? '' : 'd-none') + '">' + onList + '</td></tr>';
    }
    function draw() {
        var s = spec();
        $('#gpEmpty').toggleClass('d-none', s.finalized && s.rows.length > 0).removeClass('mb-3');
        if (!s.finalized) $('#gpEmpty').html('The results of this exam are not finalized, so it has no graduates yet. Press Finalize results on its <a href="' + reports + '/' + s.key + '?year_id=' + year + '">report</a>.');
        else if (!s.rows.length) $('#gpEmpty').text('Nobody passed this exam.');
        $('#gpTable').toggle(s.rows.length > 0);
        $('#gpTable tbody').html(s.rows.map(row).join('')); filter();
    }
    function filter() {
        var q = plain($('#gpSearch').val()), st = $('#gpState').val(), shown = 0, rows = $('#gpTable tbody tr');
        rows.each(function () {
            var r = $(this), state = r.attr('data-state');
            var inState = !st || (st === 'todo' ? TODO.indexOf(state) !== -1 : st === 'blocked' ? ['changed', 'no_login', 'full'].indexOf(state) !== -1 : state === st);
            var ok = inState && (!q || r.attr('data-text').indexOf(q) !== -1); r.toggle(ok); if (ok) shown++;
        });
        $('#gpShown').text(rows.length ? (shown === rows.length ? rows.length + ' graduates' : shown + ' of ' + rows.length) : '');
        ready();
    }
    function ticked() { return $('.gp-pick:checked').closest('tr'); }
    function ready() {
        var n = ticked().length, adds = ticked().filter('[data-state=additional]').length;
        $('#gpPromote').prop('disabled', !n).find('span').text(n ? 'Promote ' + n : 'Promote');
        $('#gpClearTicks').toggle(n > 0);
        $('#gpHint').text(n ? n + ' selected: ' + (n - adds) + ' new Fellow' + (n - adds === 1 ? '' : 's') + (adds ? ', ' + adds + ' specialt' + (adds === 1 ? 'y' : 'ies') + ' to add' : '') + '.' : 'Tick graduates in the list below.');
    }
    $('#gpSpec').on('change', function () { show(this.value); });
    $('#gpSearch').on('input', function () { $('.gp-pick, #gpAll').prop('checked', false); filter(); });
    $('#gpState').on('change', function () { $('.gp-pick, #gpAll').prop('checked', false); filter(); });
    $('#gpReset').on('click', function () { $('#gpSearch').val(''); $('#gpState').val(''); $('.gp-pick, #gpAll').prop('checked', false); filter(); });
    $('#gpTable').on('change', '.gp-pick', ready);
    $('#gpAll').on('change', function () { $('#gpTable tbody tr:visible .gp-pick:enabled').prop('checked', this.checked); ready(); });
    $('#gpTickReady').on('click', function () { $('#gpTable tbody tr:visible').each(function () { if (TODO.indexOf($(this).attr('data-state')) !== -1) $(this).find('.gp-pick:enabled').prop('checked', true); }); ready(); });
    $('#gpClearTicks').on('click', function () { $('.gp-pick, #gpAll').prop('checked', false); ready(); });
    $('#gpYear').on('change', function () { location.href = base + '?year_id=' + this.value; });
    $('#gpTentative').on('change', function () { $('#gpMeeting').toggleClass('d-none', !this.checked); });

    // ── the check against a list ──
    $('#gpOpenCompare').on('click', function () { $('#gpCompareModal').modal('show'); });
    $('#gpCheck').on('click', function () {
        var data = new FormData(), file = $('#gpFile')[0].files[0], s = spec();
        data.append('year_id', year); data.append('exam', s.key); data.append('specialty', s.name); data.append('_token', token);
        if (file) data.append('file', file); else data.append('text', $('#gpText').val());
        var button = $(this).prop('disabled', true);
        $.ajax({ method: 'POST', url: base + '/compare', data: data, processData: false, contentType: false, dataType: 'json', headers: { 'X-CSRF-TOKEN': token } }).done(function (r) {
            listing = r; var m = r.summary;
            $('.gp-list-col').removeClass('d-none'); $('#gpClearCheck, #gpTickList').removeClass('d-none'); draw();
            var lines = ['<strong>' + m.matched + ' of ' + m.graduates + ' graduates are on the list</strong> (' + m.listed + ' names read).'];
            if (m.to_check) lines.push(m.to_check + ' matched only loosely (a name left out, another country): shown as <b>Check</b> in the table and not selected for you.');
            var notListed = s.rows.filter(function (x) { return !r.graduates[x.id]; });
            if (notListed.length) lines.push('<span class="text-danger">On the system but not on the list (' + notListed.length + '):</span> ' + notListed.map(function (x) { return esc(x.number + ' ' + x.name); }).join('; '));
            var lost = r.entries.filter(function (e) { return e.matched === null; });
            if (lost.length) lines.push('<span class="text-danger">On the list but not among the graduates (' + lost.length + '):</span> ' + lost.map(function (e) { return esc(e.name + (e.country ? ' (' + e.country + ')' : '')); }).join('; '));
            if (!notListed.length && !lost.length && !m.to_check) lines.push('<span class="text-success">The list and the system agree.</span>');
            $('#gpCheckResult').html(lines.join('<br>'));
        }).fail(function (x) { $('#gpCheckResult').html('<span class="text-danger">' + esc((x.responseJSON && x.responseJSON.message) || 'The check could not be made.') + '</span>'); })
          .always(function () { button.prop('disabled', false); });
    });
    $('#gpTickList').on('click', function () {
        $('.gp-pick').prop('checked', false);
        $('#gpTable tbody tr').each(function () {
            var l = listing && listing.graduates[$(this).data('id')];
            if (l && l.kind !== 'possible' && l.kind !== 'partial' && !l.country_differs) $(this).find('.gp-pick:enabled').prop('checked', true);
        }); ready(); $('#gpCompareModal').modal('hide');
    });
    $('#gpClearCheck').on('click', function () { listing = null; $('#gpCheckResult').empty(); $('#gpClearCheck, #gpTickList').addClass('d-none'); $('.gp-list-col').addClass('d-none'); draw(); });

    // ── promoting ──
    var ids = [];
    $('#gpPromote').on('click', function () {
        var s = spec(), rows = ticked(), adds = rows.filter('[data-state=additional]').length, n = rows.length;
        ids = rows.map(function () { return $(this).data('id'); }).get();
        $('#gpModalResult').empty(); $('#gpPass').val(''); $('#gpPassError').text(''); $('#gpPassWrap').show(); $('#gpOptions').show();
        $('#gpGo').prop('disabled', true).removeClass('d-none').text('Promote ' + n); $('#gpModalClose').text('Cancel');
        $('#gpModalText').html('<p>Promote <strong>' + (n - adds) + ' graduate' + (n - adds === 1 ? '' : 's') + '</strong> of ' + esc(s.name) + ' to <strong>Fellow by Examination</strong>'
            + (adds ? ' and add the specialty to <strong>' + adds + '</strong> who ' + (adds === 1 ? 'is already a Fellow' : 'are already Fellows') : '') + '?</p>'
            + '<ul class="small"><li>Each new Fellow gets the next Fellow ID.</li><li>Their training record is marked Completed.</li><li>Nothing is e-mailed.</li></ul>'
            + '<p class="small text-muted">Fellow IDs are also logins, so this cannot be undone from here. A Fellow can be edited or removed on their own page.</p>');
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
            $('#gpModalText').html('<div class="alert alert-success py-2 mb-2">' + esc(r.message) + '</div>'); $('#gpPassWrap, #gpOptions').hide(); button.addClass('d-none'); $('#gpModalClose').text('Close');
            $('#gpModalResult').html('<div style="max-height:220px; overflow:auto;">' + r.results.map(function (x) {
                return '<div class="' + (x.status === 'promoted' || x.status === 'added' ? '' : 'text-danger') + '"><strong>' + esc(x.number || x.id) + '</strong> ' + esc(x.message) + '</div>'; }).join('') + '</div>');
        }).fail(function (x) {
            var j = x.responseJSON || {};
            if (j.password) { $('#gpPass').val('').trigger('focus'); $('#gpPassError').text(j.message); goReady(); return; }
            $('#gpModalText').html('<div class="alert alert-danger py-2 mb-0">' + esc(j.message || 'That could not be done. Reload the page to see what was done.') + '</div>'); $('#gpPassWrap, #gpOptions').hide(); button.addClass('d-none'); $('#gpModalClose').text('Close');
        });
    });

    var first = sessionStorage.getItem('gpSpec');
    show(specialties.some(function (s) { return s.key === first; }) ? first : (specialties.filter(function (s) { return s.rows.length; })[0] || specialties[0]).key);
});
</script>
@endpush
