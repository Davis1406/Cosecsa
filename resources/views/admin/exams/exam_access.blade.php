{{-- Examinations > Examiners > Exam Access: who can sign in as an examiner; revoke it, or give it back. --}}
@extends('layout.app')

@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="d-flex flex-wrap justify-content-between align-items-start" style="gap:.5rem;">
                <div>
                    <h1 style="font-size:1.4rem;">Exam Access</h1>
                    <p class="text-muted mb-0" style="font-size:.9rem;max-width:760px;">
                        Revoking switches off a person's examiner sign-in on the website and the app. Their record, groups and marks stay,
                        and so does any Fellow or staff access. Restore it at any time.
                    </p>
                </div>
                <a href="{{ url('admin/exams/examiners') }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left mr-1"></i> Examiners</a>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div id="xaAlert" role="status">@include('_message')</div>

            <div class="row" id="xaCards"></div>

            <div class="card">
                <div class="card-body py-2 d-flex flex-wrap align-items-center" style="gap:.6rem;">
                    <label class="mb-0 small font-weight-bold" for="xaWho">Show</label>
                    <select id="xaWho" class="form-control form-control-sm" style="width:auto;">
                        <option value="outside">Not a {{ $year }} examiner (includes observers)</option>
                        <option value="observer">Observers</option>
                        <option value="current">{{ $year }} examiners</option>
                        <option value="all">Everyone</option>
                    </select>
                    <select id="xaAccess" class="form-control form-control-sm" style="width:auto;" aria-label="Access">
                        <option value="yes">Can sign in</option>
                        <option value="revoked">Revoked</option>
                        <option value="">Any access</option>
                    </select>
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="xaSent">
                        <label class="custom-control-label small" for="xaSent">Sent a login by e-mail</label>
                    </div>
                    <input type="search" id="xaFind" class="form-control form-control-sm" style="max-width:240px;" placeholder="Name, ID or e-mail">
                    <div class="ml-auto d-flex" style="gap:.4rem;">
                        <button type="button" class="btn btn-sm btn-danger" id="xaRevoke" disabled><i class="fas fa-user-lock mr-1"></i> Revoke access <span class="badge badge-light ml-1">0</span></button>
                        <button type="button" class="btn btn-sm btn-success" id="xaRestore" disabled><i class="fas fa-user-check mr-1"></i> Restore access <span class="badge badge-light ml-1">0</span></button>
                    </div>
                </div>
                <div class="card-body p-0 border-top">
                    <div class="px-3 py-1 small text-muted" id="xaCount"></div>
                    <div class="table-responsive" style="max-height:60vh;">
                        <table class="table table-sm table-hover mb-0" id="xaTable">
                            <thead>
                                <tr>
                                    <th style="width:36px;"><input type="checkbox" id="xaAll" aria-label="Select everyone shown"></th>
                                    <th>Examiner</th><th>Specialty</th><th>{{ $year }}</th><th>Groups</th><th>Login sent</th><th class="text-right">Marks {{ $year }}</th><th>Access</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
            <p class="text-muted small">
                A {{ $year }} examiner is someone on an exam's examiner list (Exams Settings) in a role other than observer, or placed in one of its groups
                without being listed as an observer. The Demo Examiner accounts are not counted.
            </p>
        </div>
    </section>
</div>

<div class="modal fade" id="xaModal" tabindex="-1" role="dialog" aria-labelledby="xaModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="xaModalTitle"></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div id="xaWarnings"></div>
                <ol class="small mb-0" id="xaNames"></ol>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn" id="xaConfirm"></button>
            </div>
        </div>
    </div>
</div>

<style>
    #xaTable thead th { position: sticky; top: 0; background: #fff; z-index: 1; font-size: .75rem; text-transform: uppercase; }
    body.dark-mode #xaTable thead th { background: #343a40; }
    #xaTable td { vertical-align: middle; font-size: .87rem; }
    #xaCards .small-card { border: 1px solid rgba(0,0,0,.1); border-radius: 8px; padding: .5rem .8rem; margin-bottom: .75rem; }
    body.dark-mode #xaCards .small-card { border-color: #4b5563; }
    #xaCards b { display: block; font-size: 1.35rem; }
