{{-- Examinations > FCS Reports > E-mail results: the Pass and Fail e-mails, each candidate's preview, a test, and sending. --}}
@extends('layout.app')

@php
    $report = url("admin/exams/fcs_report/{$exam}") . '?year_id=' . $year_id;
    $when = fn ($at) => \Carbon\Carbon::parse($at)->format('d M, H:i') . ' UTC';
    $people = collect($recipients);
    $held = $people->whereIn('state', ['changed', 'not_finalized'])->count();
@endphp

@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid d-flex flex-wrap align-items-center" style="gap:.6rem;">
            <h1 class="mb-0 mr-auto" style="font-size:1.35rem;">{{ $name }} &mdash; Result e-mails {{ $year }}</h1>
            <select id="reExam" class="form-control form-control-sm" style="width:auto;" aria-label="Exam">
                @foreach ($exams as $e)<option value="{{ $e['key'] }}" @selected($e['key'] === $exam)>{{ $e['name'] }}</option>@endforeach
            </select>
            <a href="{{ $report }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left mr-1"></i> Back to Report</a>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            @include('_message')
            <div id="reMsg" role="status"></div>

            @if (! $final)
                <div class="alert alert-info py-2"><i class="fas fa-info-circle mr-1"></i> These results are <strong>not finalized</strong>. You can edit, preview and send tests now; to e-mail candidates, press <strong>Finalize results</strong> on the <a href="{{ $report }}" class="alert-link">report</a> first.</div>
            @elseif ($held)
                <div class="alert alert-warning py-2"><i class="fas fa-exclamation-triangle mr-1"></i> {{ $held }} candidate{{ $held === 1 ? ' has a result or percentage that differs' : 's have results or percentages that differ' }} from what was finalized, and cannot be e-mailed until you <a href="{{ $report }}" class="alert-link">finalize again</a>.</div>
            @endif

            <div class="row">
                <div class="col-xl-6">
                    <div class="card">
                        <div class="card-header p-2">
                            <ul class="nav nav-pills" role="tablist">
                                <li class="nav-item"><button type="button" class="nav-link btn btn-link active re-kind" data-kind="pass">Passed e-mail</button></li>
                                <li class="nav-item"><button type="button" class="nav-link btn btn-link re-kind" data-kind="fail">Failed e-mail</button></li>
                            </ul>
                        </div>
                        <div class="card-body">
                            <div class="form-group mb-2">
                                <label class="small mb-1" for="reSubject">Subject</label>
                                <input type="text" id="reSubject" class="form-control form-control-sm" maxlength="200">
                            </div>
                            <div class="form-group mb-2">
                                <label class="small mb-1" for="reBody">Message</label>
                                <textarea id="reBody" class="form-control form-control-sm" rows="15" style="font-family:Menlo,Consolas,monospace;" maxlength="10000"></textarea>
                                <div class="small text-muted mt-1">A blank line starts a new paragraph. Lines like <code>| left | right |</code> make the details table, lines starting with <code>*</code> a list, and <code>**words**</code> are bold. The signature is added below the message.</div>
                                <div class="mt-1">
                                    @foreach ($placeholders as $code => $meaning)<button type="button" class="btn btn-xs btn-light border mr-1 mb-1 re-field" data-code="{{ $code }}" title="{{ $meaning }}"><code>{{ $code }}</code></button>@endforeach
                                </div>
                            </div>
                            <div class="form-group mb-2">
                                <label class="small mb-1" for="reVenue">Gown collection venue <span class="text-muted">(fills <code>@{{venue_name}}</code>, for {{ $year }})</span></label>
                                <input type="text" id="reVenue" class="form-control form-control-sm" maxlength="200" placeholder="Write the venue name">
                            </div>
                            <div class="d-flex flex-wrap align-items-center" style="gap:.5rem;">
                                <button type="button" class="btn btn-sm btn-primary" id="reSave"><i class="fas fa-save mr-1"></i> Save</button>
                                <button type="button" class="btn btn-sm btn-link" id="reUndo">Undo changes</button>
                                <small class="text-warning font-weight-bold d-none" id="reDirty">Not saved yet</small>
                                <small class="text-muted ml-auto">One pair of e-mails for every FCS exam.</small>
                            </div>
                            <hr>
                            <label class="small mb-1" for="reTo">Send a test of this e-mail, as previewed, to</label>
                            <div class="input-group input-group-sm">
                                <input type="email" id="reTo" class="form-control" placeholder="name@example.org" value="{{ Auth::user()->email }}">
                                <div class="input-group-append"><button type="button" class="btn btn-outline-primary" id="reTest"><i class="fas fa-vial mr-1"></i> Send test</button></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-6">
                    <div class="card">
                        <div class="card-header d-flex flex-wrap align-items-center" style="gap:.4rem;">
                            <strong class="mr-auto">Preview</strong>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="rePrev" title="Previous candidate" aria-label="Previous candidate"><i class="fas fa-chevron-left"></i></button>
                            <select id="reWho" class="form-control form-control-sm" style="max-width:320px;" aria-label="Preview as"></select>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="reNext" title="Next candidate" aria-label="Next candidate"><i class="fas fa-chevron-right"></i></button>
                        </div>
                        <div class="card-body p-2">
                            <div class="small mb-1"><span class="text-muted">To:</span> <span id="reShowTo">–</span></div>
                            <div class="small mb-2"><span class="text-muted">Subject:</span> <strong id="reShowSubject">–</strong></div>
                            <div class="alert alert-warning py-1 small d-none" id="reShowNote"></div>
                            <iframe id="reFrame" title="E-mail preview" sandbox="" style="width:100%; height:620px; border:1px solid #dee2e6; border-radius:4px; background:#fff;"></iframe>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center" style="gap:.5rem;">
                    <strong>Candidates</strong>
                    <input type="search" id="reSearch" class="form-control form-control-sm" style="max-width:260px;" placeholder="Search number, name or e-mail" autocomplete="off">
                    <select id="reResult" class="form-control form-control-sm" style="width:auto;" aria-label="Result"><option value="">All results</option><option value="Pass">Passed</option><option value="Fail">Failed</option></select>
                    <select id="reStatus" class="form-control form-control-sm" style="width:auto;" aria-label="E-mail status"><option value="">Any e-mail status</option><option value="todo">Still to be sent</option><option value="sent">Sent</option><option value="failed">Failed to send</option><option value="held">Cannot be sent</option></select>
                    <small class="text-muted" id="reShown"></small>
                    <small class="text-muted ml-auto">{{ $people->filter(fn ($p) => $p['sent'])->count() }} sent so far</small>
                </div>
                <div class="card-body p-0 table-responsive" style="max-height:60vh;">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="thead-light"><tr><th style="width:36px;"><input type="checkbox" id="reAll" aria-label="Tick everyone shown who can be sent"></th><th>Candidate</th><th>E-mail address</th><th>Result</th><th>E-mail</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($people as $p)
                            @php
                                $told = $p['sent'] && $p['sent']['result'] === $p['finalized'];
                                $status = ! $p['can_send'] ? 'held' : ($told ? 'sent' : ($p['failed'] ? 'failed' : 'todo'));
                                $result = $p['finalized'] ?? $p['result'];
                            @endphp
                            <tr data-id="{{ $p['id'] }}" data-result="{{ $result }}" data-status="{{ $status }}" data-text="{{ $p['number'] }} {{ $p['name'] }} {{ $p['email'] }} {{ $p['other_email'] }}">
                                <td><input type="checkbox" class="re-pick" @disabled(! $p['can_send']) aria-label="Tick {{ $p['number'] }}"></td>
                                <td><strong>{{ $p['number'] }}</strong> {{ $p['name'] }}</td>
                                <td class="small">@if ($p['email']){{ $p['email'] }}@else<span class="text-danger">no e-mail address</span>@endif
                                    @if ($p['other_email'])<div class="text-muted">sign-in: {{ $p['other_email'] }}</div>@endif</td>
                                <td>@if ($result)<span class="badge badge-{{ $result === 'Pass' ? 'success' : ($result === 'Fail' ? 'danger' : 'secondary') }}">{{ $result }}</span>@else – @endif
                                    @if ($p['state'] === 'changed')<div class="small text-warning">now {{ $p['result'] ?: 'no result' }}{{ isset($p['percent_now']) ? ' ' . round($p['percent_now'], 2) . '%' : '' }}: finalize again</div>
                                    @elseif ($p['state'] === 'not_finalized')<div class="small text-muted">not finalized</div>@endif</td>
                                <td class="small">
                                    @if ($p['sent'])<span class="{{ $told ? 'text-success' : 'text-warning' }}"><i class="fas fa-check mr-1"></i>Sent{{ $told ? '' : ' as ' . $p['sent']['result'] }}</span> {{ $when($p['sent']['at']) }}@endif
                                    @if ($p['failed'])<div class="text-danger" title="{{ $p['failed']['error'] }}"><i class="fas fa-times mr-1"></i>Failed {{ $when($p['failed']['at']) }}</div>@endif
                                    @if (! $p['sent'] && ! $p['failed'])<span class="text-muted">–</span>@endif
                                </td>
                                <td class="text-right"><button type="button" class="btn btn-xs btn-outline-primary re-see"><i class="fas fa-eye mr-1"></i>Preview</button></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted p-3">No candidates for this exam and year.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer d-flex flex-wrap align-items-center" style="gap:.8rem;">
                    <div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="reCopy"><label class="custom-control-label small" for="reCopy">Also copy the sign-in address</label></div>
                    <div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="reAgain"><label class="custom-control-label small" for="reAgain">Send again to those already told this result</label></div>
                    <small class="text-muted ml-auto" id="reHint"></small>
                    <button type="button" class="btn btn-primary" id="reSend" disabled><i class="fas fa-paper-plane mr-1"></i> <span>Send to the ticked</span></button>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    var base = @json(url("admin/exams/fcs_report")), exam = @json($exam), year = {{ (int) $year_id }}, token = @json(csrf_token()), batch = Math.min(5, {{ (int) $batch }});
    var people = @json($people->values()), templates = @json($templates), venue = @json($venue);
    var esc = function (t) { return $('<div>').text(t == null ? '' : t).html(); };
    var kind = 'pass', sending = false;
    var saved = { pass: pick(templates.pass), fail: pick(templates.fail), venue: venue };
    var draft = { pass: pick(templates.pass), fail: pick(templates.fail), venue: venue };
    function pick(t) { return { subject: t.subject, body: t.body }; }
    function changed(k) { return draft[k].subject !== saved[k].subject || draft[k].body !== saved[k].body; }
    function dirty() { return changed('pass') || changed('fail') || draft.venue !== saved.venue; }

    function say(text, level) { $('#reMsg').html('<div class="alert alert-' + level + ' alert-dismissible py-2">' + esc(text) + '<button type="button" class="close" data-dismiss="alert">&times;</button></div>'); window.scrollTo({ top: 0, behavior: 'smooth' }); }
    function post(action, data) { return $.ajax({ method: 'POST', url: base + '/' + exam + '/emails/' + action, dataType: 'json', headers: { 'X-CSRF-TOKEN': token }, data: $.extend({ year_id: year }, data) }); }
    function why(x) { return (x.responseJSON && x.responseJSON.message) || 'That did not work. Please try again.'; }
    function current() { return { kind: kind, subject: draft[kind].subject, body: draft[kind].body, venue: draft.venue, candidate_id: $('#reWho').val() || '' }; }

    // ── the editor ──
    function fill() { $('#reSubject').val(draft[kind].subject); $('#reBody').val(draft[kind].body); $('#reVenue').val(draft.venue); state(); }
    function state() { $('#reDirty').toggleClass('d-none', !dirty()); $('#reUndo').toggle(dirty()); ready(); }
    $('#reSubject, #reBody, #reVenue').on('input', function () {
        draft[kind].subject = $('#reSubject').val(); draft[kind].body = $('#reBody').val(); draft.venue = $('#reVenue').val(); state(); later();
    });
    $('.re-field').on('click', function () {
        var box = $('#reBody')[0], code = $(this).data('code'), from = box.selectionStart, to = box.selectionEnd;
        box.value = box.value.slice(0, from) + code + box.value.slice(to);
        box.focus(); box.setSelectionRange(from + code.length, from + code.length); $(box).trigger('input');
    });
    function showKind(k) { kind = k; $('.re-kind').removeClass('active').filter('[data-kind=' + k + ']').addClass('active'); fill(); }
    $('.re-kind').on('click', function () { showKind($(this).data('kind')); fillWho(); preview(); });
    $('#reUndo').on('click', function () { draft = { pass: $.extend({}, saved.pass), fail: $.extend({}, saved.fail), venue: saved.venue }; fill(); preview(); });
    $('#reSave').on('click', function () {
        var button = $(this).prop('disabled', true), list = ['pass', 'fail'].filter(changed);
        if (!list.length) list = [kind];
        var step = function (i) {
            var k = list[i], what = { kind: k, subject: draft[k].subject, body: draft[k].body, venue: draft.venue };
            post('template', what).done(function (r) {
                saved[k] = { subject: what.subject, body: what.body }; saved.venue = what.venue; state();
                if (i + 1 < list.length) return step(i + 1);
                button.prop('disabled', false); say(list.length > 1 ? 'Both e-mails and the venue are saved.' : r.message, 'success');
            }).fail(function (x) { button.prop('disabled', false); say('The ' + (k === 'pass' ? 'Passed' : 'Failed') + ' e-mail was not saved: ' + why(x), 'danger'); });
        };
        step(0);
    });
    $(window).on('beforeunload', function () { if (dirty() || sending) return 'Leave this page?'; });

    // ── the preview ──
    // the candidates whose result is the one this e-mail tells, after the sample
    function fillWho(chosen) {
        var result = kind === 'pass' ? 'Pass' : 'Fail';
        var list = people.filter(function (p) { return (p.finalized || p.result) === result; });
        $('#reWho').html('<option value="">A sample candidate</option>' + list.map(function (p) { return '<option value="' + p.id + '">' + esc(p.number + ' · ' + p.name) + '</option>'; }).join(''));
        $('#reWho').val(chosen || (list.length ? list[0].id : ''));
    }
    var timer = null, asked = 0;
    function later() { clearTimeout(timer); timer = setTimeout(preview, 500); }
    function preview() {
        var turn = ++asked;
        post('preview', current()).done(function (r) {
            if (turn !== asked) return;
            $('#reShowTo').text($('#reWho').val() ? (r.to || 'no e-mail address') : 'a sample, nobody');
            $('#reShowSubject').text(r.subject);
            $('#reShowNote').toggleClass('d-none', !r.venue_missing).text('Write the venue name: it shows as [venue name], and this e-mail cannot be sent without it.');
            $('#reFrame').attr('srcdoc', r.html);
        }).fail(function (x) { if (turn === asked) $('#reShowNote').removeClass('d-none').text(why(x)); });
    }
    $('#reWho').on('change', preview);
    function stepWho(by) { var box = $('#reWho')[0], n = box.options.length; box.selectedIndex = (box.selectedIndex + by + n) % n; preview(); }
    $('#rePrev').on('click', function () { stepWho(-1); }); $('#reNext').on('click', function () { stepWho(1); });
    $('.re-see').on('click', function () {
        var id = $(this).closest('tr').data('id'), p = people.filter(function (x) { return x.id === id; })[0], result = p.finalized || p.result;
        showKind(result === 'Fail' ? 'fail' : 'pass'); fillWho(id);
        if (!$('#reWho').val()) $('#reWho').append('<option value="' + p.id + '">' + esc(p.number + ' · ' + p.name) + '</option>').val(p.id);
        preview(); $('#reFrame')[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
    });

    $('#reTest').on('click', function () {
        var button = $(this).prop('disabled', true);
        post('test', $.extend({ to: $('#reTo').val() }, current())).done(function (r) { say(r.message, 'success'); }).fail(function (x) { say(why(x), 'danger'); })
            .always(function () { button.prop('disabled', false); });
    });

    // ── the list and sending ──
    function plain(t) { return String(t || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/\s+/g, ' ').trim(); }
    function filter() {
        var q = plain($('#reSearch').val()), result = $('#reResult').val(), status = $('#reStatus').val(), shown = 0, rows = $('tr[data-id]');
        rows.each(function () {
            var row = $(this), ok = (!q || plain(row.attr('data-text')).indexOf(q) !== -1) && (!result || row.attr('data-result') === result) && (!status || row.attr('data-status') === status);
            row.toggle(ok); if (ok) shown++;
        });
        $('#reShown').text(shown === rows.length ? rows.length + ' candidates' : shown + ' of ' + rows.length);
    }
    function ticked() { return $('.re-pick:checked').closest('tr').map(function () { return $(this).data('id'); }).get(); }
    function ready() {
        var n = ticked().length;
        $('#reSend').prop('disabled', sending || !n || dirty()).find('span').text(n ? 'Send to ' + n + ' ticked' : 'Send to the ticked');
        $('#reHint').text(n && dirty() ? 'Save your changes first: the saved e-mails are the ones sent.' : (n ? '' : 'Tick the candidates to e-mail. Each gets the e-mail for their own result.'));
    }
    // changing what is shown unticks everyone, so nobody hidden by a search is e-mailed
    $('#reSearch, #reResult, #reStatus').on('input change', function () { $('.re-pick, #reAll').prop('checked', false); filter(); ready(); });
    $('#reAll').on('change', function () { $('tr[data-id]:visible .re-pick:enabled').prop('checked', this.checked); ready(); });
    $('.re-pick').on('change', ready);

    $('#reSend').on('click', function () {
        var ids = ticked(), again = $('#reAgain').prop('checked'), copy = $('#reCopy').prop('checked');
        var chosen = people.filter(function (p) { return ids.indexOf(p.id) !== -1; });
        var skip = again ? [] : chosen.filter(function (p) { return p.sent && p.sent.result === p.finalized; });
        var go = chosen.filter(function (p) { return skip.indexOf(p) === -1; });
        if (!go.length) return say('Everyone ticked has already been told this result. Tick "Send again" to write to them once more.', 'warning');
        var passed = go.filter(function (p) { return p.finalized === 'Pass'; }).length;
        CosecsaAlert.confirm('Send the result to ' + go.length + ' candidate' + (go.length === 1 ? '' : 's') + ' now? ' + passed + ' get the Passed e-mail and ' + (go.length - passed) + ' the Failed e-mail.'
            + (copy ? ' The sign-in address is copied.' : '') + (skip.length ? ' ' + skip.length + ' already told are left out.' : '') + ' This cannot be undone.',
            { variant: 'question', confirmText: 'Send ' + go.length }).then(function (ok) { if (ok) run(go.map(function (p) { return p.id; }), again, copy); });
    });
    function run(ids, again, copy) {
        var counts = {}, done = 0, total = ids.length;
        sending = true; ready(); $('.re-pick, #reAll, #reCopy, #reAgain').prop('disabled', true);
        var progress = function () { $('#reMsg').html('<div class="alert alert-info py-2"><i class="fas fa-spinner fa-spin mr-1"></i> Sending… ' + done + ' of ' + total + '. Keep this page open.</div>'); };
        var finish = function (problem) {
            sending = false;
            var words = { sent: 'sent', already: 'already told', failed: 'failed', held: 'could not be sent', busy: 'already being sent', stopped: 'left for later' };
            var text = Object.keys(words).filter(function (k) { return counts[k]; }).map(function (k) { return counts[k] + ' ' + words[k]; }).join(', ');
            if (problem) text = problem + (text ? ' So far: ' + text + '.' : '');
            else text = 'Finished: ' + text + '.';
            try { sessionStorage.setItem('reMsg', JSON.stringify({ text: text, level: problem || counts.failed || counts.stopped ? 'warning' : 'success' })); } catch (e) {}
            draft = { pass: $.extend({}, saved.pass), fail: $.extend({}, saved.fail), venue: saved.venue };
            location.reload();
        };
        var next = function () {
            if (!ids.length) return finish();
            progress();
            var part = ids.splice(0, batch);
            post('send', { candidate_ids: part, again: again ? 1 : 0, copy: copy ? 1 : 0 }).done(function (r) {
                r.outcomes.forEach(function (o) { counts[o.status] = (counts[o.status] || 0) + 1; });
                done += part.length;
                if (r.stop) return finish('Sending stopped: the mail server refused several e-mails in a row.');
                next();
            }).fail(function (x) { finish(why(x)); });
        };
        window.scrollTo({ top: 0, behavior: 'smooth' }); next();
    }

    $('#reExam').on('change', function () { location.href = base + '/' + this.value + '/emails?year_id=' + year; });
    try { var last = JSON.parse(sessionStorage.getItem('reMsg')); if (last) { sessionStorage.removeItem('reMsg'); say(last.text, last.level); } } catch (e) {}
    fillWho(); fill(); filter(); preview();
});
</script>
@endpush
