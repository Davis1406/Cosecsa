{{-- Examinations > Missing marks reminder: whose marks are not showing, and the e-mail to the examiners ticked. --}}
@extends('layout.app')

@php
    $canManage = Auth::user()->hasPermission('examiners.manage');
    $listed = collect($rows)->filter(fn ($r) => count($r['items']) > 0)->count();
    $nothing = count($rows) - $listed;
    $withRows = collect($rows)->pluck('exam')->unique();
@endphp

@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid d-flex flex-wrap align-items-center" style="gap:.6rem;">
            <h1 class="mb-0 mr-auto" style="font-size:1.35rem;">Missing marks reminder {{ $year }}</h1>
            <small class="text-muted">Checked {{ \Illuminate\Support\Carbon::parse($checked_at)->format('H:i') }} UTC</small>
            <a href="{{ url('admin/exams/missing_marks') }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-sync-alt mr-1"></i> Check again</a>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            @include('_message')
            <div id="mmMsg" role="status"></div>

            @if ($canManage)
            <div class="card">
                <div class="card-header py-2"><b>The e-mail</b> <small class="text-muted ml-2">Sent in your name; replies come to you.</small></div>
                <div class="card-body py-2">
                    <label class="small mb-1" for="mmSubject">Subject</label>
                    <input type="text" id="mmSubject" class="form-control form-control-sm mb-2" maxlength="255" value="{{ $subject }}">
                    <label class="small mb-1" for="mmBody">Message</label>
                    <textarea id="mmBody" class="form-control form-control-sm" rows="10" maxlength="10000">{{ $body }}</textarea>
                    <small class="text-muted"><code>[Name]</code> is the examiner, <code>@{{exam}}</code> their exam, and <code>@{{missing_marks}}</code> the stations and candidates not showing for them. Use Preview to see it as they will.</small>
                </div>
            </div>
            @endif

            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center" style="gap:.5rem;">
                    <div class="btn-group btn-group-sm" role="group" aria-label="Show">
                        <button type="button" class="btn btn-primary active mm-kind" data-kind="listed" aria-pressed="true">Stations missing marks ({{ $listed }})</button>
                        <button type="button" class="btn btn-outline-primary mm-kind" data-kind="nothing" aria-pressed="false">No marks at all ({{ $nothing }})</button>
                    </div>
                    <select id="mmExam" class="form-control form-control-sm" style="width:auto;" aria-label="Exam">
                        <option value="">All exams</option>
                        @foreach ($exams as $e)@if ($withRows->contains($e['key']))<option value="{{ $e['key'] }}">{{ $e['name'] }}</option>@endif @endforeach
                    </select>
                    <input type="search" id="mmSearch" class="form-control form-control-sm" style="max-width:240px;" placeholder="Search examiner or candidate">
                    <small class="text-muted" id="mmShown"></small>
                    @if ($canManage)<button type="button" class="btn btn-sm btn-success ml-auto" id="mmSend" disabled><i class="fas fa-paper-plane mr-1"></i> Send reminder</button>@endif
                </div>
                <div class="card-body p-0 table-responsive" style="max-height:70vh;">
                    <table class="table table-sm table-bordered table-hover mb-0 mm-table">
                        <thead>
                            <tr>
                                @if ($canManage)<th style="width:34px;"><input type="checkbox" id="mmAll" aria-label="Tick everyone shown"></th>@endif
                                <th>Examiner</th><th>Exam</th><th>Stations</th><th>Not showing</th><th title="Marks received from them in this exam">Received</th><th>Last reminded</th>@if ($canManage)<th></th>@endif
                            </tr>
                        </thead>
                        <tbody>
                        @forelse ($rows as $r)
                            @php $groups = collect($r['items'])->groupBy('label'); @endphp
                            <tr data-id="{{ $r['examiner_id'] }}" data-exam="{{ $r['exam'] }}" data-kind="{{ count($r['items']) ? 'listed' : 'nothing' }}" data-name="{{ $r['name'] }}"
                                data-text="{{ strtolower($r['name'] . ' ' . $r['code'] . ' ' . $r['email'] . ' ' . collect($r['items'])->pluck('number')->implode(' ')) }}">
                                @if ($canManage)<td class="text-center"><input type="checkbox" class="mm-pick" aria-label="Tick {{ $r['name'] }}" @disabled(! $r['email'])></td>@endif
                                <td><strong>{{ $r['name'] }}</strong> <small class="text-muted">{{ $r['code'] }}</small>
                                    <div class="small text-muted">{{ $r['email'] ?? 'No e-mail address' }}{{ $r['cc'] ? ', copy to ' . $r['cc'] : '' }}</div></td>
                                <td class="small">{{ $r['exam_name'] }}</td>
                                <td class="small">{{ $r['where'] ?: '–' }}</td>
                                <td class="small">
                                    @forelse ($groups as $label => $items)<div><b>{{ $label }}</b>: {{ $items->pluck('number')->implode(', ') }}</div>
                                    @empty <span class="text-muted">No marks received from them</span>@endforelse
                                </td>
                                <td class="text-center">{{ $r['received'] }}</td>
                                <td class="small text-nowrap mm-last">{{ $r['last_reminded_at'] ? \Illuminate\Support\Carbon::parse($r['last_reminded_at'])->format('d M, H:i') . ' UTC' : '–' }}</td>
                                @if ($canManage)<td class="text-nowrap"><button type="button" class="btn btn-sm btn-outline-secondary mm-preview" @disabled(! $r['email'])><i class="fas fa-eye"></i> Preview</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary mm-away" data-id="{{ $r['examiner_id'] }}" data-name="{{ $r['name'] }}" data-away="1" title="Not examining: leave off this list"><i class="fas fa-user-slash"></i> Not available</button></td>@endif
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-muted p-3">No marks are missing.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer small text-muted">
                    A station is listed when fewer than two marks are showing, {{ $grace }} minutes or more after the first one, so check again for the latest. Stations with a Second Entry are left out.
                    General Surgery goes by the stations examiners are assigned to; other exams by who usually marks with the examiner whose mark is there.
                </div>
            </div>

            @if (!empty($unavailable))
            <div class="card">
                <div class="card-header py-2"><b>Marked not available ({{ count($unavailable) }})</b> <small class="text-muted ml-2">Left off the list above and not written to.</small></div>
                <div class="card-body py-2 d-flex flex-wrap" style="gap:.5rem;">
                    @foreach ($unavailable as $e)
                        <span class="border rounded px-2 py-1 small d-inline-flex align-items-center" style="gap:.5rem;">{{ $e['name'] }} <span class="text-muted">{{ $e['code'] }}</span>
                            @if ($canManage)<button type="button" class="btn btn-xs btn-outline-secondary mm-away" data-id="{{ $e['examiner_id'] }}" data-name="{{ $e['name'] }}" data-away="0">Put back</button>@endif</span>
                    @endforeach
                </div>
            </div>
            @endif

            @if (count($unknown))
            <div class="card collapsed-card">
                <div class="card-header py-2">
                    <b>{{ count($unknown) }} station score{{ count($unknown) === 1 ? '' : 's' }} with one mark or none, where the missing examiner is not known</b>
                    <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse" aria-label="Show"><i class="fas fa-plus"></i></button></div>
                </div>
                <div class="card-body p-0 table-responsive" style="display:none;">
                    <table class="table table-sm table-bordered mb-0 small">
                        <thead><tr><th>Exam</th><th>Station</th><th>Candidate</th><th>Marked by</th></tr></thead>
                        <tbody>@foreach ($unknown as $u)<tr><td>{{ $u['exam_name'] }}</td><td>{{ $u['label'] }}</td><td>{{ $u['number'] }}</td><td>{{ $u['marked_by'] ?: 'Nobody' }}</td></tr>@endforeach</tbody>
                    </table>
                </div>
            </div>
            @endif
        </div>
    </section>