</style>
@endsection

@push('scripts')
<script>
$(function () {
    var people = @json($people), year = @json($year), running = @json($exam_running);
    var base = @json(url('admin/exams/access')), csrf = $('meta[name="csrf-token"]').attr('content') || @json(csrf_token());
    var picked = {}, shown = [], action = null, chosen = [];
    function esc(v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
    function matches(p) {
        var who = $('#xaWho').val(), access = $('#xaAccess').val(), q = $.trim($('#xaFind').val()).toLowerCase();
        if (who === 'outside' && p.current) return false;
        if (who === 'observer' && !p.observer) return false;
        if (who === 'current' && !p.current) return false;
        if (access && p.access !== access) return false;
        if ($('#xaSent').is(':checked') && !p.sent_at) return false;
        return !q || [p.name, p.code, p.email].join(' ').toLowerCase().indexOf(q) !== -1;
    }
    function cards() {
        function n(f) { return people.filter(f).length; }
        $('#xaCards').html([
            [n(function (p) { return p.access === 'yes'; }), 'Can sign in'],
            [n(function (p) { return p.current; }), year + ' examiners'],
            [n(function (p) { return p.access === 'yes' && !p.current; }), 'Can sign in, not a ' + year + ' examiner'],
            [n(function (p) { return p.access === 'revoked'; }), 'Revoked']
        ].map(function (c) { return '<div class="col-6 col-md-3"><div class="small-card"><b>' + c[0] + '</b><span class="text-muted small">' + esc(c[1]) + '</span></div></div>'; }).join(''));
    }
    // the people the buttons act on: ticked AND on screen, so nobody hidden by a filter is changed by mistake
    function selected(to) { return shown.filter(function (p) { return picked[p.id] && (to === 'restore' ? p.access === 'revoked' : p.access !== 'revoked'); }); }
    function buttons() {
        var r = selected('revoke').length, s = selected('restore').length;
        $('#xaRevoke').prop('disabled', !r).find('.badge').text(r);
        $('#xaRestore').prop('disabled', !s).find('.badge').text(s);
        $('#xaAll').prop('checked', shown.length > 0 && shown.every(function (p) { return picked[p.id]; }));
    }
    function render() {
        shown = people.filter(matches);
        $('#xaTable tbody').html(shown.map(function (p) {
            var is = p.current ? '<span class="badge badge-success">Examiner</span>' : p.observer ? '<span class="badge badge-warning">Observer</span>' : '<span class="badge badge-secondary">Not listed</span>';
            if (p.test) is += ' <span class="badge badge-info">Test account</span>';
            var access = p.access === 'revoked' ? '<span class="badge badge-danger">Revoked</span>' : p.access === 'yes' ? '<span class="badge badge-success">Can sign in</span>' : '<span class="badge badge-light border">No web access</span>';
            return '<tr><td><input type="checkbox" class="xa-pick" value="' + p.id + '"' + (picked[p.id] ? ' checked' : '') + ' aria-label="Select ' + esc(p.name) + '"></td>' +
                '<td><strong>' + esc(p.name) + '</strong>' + (p.staff ? ' <span class="badge badge-dark">Staff</span>' : '') + '<div class="text-muted small">' + esc([p.code, p.email].filter(Boolean).join(' · ')) + (p.status && p.status !== 'Active' ? ' · ' + esc(p.status) : '') + '</div></td>' +
                '<td>' + esc(p.specialty || '—') + '</td><td>' + is + '</td><td>' + esc(p.groups || '—') + '</td><td>' + (p.sent_at ? esc(String(p.sent_at).slice(0, 10)) : '—') + '</td>' +
                '<td class="text-right">' + (p.marks || '—') + '</td><td>' + access + '</td></tr>';
        }).join('') || '<tr><td colspan="8" class="text-muted p-3">Nobody matches.</td></tr>');
        $('#xaCount').text('Showing ' + shown.length + ' of ' + people.length);
        buttons();
    }
    function ask(to) {
        chosen = selected(to); action = to;
        if (!chosen.length) return;
        var n = chosen.length, many = n === 1 ? 'person' : 'people';
        $('#xaModalTitle').text((to === 'revoke' ? 'Revoke access for ' : 'Restore access for ') + n + ' ' + many + '?');
        var warn = [];
        function some(f) { return chosen.filter(f); }
        function names(list) { return list.slice(0, 8).map(function (p) { return p.name; }).join(', ') + (list.length > 8 ? ' and ' + (list.length - 8) + ' more' : ''); }
        if (to === 'revoke') {
            var cur = some(function (p) { return p.current; }), marked = some(function (p) { return p.marks; }), placed = some(function (p) { return p.groups && !p.current; }),
                test = some(function (p) { return p.test; }), staff = some(function (p) { return p.staff; });
            if (cur.length) warn.push(['danger', cur.length + ' of them ' + (cur.length === 1 ? 'is a ' : 'are ') + year + ' examiner' + (cur.length === 1 ? '' : 's') + ': ' + names(cur)]);
            if (marked.length) warn.push(['warning', 'Have saved marks this year (the marks stay): ' + names(marked)]);
            if (placed.length) warn.push(['warning', placed.length + (placed.length === 1 ? ' is' : ' are') + ' placed in a ' + year + ' group.']);
            if (test.length) warn.push(['info', 'Includes test accounts: ' + names(test)]);
            if (staff.length) warn.push(['info', 'Staff accounts keep their staff access: ' + names(staff)]);
            if (running) warn.push(['warning', 'Exams are started: anyone revoked cannot save marks, including marks waiting on an offline device, until restored.']);
        }
        $('#xaWarnings').html(warn.map(function (w) { return '<div class="alert alert-' + w[0] + ' py-2 small">' + esc(w[1]) + '</div>'; }).join(''));
        $('#xaNames').html(chosen.map(function (p) { return '<li>' + esc(p.name) + ' <span class="text-muted">' + esc(p.code || '') + '</span></li>'; }).join(''));
        $('#xaConfirm').attr('class', 'btn ' + (to === 'revoke' ? 'btn-danger' : 'btn-success')).text((to === 'revoke' ? 'Revoke ' : 'Restore ') + n + ' ' + many).prop('disabled', false);
        $('#xaModal').modal('show');
    }
    $('#xaConfirm').on('click', function () {
        var button = $(this).prop('disabled', true);
        $.ajax({ url: base + '/' + action, method: 'POST', contentType: 'application/json', dataType: 'json', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                 data: JSON.stringify({ examiner_ids: chosen.map(function (p) { return p.id; }) }) })
            .done(function (r) { sessionStorage.setItem('xaMessage', r.message || 'Done.'); location.reload(); })
            .fail(function (x) { $('#xaWarnings').prepend('<div class="alert alert-danger py-2 small">' + esc((x.responseJSON && x.responseJSON.message) || 'Something went wrong. Reload the page and check before trying again.') + '</div>'); button.prop('disabled', false); });
    });
    $('#xaWho, #xaAccess, #xaSent').on('change', function () { picked = {}; render(); });
    $('#xaFind').on('input', render);
    $('#xaTable').on('change', '.xa-pick', function () { picked[this.value] = this.checked; buttons(); });
    $('#xaAll').on('change', function () { var on = this.checked; shown.forEach(function (p) { picked[p.id] = on; }); render(); });
    $('#xaRevoke').on('click', function () { ask('revoke'); });
    $('#xaRestore').on('click', function () { ask('restore'); });
    var said = sessionStorage.getItem('xaMessage');
    if (said) { sessionStorage.removeItem('xaMessage'); $('#xaAlert').html('<div class="alert alert-success">' + esc(said) + '</div>'); }
    cards(); render();
});
</script>
@endpush
