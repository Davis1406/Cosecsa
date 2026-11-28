@extends('layout.app')

@section('content')
  <div class="content-wrapper">
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2 align-items-center">
          <div class="col-sm-8">
            <h1 style="font-size:1.4rem;">Confirm &amp; Send Logins</h1>
            <p class="text-muted mb-0" style="font-size:.85rem;">Adds each examiner if needed, confirms them for the {{ $year }} exams, sets a password and e-mails their login. Only the people listed here are touched.</p>
          </div>
          <div class="col-sm-4 text-right">
            <a href="{{ url('admin/exams/examiners') }}" class="btn btn-cosecsa-outline"><i class="fas fa-arrow-left mr-1"></i> Examiners</a>
          </div>
        </div>
      </div>
    </section>

    <section class="content">
      <div class="container-fluid">
        @include('_message')

        @if(!$drafts)
          <div class="alert alert-warning">There is no examiner e-mail with a <code>&#123;&#123;password&#125;&#125;</code> yet. Create one in <a href="{{ url('admin/draft-emails') }}">Draft Emails</a> (recipient group Examiners).</div>
        @else
          <div class="card">
            <div class="card-body">
              <div class="form-group">
                <label for="ivLines">Examiners, one per line</label>
                <textarea id="ivLines" class="form-control" rows="6" spellcheck="false" placeholder="jane.doe@example.org&#10;EXA0123&#10;John Banda, john.banda@example.org&#10;(you can paste rows straight from a spreadsheet)"></textarea>
                <small class="text-muted">An e-mail or Examiner ID is enough for someone already in the system. For someone new, give the full name and e-mail; a country and specialty on the same line are picked up too.</small>
              </div>

              <div class="form-row">
                <div class="form-group col-md-5">
                  <label class="d-block">Confirm for</label>
                  @foreach(['MCS', 'FCS', 'Tentative'] as $a)
                    <div class="custom-control custom-checkbox custom-control-inline">
                      <input type="checkbox" class="custom-control-input iv-avail" id="iv{{ $a }}" value="{{ $a }}">
                      <label class="custom-control-label" for="iv{{ $a }}">{{ $a }}</label>
                    </div>
                  @endforeach
                  <small class="text-muted d-block">People already confirmed keep their own answer.</small>
                </div>
                <div class="form-group col-md-4">
                  <label for="ivDraft">E-mail to send</label>
                  <select id="ivDraft" class="form-control">
                    @foreach($drafts as $d)
                      <option value="{{ $d['id'] }}">{{ $d['name'] }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="form-group col-md-3">
                  <label class="d-block">Password</label>
                  <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input" id="ivNewPassword" checked>
                    <label class="custom-control-label" for="ivNewPassword">Set a new one</label>
                  </div>
                  <small class="text-muted d-block">Unticked: a password already set for them is sent.</small>
                </div>
              </div>

              <button type="button" class="btn btn-sm btn-outline-secondary" id="ivCheck"><i class="fas fa-search mr-1"></i> Check list</button>
              <span id="ivMsg" class="small text-muted ml-2" role="status"></span>
            </div>
          </div>

          <div class="card d-none" id="ivResults">
            <div class="card-body p-0 table-responsive">
              <table class="table table-sm mb-0">
                <thead>
                  <tr>
                    <th style="width:36px;" class="pl-3"><input type="checkbox" id="ivAll" title="Tick or untick everyone who can be sent"></th>
                    <th>Examiner</th>
                    <th>What will happen</th>
                  </tr>
                </thead>
                <tbody id="ivRows"></tbody>
              </table>
            </div>
            <div class="card-footer d-flex flex-wrap align-items-center" style="gap:.75rem;">
              <button type="button" class="btn btn-success" id="ivSend" disabled><i class="fas fa-paper-plane mr-1"></i> <span>Confirm &amp; send</span></button>
              <span id="ivSummary" class="small" role="status"></span>
            </div>
          </div>
        @endif
      </div>
    </section>
  </div>
@endsection

@push('styles')
<style>
  #ivRows td { vertical-align: top; }
  #ivRows tr.iv-blocked { opacity: .65; }
  body.dark-mode #ivRows tr.iv-blocked { opacity: .55; }
</style>
@endpush

@if($drafts)
@push('scripts')
<script>
$(function () {
  var checkUrl = @json(route('admin.exams.invite.check'));
  var sendUrl = @json(route('admin.exams.invite.send'));
  var csrf = @json(csrf_token());
  var ids = @json($ids);
  var rows = [], timer = null, seq = 0, sending = false;

  function post(url, data) {
    return fetch(url, {
      method: 'POST', credentials: 'same-origin', body: JSON.stringify(data),
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    }).then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d || {} }; }); });
  }

  function say(text, bad) { $('#ivMsg').attr('class', 'small ml-2 ' + (bad ? 'text-danger' : 'text-muted')).text(text); }

  function availability() { return $('.iv-avail:checked').map(function () { return this.value; }).get(); }

  function ticked() { return rows.filter(function (r) { return !r.blocked && !r.done && r.$tick.prop('checked'); }); }

  function refreshButton() {
    var list = ticked(), n = list.length;
    var missing = !availability().length && list.some(function (r) { return r.needs_confirmation; });
    $('#ivSend').prop('disabled', sending || !n || missing).find('span').text(n ? 'Confirm & send to ' + n : 'Confirm & send');
    if (!sending) $('#ivSummary').attr('class', 'small ' + (missing ? 'text-danger' : 'text-muted')).text(missing ? 'Choose what to confirm them for (MCS, FCS or Tentative).' : '');
  }

  function line(cls, text) { return $('<div>').addClass(cls).text(text); }

  function draw() {
    var $body = $('#ivRows').empty();
    rows.forEach(function (r) {
      // people who need a second look start unticked
      r.$tick = $('<input type="checkbox">').prop('checked', !r.blocked && !r.cautions.length).prop('disabled', !!r.blocked).on('change', refreshButton);
      var $who = $('<td>').append(line('font-weight-bold', r.name || r.line));
      var sub = [r.email, r.examiner_code].filter(Boolean).join(' · ');
      if (sub) $who.append(line('small text-muted', sub));
      var $what = $('<td>');
      if (r.blocked) {
        $what.append(line('small text-danger', r.blocked));
      } else {
        $what.append(line('', r.action));
        r.cautions.forEach(function (c) { $what.append(line('small text-warning font-weight-bold', c)); });
        r.notes.forEach(function (n) { $what.append(line('small text-muted', n)); });
      }
      r.$result = $('<div class="small font-weight-bold">').appendTo($what);
      $body.append($('<tr>').toggleClass('iv-blocked', !!r.blocked).append($('<td class="pl-3">').append(r.$tick), $who, $what));
    });
    $('#ivResults').toggleClass('d-none', !rows.length);
    $('#ivAll').prop('checked', false);
    refreshButton();
  }

  function check(data) {
    if (sending) return;
    clearTimeout(timer);
    var my = ++seq;
    data = data || { lines: $('#ivLines').val() };
    if (!data.examiner_ids && !String(data.lines).trim()) { rows = []; draw(); say(''); return; }
    data.draft_email_id = $('#ivDraft').val();
    say('Checking…');
    post(checkUrl, data).then(function (res) {
      if (my !== seq) return;
      if (!res.ok) { rows = []; draw(); say(res.d.message || 'The list could not be checked.', true); return; }
      if (data.examiner_ids) $('#ivLines').val(res.d.lines);
      rows = res.d.rows;
      draw();
      var ready = rows.filter(function (r) { return !r.blocked && !r.cautions.length; }).length;
      var look = rows.filter(function (r) { return !r.blocked && r.cautions.length; }).length;
      var no = rows.filter(function (r) { return r.blocked; }).length;
      say(ready + ' ready' + (look ? ', ' + look + ' to look at (unticked)' : '') + (no ? ', ' + no + ' cannot be sent' : '') + '.');
    }).catch(function () { if (my === seq) say('No connection. Try again.', true); });
  }

  function send() {
    var list = ticked();
    if (!list.length) return;
    var fresh = $('#ivNewPassword').prop('checked');
    if (!window.confirm((fresh ? 'Set a new password and e-mail the login to ' : 'E-mail the login to ') + list.length + (list.length === 1 ? ' person?' : ' people?'))) return;
    var options = { draft_email_id: $('#ivDraft').val(), availability: availability(), new_password: fresh };
    var done = 0, failed = 0;
    sending = true;
    $('#ivLines, #ivDraft, #ivCheck, #ivNewPassword, .iv-avail, #ivAll').prop('disabled', true);
    rows.forEach(function (r) { r.$tick.prop('disabled', true); });
    refreshButton();

    (function next(i) {
      if (i >= list.length) {
        sending = false;
        $('#ivLines, #ivDraft, #ivCheck, #ivNewPassword, .iv-avail, #ivAll').prop('disabled', false);
        rows.forEach(function (r) { r.$tick.prop('disabled', !!r.blocked || !!r.done); });
        refreshButton();
        $('#ivSummary').attr('class', 'small ' + (failed ? 'text-danger' : 'text-success'))
          .text(done + ' sent' + (failed ? ', ' + failed + ' not sent (see the list; they stay ticked to try again)' : '') + '.');
        return;
      }
      var r = list[i];
      $('#ivSummary').attr('class', 'small text-muted').text('Sending ' + (i + 1) + ' of ' + list.length + '… keep this page open.');
      r.$result.attr('class', 'small font-weight-bold text-muted').text('Sending…');
      post(sendUrl, $.extend({ line: r.line, approved: r.cautions.length > 0 }, options)).then(function (res) {
        if (res.ok) { done++; r.done = true; r.$tick.prop('checked', false); } else { failed++; }
        r.$result.attr('class', 'small font-weight-bold ' + (res.ok ? 'text-success' : 'text-danger')).text(res.d.message || (res.ok ? 'Sent.' : 'Not sent.'));
      }).catch(function () {
        failed++;
        r.$result.attr('class', 'small font-weight-bold text-danger').text('No connection. Check the list again before retrying.');
      }).then(function () { next(i + 1); });
    })(0);
  }

  // the choices are remembered for the next batch
  try {
    var kept = JSON.parse(localStorage.getItem('examinerInvite') || '{}');
    (kept.availability || []).forEach(function (a) { $('.iv-avail[value="' + a + '"]').prop('checked', true); });
    if (kept.draft && $('#ivDraft option[value="' + kept.draft + '"]').length) $('#ivDraft').val(kept.draft);
  } catch (e) {}
  function remember() { try { localStorage.setItem('examinerInvite', JSON.stringify({ availability: availability(), draft: $('#ivDraft').val() })); } catch (e) {} }

  // "Tentative" stands alone
  $('.iv-avail').on('change', function () {
    if (this.checked) $('.iv-avail').filter(this.value === 'Tentative' ? '[value!="Tentative"]' : '[value="Tentative"]').prop('checked', false);
    remember();
    refreshButton();
  });
  $('#ivDraft').on('change', function () { remember(); check(); });
  $('#ivLines').on('input', function () {
    // an edited list must be checked again before anything can be sent
    seq++; rows = []; draw(); say('');
    clearTimeout(timer);
    timer = setTimeout(check, 900);
  });
  $('#ivCheck').on('click', function () { check(); });
  $('#ivAll').on('change', function () {
    var on = this.checked;
    rows.forEach(function (r) { if (!r.blocked && !r.done) r.$tick.prop('checked', on); });
    refreshButton();
  });
  $('#ivSend').on('click', send);
  window.addEventListener('beforeunload', function (e) { if (sending) { e.preventDefault(); e.returnValue = ''; } });

  if (ids.length) check({ examiner_ids: ids });
});
</script>
@endpush
@endif