</div>

@if ($canManage)
<div class="modal fade" id="mmModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">E-mail preview</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body">
        <div class="small text-muted mb-2"><div><b>To:</b> <span id="mmTo"></span></div><div><b>Subject:</b> <span id="mmSubj"></span></div></div>
        <div class="border rounded p-3" id="mmHtml"></div>
        <small class="text-muted">The COSECSA header and your signature are added when it is sent.</small>
    </div>
    <div class="modal-footer"><button class="btn btn-light" data-dismiss="modal">Close</button></div>
</div></div></div>
@endif
@endsection

@push('styles')
<style>
    .mm-table th, .mm-table td { vertical-align: top; }
    .mm-table thead th { position: sticky; top: 0; z-index: 2; background: #f4f6f9; }
    body.dark-mode .mm-table thead th { background: #2d3748; }
</style>
@endpush

@push('scripts')
<script>
$(function () {
    var base = @json(url('admin/exams/missing_marks')), token = @json(csrf_token()), kind = 'listed', sending = false;
    var esc = function (t) { return $('<div>').text(t == null ? '' : t).html(); };
    function say(text, type) { $('#mmMsg').html('<div class="alert alert-' + type + ' alert-dismissible py-2">' + text + '<button type="button" class="close" data-dismiss="alert">&times;</button></div>'); window.scrollTo({ top: 0, behavior: 'smooth' }); }
    function rows() { return $('.mm-table tbody tr[data-id]'); }
    function picked() { return $('.mm-pick:checked').closest('tr'); }
    function count() {
        var n = picked().length;
        $('#mmSend').prop('disabled', sending || !n).html('<i class="fas fa-paper-plane mr-1"></i> Send reminder' + (n ? ' to ' + n : ''));
    }
    // only the examiners in view can be ticked, so nobody hidden by a filter is written to
    function filter() {
        var q = $('#mmSearch').val().trim().toLowerCase(), exam = $('#mmExam').val(), shown = 0;
        rows().each(function () {
            var r = $(this), ok = r.data('kind') === kind && (!exam || r.data('exam') === exam) && (!q || String(r.data('text')).indexOf(q) !== -1);
            r.toggle(ok); if (ok) shown++;
        });
        $('.mm-pick, #mmAll').prop('checked', false);
        $('#mmShown').text(shown + ' shown');
        count();
    }
    $('.mm-kind').on('click', function () {
        kind = $(this).data('kind');
        $('.mm-kind').removeClass('btn-primary active').addClass('btn-outline-primary').attr('aria-pressed', 'false');
        $(this).removeClass('btn-outline-primary').addClass('btn-primary active').attr('aria-pressed', 'true');
        filter();
    });
    $('#mmExam').on('change', filter); $('#mmSearch').on('input', filter); filter();

    // the message as typed is kept while the page is checked again
    ['mmSubject', 'mmBody'].forEach(function (id) {
        var kept = sessionStorage.getItem(id);
        if (kept) $('#' + id).val(kept);
        $('#' + id).on('input', function () { sessionStorage.setItem(id, this.value); });
    });

    $('#mmAll').on('change', function () { var on = this.checked; rows().filter(':visible').find('.mm-pick:not(:disabled)').prop('checked', on); count(); });
    $('.mm-table').on('change', '.mm-pick', count);

    function post(action, row) {
        return $.ajax({ method: 'POST', url: base + '/' + action, dataType: 'json', headers: { 'X-CSRF-TOKEN': token },
            data: { examiner_id: row.data('id'), exam: row.data('exam'), subject: $('#mmSubject').val(), body: $('#mmBody').val() } });
    }
    function why(x) { return (x.responseJSON && x.responseJSON.message) || 'Something went wrong.'; }

    $('.mm-away').on('click', function () {
        var btn = $(this), away = String(btn.data('away')) === '1', name = btn.data('name');
        CosecsaAlert.confirm(away ? name + ' is not available? They are left off this list and no reminder can be sent to them, until you put them back. Their account and saved marks are not changed.' : 'Put ' + name + ' back on the reminder list?',
            { variant: 'question', confirmText: away ? 'Not available' : 'Put back' }).then(function (ok) {
            if (!ok) return;
            btn.prop('disabled', true);
            $.ajax({ method: 'POST', url: base + '/unavailable', dataType: 'json', headers: { 'X-CSRF-TOKEN': token }, data: { examiner_id: btn.data('id'), unavailable: away ? 1 : 0 } })
                .done(function () { location.reload(); })
                .fail(function (x) { btn.prop('disabled', false); say(esc(why(x)), 'warning'); });
        });
    });

    $('.mm-preview').on('click', function () {
        var btn = $(this).prop('disabled', true);
        post('preview', btn.closest('tr')).done(function (r) {
            $('#mmTo').text(r.name + ' <' + r.to + '>' + (r.cc ? ', copy to ' + r.cc : '')); $('#mmSubj').text(r.subject); $('#mmHtml').html(r.html); $('#mmModal').modal('show');
        }).fail(function (x) { say(esc(why(x)), 'warning'); }).always(function () { btn.prop('disabled', false); });
    });

    $('#mmSend').on('click', function () {
        var list = picked().map(function () { return $(this); }).get();
        if (!list.length) return;
        var names = list.slice(0, 6).map(function (r) { return r.data('name'); }).join(', ') + (list.length > 6 ? ' and ' + (list.length - 6) + ' more' : '');
        CosecsaAlert.confirm('Send the reminder to ' + list.length + ' examiner' + (list.length === 1 ? '' : 's') + ': ' + names + '?', { variant: 'question', confirmText: 'Send' }).then(function (ok) {
            if (!ok) return;
            var sent = 0, failed = [];
            var boxes = $('.mm-pick:not(:disabled), #mmAll');
            sending = true; count(); boxes.prop('disabled', true);
            // one at a time, so each is reported and a slow one cannot take the others with it
            (function next(i) {
                if (i >= list.length) {
                    sending = false; boxes.prop('disabled', false).prop('checked', false); count();
                    say(sent + ' reminder' + (sent === 1 ? '' : 's') + ' sent.' + (failed.length ? '<ul class="mb-0 mt-1">' + failed.map(function (f) { return '<li>' + esc(f) + '</li>'; }).join('') + '</ul>' : ''), failed.length ? 'warning' : 'success');
                    return;
                }
                var row = list[i], cell = row.find('.mm-last');
                cell.text('Sending…');
                post('send', row).done(function () { sent++; cell.html('<span class="badge badge-success">Sent just now</span>'); })
                    .fail(function (x) { failed.push(why(x)); cell.html('<span class="badge badge-warning" title="' + esc(why(x)) + '">Not sent</span>'); })
                    .always(function () { next(i + 1); });
            })(0);
        });
    });
});
</script>
@endpush
