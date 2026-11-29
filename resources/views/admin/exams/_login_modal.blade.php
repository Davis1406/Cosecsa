{{-- "Add / send login": find an examiner, a Fellow, a trainer or anyone with a login (or type someone new), choose their faculty
     and exams, set their password, and e-mail it. Open with window.openExaminerLogin() or, for people ticked or picked
     in a table, window.openExaminerLogin([examinerId, ...]). Any element with data-examiner-login="id" opens it too. --}}
<div class="modal fade" id="elModal" tabindex="-1" role="dialog" aria-labelledby="elTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="elTitle"><i class="fas fa-key mr-1"></i> Add / send examiner login</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        <div class="position-relative">
          <input type="search" id="elSearch" class="form-control" autocomplete="off" placeholder="Search an examiner, Fellow or trainer by name, e-mail or Examiner ID" aria-label="Search for a person">
          <div id="elResults" class="list-group el-results d-none"></div>
        </div>
        <div class="small mt-1"><a href="#" id="elNewToggle">Not in the system? Add them by name and e-mail</a></div>
        <div id="elNew" class="form-row align-items-end mt-2 d-none">
          <div class="col-sm-5 mb-2"><label class="small mb-1" for="elNewName">Full name</label><input type="text" id="elNewName" class="form-control form-control-sm"></div>
          <div class="col-sm-5 mb-2"><label class="small mb-1" for="elNewEmail">E-mail</label><input type="email" id="elNewEmail" class="form-control form-control-sm"></div>
          <div class="col-sm-2 mb-2"><button type="button" class="btn btn-sm btn-outline-secondary btn-block" id="elNewAdd">Add</button></div>
        </div>

        <div id="elMsg" class="small mt-2" role="status"></div>
        <div id="elPeople"></div>
        <p id="elEmpty" class="text-muted small text-center my-4">Pick the person, then set their faculty, exams and password.</p>

        <div id="elDraftRow" class="form-group mb-0 mt-3 d-none">
          <label class="small mb-1" for="elDraft">E-mail to send (from Draft Emails)</label>
          <select id="elDraft" class="form-control form-control-sm"></select>
        </div>
      </div>
      <div class="modal-footer">
        <span id="elSummary" class="small mr-auto" role="status"></span>
        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Close</button>
        <button type="button" class="btn btn-primary" id="elSend" disabled><i class="fas fa-paper-plane mr-1"></i> <span>Save &amp; send login</span></button>
      </div>
    </div>
  </div>
</div>

@push('styles')
<style>
  .el-results { position: absolute; left: 0; right: 0; top: 100%; z-index: 20; max-height: 300px; overflow-y: auto; box-shadow: 0 8px 24px rgba(0,0,0,.18); }
  .el-card { border: 1px solid #dee2e6; border-radius: 8px; padding: 12px 14px; margin-top: 12px; }
  .el-card.el-done { border-color: #1e7e34; }
  .el-card .el-fields label { font-size: .75rem; font-weight: 600; margin-bottom: 2px; }
  .el-card .el-password { font-family: SFMono-Regular, Menlo, Consolas, monospace; letter-spacing: .03em; }
  body.dark-mode .el-card { border-color: #4a5568; }
  body.dark-mode .el-card.el-done { border-color: #4a9d62; }
  body.dark-mode .el-results .list-group-item { background: #2d3748; border-color: #4a5568; color: #e2e8f0; }
  body.dark-mode .el-results .list-group-item-action:hover { background: #3b475c; }
</style>
@endpush

@push('scripts')
<script>
$(function () {
  var base = @json(url('admin/exams/invite-examiners'));
  var csrf = @json(csrf_token());
  var options = null, loading = null, cards = [], timer = null, searchSeq = 0, sending = false, changedAnything = false;

  function call(method, path, data) {
    var url = base + '/' + path, init = { method: method, credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } };
    if (method === 'GET') url += '?' + $.param(data || {});
    else { init.body = JSON.stringify(data); init.headers['Content-Type'] = 'application/json'; init.headers['X-CSRF-TOKEN'] = csrf; }
    return fetch(url, init).then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d || {} }; }); });
  }

  function say(text, bad) { $('#elMsg').attr('class', 'small mt-2 ' + (bad ? 'text-danger' : 'text-muted')).text(text || ''); }

  // the same six easy-to-read characters the Users page generates
  function newPassword() {
    var a = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789', n = new Uint32Array(6), out = '';
    window.crypto.getRandomValues(n);
    for (var i = 0; i < 6; i++) out += a[n[i] % a.length];
    return out;
  }

  function ready() {
    if (loading) return loading;
    loading = call('GET', 'options').then(function (res) {
      if (!res.ok || !res.d.drafts) throw new Error(res.d.message || 'This could not be opened.');
      options = res.d;
      if (!options.drafts.length) throw new Error('There is no examiner e-mail with a password yet. Create one in Draft Emails (group Examiners).');
      var $d = $('#elDraft').empty();
      options.drafts.forEach(function (d) { $d.append($('<option>').val(d.id).text(d.name)); });
      try { var kept = localStorage.getItem('examinerLoginDraft'); if (kept && $d.find('option[value="' + kept + '"]').length) $d.val(kept); } catch (e) {}
      $('#elDraftRow').toggleClass('d-none', options.drafts.length < 2);
    }).catch(function (e) { loading = null; say(e.message, true); throw e; });
    return loading;
  }

  function waiting() { return cards.filter(function (c) { return !c.p.blocked && !c.done && (!c.$include || c.$include.prop('checked')); }); }

  function refresh() {
    var n = waiting().length;
    $('#elEmpty').toggleClass('d-none', cards.length > 0);
    $('#elSend').prop('disabled', sending || !n).find('span').text(n > 1 ? 'Save & send ' + n + ' logins' : 'Save & send login');
  }

  function text(cls, value) { return $('<div>').addClass(cls).text(value); }

  function addCard(p) {
    var key = p.examiner_id ? 'e' + p.examiner_id : p.user_id ? 'u' + p.user_id : p.email ? 'n' + p.email : 't' + (p.who || {}).trainer_id;
    if (cards.some(function (c) { return c.key === key; })) { say((p.name || 'That person') + ' is already listed below.'); return; }
    var card = { key: key, p: p, done: false, examsTouched: false };
    var uid = 'el' + key.replace(/[^a-z0-9]/gi, '');
    var $c = card.$el = $('<div class="el-card">');
    var badge = p.kind === 'add' ? 'Will be added as examiner' : p.kind === 'new' ? 'New examiner' : '';
    var $head = $('<div class="d-flex align-items-start">').appendTo($c);
    var $who = $('<div class="mr-auto">').appendTo($head);
    $('<strong>').text(p.name || p.email || 'Unknown').appendTo($who);
    if (badge) $('<span class="badge badge-secondary ml-2">').text(badge).appendTo($who);
    if (p.email) text('small text-muted', p.email).appendTo($who);
    if (!p.blocked) {
      var $signIn = text('small', 'Signs in with ').appendTo($who);
      $('<strong>').text(p.sign_in ? p.sign_in.label + ' ' + p.sign_in.value : 'an Examiner ID, given when saved').appendTo($signIn);
    }
    $('<button type="button" class="close" aria-label="Remove">&times;</button>').appendTo($head).on('click', function () {
      if (sending) return;
      cards = cards.filter(function (c) { return c !== card; }); $c.remove(); refresh();
    });

    if (p.blocked) {
      text('small text-danger mt-2', p.blocked).appendTo($c);
    } else {
      var $f = $('<div class="form-row el-fields mt-2">').appendTo($c);
      var $col = $('<div class="col-md-5 mb-2">').appendTo($f);
      $('<label>').attr('for', uid + 'f').text('Faculty').appendTo($col);
      card.$faculty = $('<select class="form-control form-control-sm">').attr('id', uid + 'f').append('<option value="">Choose faculty…</option>').appendTo($col);
      options.faculties.forEach(function (f) { card.$faculty.append($('<option>').val(f).text(f)); });
      card.$faculty.val(p.faculty || '');

      $col = $('<div class="col-md-4 mb-2">').appendTo($f);
      $('<label class="d-block">').text('Exams ' + options.year).appendTo($col);
      card.$exams = $();
      ['MCS', 'FCS', 'Tentative'].forEach(function (a) {
        var $wrap = $('<div class="custom-control custom-checkbox custom-control-inline mr-2">').appendTo($col);
        var $box = $('<input type="checkbox" class="custom-control-input">').attr('id', uid + a).val(a).prop('checked', p.answer.indexOf(a) > -1).appendTo($wrap);
        $('<label class="custom-control-label">').attr('for', uid + a).text(a).appendTo($wrap);
        card.$exams = card.$exams.add($box);
      });
      // nobody's answer yet: start from the faculty
      function suggest() {
        if (!p.needs_confirmation || card.examsTouched) return;
        var f = card.$faculty.val(), want = f === 'MCS' ? 'MCS' : f ? 'FCS' : null;
        card.$exams.each(function () { this.checked = this.value === want; });
      }
      suggest();
      card.$faculty.on('change', suggest);
      card.$exams.on('change', function () {
        var box = this; card.examsTouched = true;
        if (box.checked) card.$exams.filter(function () { return box.value === 'Tentative' ? this.value !== 'Tentative' : this.value === 'Tentative'; }).prop('checked', false);
      });

      $col = $('<div class="col-md-3 mb-2">').appendTo($f);
      $('<label>').attr('for', uid + 'p').text('Password').appendTo($col);
      var $group = $('<div class="input-group input-group-sm">').appendTo($col);
      card.$password = $('<input type="text" class="form-control el-password" autocomplete="off" spellcheck="false">').attr('id', uid + 'p').val(p.password).appendTo($group);
      $('<button type="button" class="btn btn-outline-secondary" title="Make another password" aria-label="Make another password"><i class="fas fa-sync-alt"></i></button>')
        .appendTo($('<div class="input-group-append">').appendTo($group)).on('click', function () { if (!card.done) card.$password.val(newPassword()); });

      (p.notes || []).forEach(function (n) { text('small text-muted', n).appendTo($c); });
      if ((p.cautions || []).length) {
        p.cautions.forEach(function (n) { text('small font-weight-bold text-danger', n).appendTo($c); });
        var $wrap = $('<div class="custom-control custom-checkbox mt-1">').appendTo($c);
        card.$include = $('<input type="checkbox" class="custom-control-input">').attr('id', uid + 'i').appendTo($wrap).on('change', refresh);
        $('<label class="custom-control-label small">').attr('for', uid + 'i').text('Include anyway').appendTo($wrap);
      }
    }
    card.$result = $('<div class="small font-weight-bold mt-1">').appendTo($c);
    // a warning about a field goes once the field is changed
    $c.on('change input', '.el-fields select, .el-fields input', function () { if (!card.done) card.$result.text(''); });
    $('#elPeople').append($c);
    cards.push(card);
    refresh();
  }

  function addPeople(who) {
    say('Looking up…');
    return ready().then(function () {
      return call('POST', 'people', $.extend({ draft_email_id: $('#elDraft').val() }, who));
    }).then(function (res) {
      if (!res.ok) { say(res.d.message || 'That could not be looked up.', true); return false; }
      say('');
      res.d.people.forEach(addCard);
      return true;
    }).catch(function (e) { if (options) say('No connection. Try again.', true); return false; });
  }

  // ── search ──
  $('#elSearch').on('input', function () {
    var q = this.value.trim(), my = ++searchSeq;
    clearTimeout(timer);
    if (q.length < 2) { $('#elResults').addClass('d-none').empty(); return; }
    timer = setTimeout(function () {
      call('GET', 'search', { q: q }).then(function (res) {
        if (my !== searchSeq) return;
        var $list = $('#elResults').empty().removeClass('d-none');
        if (!res.ok) { $list.append(text('list-group-item small text-danger', res.d.message || 'Search failed.')); return; }
        if (!res.d.results.length) { $list.append(text('list-group-item small text-muted', 'No one found. You can add them by name and e-mail below.')); return; }
        res.d.results.forEach(function (r) {
          var $b = $('<button type="button" class="list-group-item list-group-item-action py-2">').appendTo($list);
          text('font-weight-bold', r.name).appendTo($b);
          text('small text-muted', [r.email, r.detail].filter(Boolean).join(' · ')).appendTo($b);
          $b.on('click', function () {
            $list.addClass('d-none').empty(); $('#elSearch').val('').trigger('focus'); searchSeq++;
            addPeople(r.examiner_id ? { examiner_ids: [r.examiner_id] } : r.trainer_id ? { trainer_id: r.trainer_id } : { user_id: r.user_id });
          });
        });
      }).catch(function () {});
    }, 300);
  }).on('keydown', function (e) { if (e.key === 'Escape') { e.stopPropagation(); $('#elResults').addClass('d-none'); } });

  $('#elNewToggle').on('click', function (e) { e.preventDefault(); $('#elNew').toggleClass('d-none'); $('#elNewName').trigger('focus'); });
  function addNew() {
    var name = $('#elNewName').val().trim(), email = $('#elNewEmail').val().trim();
    if (!name || !email) { say('Type their full name and e-mail.', true); return; }
    addPeople({ name: name, email: email }).then(function (ok) { if (ok) { $('#elNewName, #elNewEmail').val(''); } });
  }
  $('#elNewAdd').on('click', addNew);
  $('#elNewName, #elNewEmail').on('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); addNew(); } });
  $('#elDraft').on('change', function () { try { localStorage.setItem('examinerLoginDraft', this.value); } catch (e) {} });

  // ── save and send, one person at a time ──
  $('#elSend').on('click', function () {
    var list = waiting(), bad = 0;
    list.forEach(function (c) {
      var exams = c.$exams.filter(':checked').length;
      var problem = !c.$faculty.val() ? 'Choose their faculty.' : c.p.needs_confirmation && !exams ? 'Tick the exams to confirm them for.' : c.$password.val().trim().length < 6 ? 'The password needs at least 6 characters.' : '';
      c.$result.attr('class', 'small font-weight-bold mt-1 text-danger').text(problem);
      if (problem) bad++;
    });
    if (bad || !list.length) return;
    if (list.length > 1 && !window.confirm('Set these passwords and e-mail the login to ' + list.length + ' people?')) return;

    var sent = 0, failed = 0, draft = $('#elDraft').val();
    sending = true;
    $('#elPeople').find('input, select, button').prop('disabled', true);
    $('#elSearch, #elDraft, #elNewAdd').prop('disabled', true);
    refresh();

    (function next(i) {
      if (i >= list.length) {
        sending = false;
        $('#elSearch, #elDraft, #elNewAdd').prop('disabled', false);
        cards.forEach(function (c) { if (!c.done) c.$el.find('input, select, button').prop('disabled', false); else c.$el.find('.close').prop('disabled', false); });
        refresh();
        $('#elSummary').attr('class', 'small mr-auto font-weight-bold ' + (failed ? 'text-danger' : 'text-success'))
          .text(sent + ' sent' + (failed ? ', ' + failed + ' not sent' : '') + '.');
        return;
      }
      var c = list[i];
      $('#elSummary').attr('class', 'small mr-auto text-muted').text('Sending ' + (i + 1) + ' of ' + list.length + '…');
      c.$result.attr('class', 'small font-weight-bold mt-1 text-muted').text('Sending…');
      var data = $.extend({}, c.p.who, {
        draft_email_id: draft, faculty: c.$faculty.val(), password: c.$password.val().trim(),
        // an answer they already gave is left as it is unless the boxes were changed
        availability: c.p.needs_confirmation || c.examsTouched ? c.$exams.filter(':checked').map(function () { return this.value; }).get() : [],
        approved: !!c.$include
      });
      call('POST', 'send', data).then(function (res) {
        changedAnything = changedAnything || res.ok || !!res.d.examiner_code;
        if (res.ok) { sent++; c.done = true; c.$el.addClass('el-done'); } else { failed++; }
        c.$result.attr('class', 'small font-weight-bold mt-1 ' + (res.ok ? 'text-success' : 'text-danger')).text(res.d.message || (res.ok ? 'Sent.' : 'Not sent.'));
      }).catch(function () {
        failed++;
        c.$result.attr('class', 'small font-weight-bold mt-1 text-danger').text('No connection. Search for them again to see whether it went out.');
      }).then(function () { next(i + 1); });
    })(0);
  });

  $('#elModal').on('hide.bs.modal', function (e) { if (sending) e.preventDefault(); })
    .on('shown.bs.modal', function () { if (!cards.length) $('#elSearch').trigger('focus'); })
    // the table behind shows the new faculty and examiners after a reload
    .on('hidden.bs.modal', function () { if (changedAnything) window.location.reload(); });
  window.addEventListener('beforeunload', function (e) { if (sending) { e.preventDefault(); e.returnValue = ''; } });

  window.openExaminerLogin = function (examinerIds) {
    if (sending) return;
    cards = []; $('#elPeople').empty(); $('#elSearch, #elNewName, #elNewEmail').val(''); $('#elResults').addClass('d-none').empty();
    $('#elNew').addClass('d-none'); $('#elSummary').text(''); say(''); refresh();
    $('#elModal').modal('show');
    ready().then(function () { if (examinerIds && examinerIds.length) addPeople({ examiner_ids: examinerIds }); }).catch(function () {});
  };
  $(document).on('click', '[data-examiner-login]', function (e) {
    e.preventDefault();
    var id = parseInt($(this).attr('data-examiner-login'), 10);
    window.openExaminerLogin(id ? [id] : []);
  });
});
</script>
@endpush
