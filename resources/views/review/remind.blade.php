@extends('layout.app')

@section('title', 'Remind reviewers')

@section('content')
<div class="content-wrapper">
  <section class="content">
    <div class="container-fluid" style="padding-top:1rem;">
      @include('_message')
      @include('review._style')

      <div class="rm-hero">
        <div>
          <h4><i class="fas fa-bell mr-2"></i>Remind reviewers</h4>
          <div class="meta">Choose who to remind, write the message, see it as it will look, then send it by e-mail or copy it to WhatsApp or anywhere else. Nothing is sent until you press <strong>Send</strong>.</div>
        </div>
        <a href="{{ url('admin/salesforce/review') }}" class="rv-btn neutral sm"><i class="fas fa-arrow-left"></i>Applications</a>
      </div>

      <div class="row">
        {{-- ── Left: who, and what to say ── --}}
        <div class="col-lg-6">
          <div class="rm-card">
            <div class="rm-h"><span class="rm-n">1</span>Who to remind <small id="rmCount"></small>
              <label class="rm-all"><input type="checkbox" id="rmAll" checked> All</label></div>
            <div id="rmGroups"></div>
            <div id="rmNobody" class="rm-warn" style="display:none"></div>
          </div>

          <div class="rm-card">
            <div class="rm-h"><span class="rm-n">2</span>The message</div>
            <label class="rm-lbl" for="rmSubject">Subject</label>
            <input id="rmSubject" class="form-control" type="text" maxlength="250">
            <label class="rm-lbl" for="rmBody">E-mail</label>
            <textarea id="rmBody" class="form-control" rows="14"></textarea>
            <div class="rm-hint" style="margin-top:.5rem">
              Filled in for each person: <code>[Name]</code> their name · <code>@{{number}}</code> applications waiting · <code>{country}</code> · <code>{role}</code> the role they must choose · <code>{for}</code> whose applications · <code>{login}</code> the MIS address · <code>{guide}</code> the picture guide. The block between <code>@{{#new_login}}</code> and <code>@{{/new_login}}</code> carries <code>@{{username_label}}</code>, <code>@{{username}}</code> and <code>@{{password}}</code> and is only for people given a login; the <code>current_login</code> block is for those who keep their own password.
              <a href="#" id="rmReset" style="margin-left:.4rem">Start again from the standard message</a>
            </div>
          </div>

          <div class="rm-card">
            <div class="rm-h"><span class="rm-n">3</span>Shared note to the country's address <small>only where a country has two or more Country Representatives</small></div>
            <div class="rm-hint" style="margin:-.2rem 0 .5rem">Each person gets their own e-mail with their login at their personal address. When the message above carries the login block, the country's COSECSA address also gets this one note, with every Country Representative and the admission officer in copy. A country with one Country Representative, and Programme Directors, get only their login.</div>
            <label class="rm-lbl" for="rmJSubject">Subject</label>
            <input id="rmJSubject" class="form-control" type="text" maxlength="250">
            <label class="rm-lbl" for="rmJBody">E-mail</label>
            <textarea id="rmJBody" class="form-control" rows="6"></textarea>
            <div class="rm-hint" style="margin-top:.4rem">Filled in for each country: <code>{country}</code> · <code>{of_you}</code> becomes "both of you" or "all of you".</div>
            <div class="rm-lbl">How it reads <span class="rm-hint" id="rmJWho" style="font-weight:400"></span></div>
            <div class="rm-frame-wrap" style="border-radius:.5rem;margin-top:.2rem"><iframe id="rmJFrame" style="border:none;width:580px;height:430px;max-width:100%;background:#fff;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,.08);" srcdoc=""></iframe></div>
          </div>
        </div>

        {{-- ── Right: how it looks, and other ways to share ── --}}
        <div class="col-lg-6">
          <div class="rm-sticky">
            <div class="rm-card" style="padding:0;overflow:hidden">
              <div class="rm-ph">
                <div><i class="fas fa-eye mr-2"></i>Live Preview
                  <select id="rmAs" class="rm-sel" title="See it as it reaches this country"></select></div>
                <div class="rm-toggle" role="group">
                  <button type="button" class="active" data-width="580" title="Desktop"><i class="fas fa-desktop"></i></button>
                  <button type="button" data-width="360" title="Phone"><i class="fas fa-mobile-alt"></i></button>
                </div>
              </div>
              <div class="rm-frame-wrap"><iframe id="rmFrame" style="border:none;" srcdoc=""></iframe></div>
            </div>

            <div class="rm-card">
              <div class="rm-h"><span class="rm-n"><i class="fas fa-share-alt" style="font-size:.7rem"></i></span>Share it somewhere else
                <small>for the country chosen above</small></div>
              <textarea id="rmText" class="form-control" rows="9" style="font-size:.85rem"></textarea>
              <div class="rm-hint" style="margin:.35rem 0 .6rem">Written for chat apps (<code>*bold*</code> works in WhatsApp). You can still change it before copying; it follows the e-mail until you do.</div>
              <div class="d-flex flex-wrap" style="gap:.5rem">
                <button type="button" class="rv-btn brand sm" id="rmCopyText"><i class="far fa-copy"></i>Copy text</button>
                <a class="rv-btn neutral sm" id="rmWhatsapp" target="_blank" rel="noopener"><i class="fab fa-whatsapp"></i>Open in WhatsApp</a>
                <button type="button" class="rv-btn neutral sm" id="rmCopyHtml"><i class="far fa-envelope"></i>Copy as formatted e-mail</button>
                <button type="button" class="rv-btn neutral sm" id="rmCopyLink"><i class="fas fa-link"></i>Copy login link</button>
                <button type="button" class="rv-btn ghost sm" id="rmRegen" title="Write it again from the e-mail"><i class="fas fa-sync-alt"></i></button>
              </div>
              <div id="rmShareMsg" class="rm-hint" style="margin-top:.4rem"></div>
            </div>
          </div>
        </div>
      </div>

      {{-- ── Send bar ── --}}
      <div class="rm-bar">
        <div id="rmMsg" class="rm-hint" style="flex:1;min-width:220px"></div>
        <label class="rm-hint mb-0" title="Only used when the message carries the login block">Login details:
          <select id="rmCreds" class="rm-sel" style="margin-left:.3rem"><option value="new">new password for those who have never signed in</option><option value="all">new password for everyone (resets passwords)</option></select></label>
        <label class="rm-hint mb-0"><input type="checkbox" id="rmAgain"> Send even if reminded in the last 12 hours</label>
        <button type="button" class="rv-btn neutral sm" id="rmTest"><i class="far fa-paper-plane"></i>Send me a test</button>
        <button type="button" class="rv-btn neutral sm" id="rmSendSel" disabled title="Tick the box next to a person's e-mail to send to just them"><i class="fas fa-user-check"></i><span id="rmSelLabel">Send to selected</span></button>
        <button type="button" class="rv-btn brand sm" id="rmSend"><i class="fas fa-paper-plane"></i>Send reminders</button>
      </div>
    </div>
  </section>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('plugins/summernote/summernote-bs4.min.css') }}">
<style>
  .rm-hero { display:flex; align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap; background:linear-gradient(135deg,#a02626,#7a1f1f); border-radius:10px; padding:20px 24px; color:#fff; margin-bottom:1.1rem; }
  .rm-hero h4 { font-weight:700; margin:0 0 4px; } .rm-hero .meta { font-size:.85rem; opacity:.92; max-width:760px; }
  .rm-card { background:var(--rv-card,#fff); color:var(--rv-text,#222); border:1px solid var(--rv-line,#e6e6e6); border-radius:12px; padding:1rem 1.1rem; margin-bottom:1rem; box-shadow:0 1px 4px rgba(0,0,0,.05); }
  .rm-h { display:flex; align-items:center; gap:.55rem; font-weight:700; margin-bottom:.7rem; } .rm-h small { font-weight:400; color:var(--rv-muted,#777); }
  .rm-n { display:inline-flex; width:1.5rem; height:1.5rem; border-radius:50%; align-items:center; justify-content:center; background:#a02626; color:#fff; font-size:.8rem; }
  .rm-all { margin:0 0 0 auto; font-weight:400; font-size:.85rem; }
  .rm-lbl { display:block; font-weight:700; font-size:.82rem; margin:.7rem 0 .25rem; } .rm-hint { color:var(--rv-muted,#777); font-size:.8rem; } .rm-hint code { background:rgba(160,38,38,.1); color:#a02626; padding:0 .3rem; border-radius:4px; }
  .rm-g { border:1px solid var(--rv-line,#e6e6e6); border-radius:.6rem; margin-bottom:.55rem; overflow:hidden; } .rm-g.off { opacity:.55; }
  .rm-gh { display:flex; align-items:center; gap:.55rem; padding:.5rem .7rem; background:rgba(160,38,38,.05); }
  .rm-gh b { flex:1; } .rm-pill { font-size:.7rem; font-weight:700; border-radius:2rem; padding:.05rem .55rem; background:#fef3c7; color:#92400e; } .rm-pill.pd { background:#e0e7ff; color:#3730a3; } .rm-pill.late { background:#fee2e2; color:#991b1b; }
  .rm-r { display:flex; align-items:center; gap:.5rem; padding:.35rem .7rem; border-top:1px solid var(--rv-line,#eee); font-size:.84rem; } .rm-r .who { flex:1; min-width:0; overflow-wrap:anywhere; } .rm-r small { color:var(--rv-muted,#777); display:block; }
  .rm-x { border:0; background:none; color:var(--rv-muted,#999); cursor:pointer; font-size:1rem; line-height:1; } .rm-x:hover { color:#b42318; }
  .rm-warn { font-size:.8rem; color:#92400e; background:#fffbeb; border:1px solid #fde68a; border-radius:.5rem; padding:.4rem .6rem; margin:.3rem .7rem .5rem; } .rm-warn i { margin-right:.3rem; }
  .rm-add { padding:.45rem .7rem; border-top:1px solid var(--rv-line,#eee); } .rm-add form { display:none; gap:.4rem; flex-wrap:wrap; margin-top:.4rem; } .rm-add.open form { display:flex; } .rm-add input, .rm-add select { flex:1 1 150px; min-width:0; font-size:.82rem; }
  .rm-link { background:none; border:0; color:#a02626; font-weight:600; font-size:.82rem; padding:0; cursor:pointer; }
  .rm-sticky { position:sticky; top:14px; }
  .rm-ph { display:flex; align-items:center; justify-content:space-between; gap:.6rem; padding:.7rem 1rem; border-bottom:1px solid var(--rv-line,#eee); font-weight:700; flex-wrap:wrap; }
  .rm-sel { margin-left:.6rem; font-size:.8rem; font-weight:400; border:1px solid var(--rv-line,#ccc); border-radius:.4rem; padding:.1rem .4rem; background:var(--rv-card,#fff); color:inherit; }
  .rm-toggle { display:flex; background:#f4f0f0; border-radius:8px; padding:2px; } .rm-toggle button { border:0; background:none; padding:.25rem .6rem; border-radius:6px; color:#777; cursor:pointer; } .rm-toggle button.active { background:#fff; color:#a02626; box-shadow:0 1px 3px rgba(0,0,0,.1); }
  .rm-frame-wrap { background:#eef0f2; padding:16px; display:flex; justify-content:center; }
  #rmFrame { width:580px; height:560px; max-width:100%; background:#fff; border-radius:8px; box-shadow:0 2px 10px rgba(0,0,0,.08); transition:width .2s; }
  .rm-bar { position:sticky; bottom:0; z-index:5; display:flex; align-items:center; gap:.7rem; flex-wrap:wrap; background:var(--rv-card,#fff); border:1px solid var(--rv-line,#e6e6e6); border-radius:12px; padding:.7rem 1rem; box-shadow:0 -4px 14px rgba(0,0,0,.08); margin-bottom:1rem; }
  body.dark-mode .rm-toggle { background:#111827; } body.dark-mode .rm-frame-wrap { background:#0f172a; } body.dark-mode .rm-warn { background:#3a2f12; color:#fcd34d; border-color:#6b5316; }
</style>
@endpush

@push('scripts')
<script src="{{ asset('plugins/summernote/summernote-bs4.min.js') }}"></script>
<script>
$(function () {
  var D = @json($d), WEB = @json(rtrim(config('app.main_app_url', url('/')), '/')), ME = @json($me ?: 'Secretariat'), FROM = @json(config('mail.from.address'));
  var CSRF = @json(csrf_token()), STD = D.template, picked = {}, sel = {}, textEdited = false, width = 580;
  var esc = function (t) { return String(t == null ? '' : t).replace(/[&<>"]/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]; }); };
  var $groups = $('#rmGroups');

  $('#rmSubject').val(STD.subject);
  $('#rmBody').val(STD.body).summernote({
    height: 300,
    toolbar: [['style', ['bold', 'italic', 'underline', 'clear']], ['para', ['ul', 'ol', 'paragraph']], ['insert', ['link', 'hr']], ['view', ['codeview']]],
    callbacks: { onChange: refresh }
  });
  $('#rmSubject').on('input', refresh);
  $('#rmJSubject').val(STD.joint_subject);
  $('#rmJBody').val(STD.joint_body).summernote({
    height: 150,
    toolbar: [['style', ['bold', 'italic', 'underline', 'clear']], ['para', ['ul', 'ol', 'paragraph']], ['insert', ['link']], ['view', ['codeview']]],
    callbacks: { onChange: function () { jointPreview(); } }
  });
  $('#rmJSubject').on('input', function () { jointPreview(); });
  // the shared note as one country will get it (a country with two or more Country Representatives)
  function jointPreview() {
    var g = D.groups.filter(function (x) { return x.joint; })[0];
    var chosen = D.groups.filter(function (x) { return x.key === $('#rmAs').val() && x.joint; })[0] || g;
    var tok = function (t) { return String(t || '').replace(/\{country\}/g, chosen ? chosen.country : 'Kenya').replace(/\{of_you\}/g, chosen && chosen.joint.people !== 2 ? 'all of you' : 'both of you'); };
    var to = chosen ? (chosen.joint.to || '(no country address)') : 'kenya@cosecsa.org';
    var cc = chosen ? chosen.joint.cc : ['first.rep@example.org', 'second.rep@example.org', 'admission@cosecsa.org'];
    var body = '<div class="body" style="padding:28px 28px 20px;color:#2d2d2d;font-size:14px;line-height:1.7;font-family:Arial,sans-serif;">' + tok($('#rmJBody').summernote('code')) + '</div>';
    document.getElementById('rmJFrame').srcdoc = wrapDoc(mailHead(esc(to), esc(cc.join(', ')), tok($('#rmJSubject').val()) || '(no subject)'), body);
    $('#rmJWho').text(chosen ? '· ' + chosen.country : '· no country has two Country Representatives right now (an example is shown)');
  }

  // ── Recipients ──────────────────────────────────────────────────────────────────────────────
  function render() {
    var gs = D.groups || [];
    $groups.html(gs.map(function (g, i) {
      var on = picked[g.key] === undefined ? (!g.recent && g.recipients.length > 0) : picked[g.key];
      picked[g.key] = on;
      var pd = g.kind === 'programme_director';
      var rows = g.recipients.map(function (r) {
        var sk = g.key + '\u0000' + String(r.to).toLowerCase();
        return '<div class="rm-r"><input type="checkbox" class="rm-sel" title="Send to this person only" data-k="' + esc(g.key) + '" data-email="' + esc(r.to) + '"' + (sel[sk] ? ' checked' : '') + (r.to ? '' : ' disabled') + '><div class="who"><b>' + esc(r.name) + '</b> &lt;' + esc(r.to) + '&gt; <span class="rm-pill ' + (r.role === 'Programme Director' ? 'pd' : '') + '">' + esc(r.role) + '</span>' +
          (r.source === 'added' ? ' <span class="rm-hint">added by you</span>' : '') +
          (r.cc && r.cc.length ? '<small>copy: ' + esc(r.cc.join(', ')) + '</small>' : '') +
          (r.user_id ? '<small>Signs in with <b>' + esc(r.username_label) + '</b> ' + esc(r.username) + ' · ' + (r.last_login ? 'last signed in ' + esc(String(r.last_login).slice(0, 10)) + ' (keeps their password)' : '<b>never signed in</b> (gets a new password)') + '</small>' : '') +
          (r.access === false ? '<div class="rm-warn" style="margin:.3rem 0 0"><i class="fas fa-exclamation-triangle"></i>' + esc(r.note) + '</div>' : '') +
          '</div><button type="button" class="rm-x" data-rm="' + i + '" data-email="' + esc(r.to) + '" title="Take off this list">&times;</button></div>';
      }).join('');
      var jn = g.joint ? (g.joint.to
        ? '<div class="rm-hint" style="padding:.35rem .7rem;border-top:1px solid var(--rv-line,#eee)"><i class="fas fa-users mr-1"></i>Shared note to <b>' + esc(g.joint.to) + '</b>, copy: ' + esc(g.joint.cc.join(', ')) + '</div>'
        : '<div class="rm-warn"><i class="fas fa-exclamation-triangle"></i>Two Country Representatives but no country e-mail address on their records, so no shared note can be sent.</div>') : '';
      return '<div class="rm-g' + (on ? '' : ' off') + '" data-i="' + i + '"><div class="rm-gh"><input type="checkbox" class="rm-pick" ' + (on ? 'checked' : '') + (g.recipients.length ? '' : ' disabled') + '>' +
        '<b>' + esc(g.country) + '</b><span class="rm-pill">' + g.waiting + ' waiting</span>' + (g.late ? '<span class="rm-pill late">' + g.late + ' late</span>' : '') +
        '<span class="rm-hint">' + (g.last_reminded_at ? 'reminded ' + esc(String(g.last_reminded_at).slice(0, 16)) : 'not reminded yet') + (g.recent ? ' · within 12 h' : '') + '</span></div>' +
        (rows || '<div class="rm-warn"><i class="fas fa-exclamation-triangle"></i>No one to remind yet. Add an e-mail below.</div>') + jn +
        '<div class="rm-add"><button type="button" class="rm-link" data-open="' + i + '"><i class="fas fa-plus"></i> Add an e-mail</button>' +
        '<form data-add="' + i + '"><input class="form-control form-control-sm" type="email" name="email" placeholder="E-mail" required><input class="form-control form-control-sm" type="text" name="name" placeholder="Name (optional)">' +
        '<select class="form-control form-control-sm" name="role"><option value="country_rep"' + (pd ? '' : ' selected') + '>Country Representative</option><option value="programme_director"' + (pd ? ' selected' : '') + '>Programme Director</option></select>' +
        '<button class="rv-btn brand sm" type="submit">Add</button></form></div></div>';
    }).join('') || '<div class="rm-hint">No applications are waiting for review.</div>');
    $('#rmAs').html(gs.filter(function (g) { return g.recipients.length; }).map(function (g) { return '<option value="' + esc(g.key) + '">' + esc(g.country) + '</option>'; }).join('') || '<option value="">Example</option>');
    var n = gs.filter(function (g) { return picked[g.key] && g.recipients.length; }).length;
    $('#rmCount').text(n + ' of ' + gs.length + ' chosen');
    var nb = (D.nobody || []).filter(function (x) { return !gs.some(function (g) { return g.country === x.country; }); });
    $('#rmNobody').toggle(!!nb.length).html(nb.length ? '<i class="fas fa-exclamation-triangle"></i>No one yet for ' + nb.map(function (x) { return esc(x.country) + ' (' + x.waiting + ')'; }).join(', ') : '');
    refresh();
  }

  function selected() { return $('.rm-sel:checked').map(function () { return { key: String($(this).data('k')), email: String($(this).data('email')) }; }).get(); }
  function selCount() {
    var n = selected().length;
    $('#rmSendSel').prop('disabled', !n);
    $('#rmSelLabel').text(n ? 'Send to selected (' + n + ')' : 'Send to selected');
  }
  $groups.on('change', '.rm-sel', function () { sel[String($(this).data('k')) + '\u0000' + String($(this).data('email')).toLowerCase()] = this.checked; selCount(); });
  $groups.on('change', '.rm-pick', function () { var g = D.groups[$(this).closest('.rm-g').data('i')]; picked[g.key] = this.checked; $(this).closest('.rm-g').toggleClass('off', !this.checked); $('#rmCount').text($('.rm-pick:checked').length + ' of ' + D.groups.length + ' chosen'); });
  $('#rmAll').on('change', function () { var on = this.checked; D.groups.forEach(function (g) { picked[g.key] = on && g.recipients.length > 0; }); render(); });
  $groups.on('click', '[data-open]', function () { $(this).closest('.rm-add').toggleClass('open'); });
  function post(url, data) {
    return fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF }, body: JSON.stringify(data) })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.message || (j.errors ? Object.values(j.errors)[0][0] : 'Could not do that.')); return j; }); });
  }
  $groups.on('submit', 'form[data-add]', function (e) {
    e.preventDefault();
    var g = D.groups[$(this).data('add')], f = this;
    post(@json(url('admin/salesforce/review/reminders/recipients')), { country: g.country, email: f.email.value, name: f.name.value, role: f.role.value })
      .then(function (j) { D.groups = j.groups; D.nobody = j.nobody; picked[g.key] = undefined; picked['country_rep|' + g.country] = picked['programme_director|' + g.country] = undefined; render(); say('Added ' + f.email.value + '.'); })
      .catch(function (err) { say(err.message, true); });
  });
  $groups.on('click', '[data-rm]', function () {
    var g = D.groups[$(this).data('rm')], email = $(this).data('email');
    if (!confirm('Take ' + email + ' off the ' + g.country + ' reminders?')) return;
    post(@json(url('admin/salesforce/review/reminders/recipients/remove')), { country: g.country, email: email })
      .then(function (j) { D.groups = j.groups; D.nobody = j.nobody; render(); say('Taken off.'); })
      .catch(function (err) { say(err.message, true); });
  });
  $('#rmReset').on('click', function (e) { e.preventDefault(); $('#rmSubject').val(STD.subject); $('#rmBody').summernote('code', STD.body); refresh(); });

  // ── What a given person's e-mail says ─────────────────────────────────────────────────────
  function current() {
    var g = D.groups.filter(function (x) { return x.key === $('#rmAs').val(); })[0] || D.groups.filter(function (x) { return x.recipients.length; })[0];
    var r = g && g.recipients[0];
    var role = r ? r.role : 'Country Representative';
    var hospitals = (r && r.hospitals && r.hospitals.length) ? r.hospitals : [];
    var gets = !r || (r.user_id && ($('#rmCreds').val() === 'all' || !r.last_login));
    return {
      gets: !!gets, label: (r && r.username_label) || 'Email', username: (r && r.username) || 'you@example.org',
      name: r ? r.name : 'Dr. Example', number: r ? r.waiting : 12, country: g ? g.country : 'Kenya', role: role,
      for: role === 'Country Representative' || !hospitals.length ? 'from ' + (g ? g.country : 'Kenya') : 'to ' + hospitals.filter(function (h, i, a) { return a.indexOf(h) === i; }).join(' and ') + ' (your country has no Country Representative, so these are shared with you)'
    };
  }
  var O = '{' + '{', C = '}' + '}';
  // the editor puts a marker typed on its own line into a paragraph of its own: drop that paragraph with it
  function unwrap(t, name) { return t.replace(new RegExp('<p[^>]*>(?:\\s|&nbsp;)*(\\{\\{[#/]' + name + '\\}\\})(?:\\s|&nbsp;|<br\\s*/?>)*</p>', 'g'), '$1'); }
  function section(t, name, keep) {
    t = unwrap(t, name);
    if (!keep) t = t.replace(new RegExp('\\{\\{#' + name + '\\}\\}[\\s\\S]*?\\{\\{/' + name + '\\}\\}', 'g'), '');
    return t.split(O + '#' + name + C).join('').split(O + '/' + name + C).join('');
  }
  // the login passage: for someone given a login (their real username, an example password) or for someone who keeps their own password
  function loginParts(t, c) {
    t = section(t, 'new_login', c.gets); t = section(t, 'current_login', !c.gets);
    var pw = '<span title="A new password is made when you send">Ab3dEf</span>';
    return t.split(O + 'username_label' + C).join(esc(c.label)).split(O + 'username' + C).join(esc(c.username)).split(O + 'password' + C).join(pw);
  }
  // to share outside the MIS no password is ever written: the login passage says it comes by e-mail
  function forShare(t) {
    t = unwrap(section(t, 'current_login', false), 'new_login');
    t = t.replace(new RegExp('\\{\\{#new_login\\}\\}[\\s\\S]*?\\{\\{/new_login\\}\\}', 'g'), '<p>Your username and password are sent to you by e-mail.</p>');
    return t;
  }
  function fill(t, c, strong) {
    var b = function (x) { return strong ? '<strong>' + esc(x) + '</strong>' : x; };
    return t.replace(/\[Name\]/g, b(c.name)).replace(/\{\{number\}\}/g, b(c.number)).replace(/\{country\}/g, c.country).replace(/\{role\}/g, c.role)
      .replace(/\{for\}/g, c.for).replace(/\{login\}/g, WEB).replace(/\{guide\}/g, WEB + '/guide/application-review' + (c.role === 'Programme Director' ? '?as=pd' : ''));
  }

  var logo = @json(asset('dist/img/Cosecsa_Logo.png'));
  var headerHtml = '<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#a02626;"><tr><td style="padding:18px 28px;vertical-align:middle;width:76px;"><img src="' + logo + '" width="56" height="56" style="display:block;border:0;"></td>' +
    '<td style="padding:18px 12px 18px 0;vertical-align:middle;"><div style="color:#fff;font-family:Arial,sans-serif;"><div style="font-size:18px;font-weight:700;">COSECSA</div><div style="font-size:11px;color:#f5c6c6;margin-top:2px;">College of Surgeons of East, Central and Southern Africa</div></div></td></tr></table><div style="height:4px;background:#FEC503;"></div>';
  var footerHtml = '<div style="background:#f9f9f9;border-top:1px solid #e8e8e8;padding:20px 28px;font-family:Arial,sans-serif;"><div style="font-size:13px;font-weight:700;color:#a02626;">COSECSA</div><hr style="border:none;border-top:1px solid #e0e0e0;margin:10px 0;"><p style="font-size:11px;color:#888;margin:0;line-height:1.6;">College of Surgeons of East, Central and Southern Africa<br>Email: ' + esc(FROM) + ' &nbsp;|&nbsp; Web: www.cosecsa.org</p></div>';

  function emailHtml(c, share) {
    var code = $('#rmBody').summernote('code');
    var body = fill(share ? forShare(code) : loginParts(code, c), c, true);
    return '<div class="body" style="padding:28px 28px 20px;color:#2d2d2d;font-size:14px;line-height:1.7;font-family:Arial,sans-serif;">' + body + '</div>';
  }
  function preview() {
    var c = current(), subject = fill($('#rmSubject').val() || '(no subject)', c, false);
    var head = '<div style="max-width:580px;margin:0 auto;background:#fff;border:1px solid #e6e6e6;border-bottom:none;border-radius:8px 8px 0 0;font-family:Arial,sans-serif;overflow:hidden;">' +
      '<div style="padding:10px 16px;border-bottom:1px solid #f0f0f0;font-size:12px;color:#888;"><strong style="color:#444;">From:</strong> ' + esc(ME) + ' via COSECSA</div>' +
      '<div style="padding:10px 16px;border-bottom:1px solid #f0f0f0;font-size:12px;color:#888;"><strong style="color:#444;">To:</strong> ' + esc(c.name) + '</div>' +
      '<div style="padding:12px 16px;"><div style="font-size:10px;color:#999;text-transform:uppercase;letter-spacing:.04em;">Subject</div><div style="font-size:14px;font-weight:600;color:#2d2d2d;">' + esc(subject) + '</div></div></div>';
    document.getElementById('rmFrame').srcdoc = wrapDoc(head, emailHtml(c));
  }
  // the e-mail as it reaches people: COSECSA header, the message, COSECSA footer (the same for the personal and the shared e-mail)
  function wrapDoc(head, inner) {
    return '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>body{margin:0;background:#f4f4f4;font-family:Arial,sans-serif}.container{max-width:580px;margin:0 auto 16px;background:#fff;border-radius:0 0 8px 8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.1)}.body p{margin:0 0 12px}.body a{color:#a02626}</style></head><body>' +
      head + '<div class="container">' + headerHtml + inner + footerHtml + '</div></body></html>';
  }
  function mailHead(toHtml, ccHtml, subject) {
    return '<div style="max-width:580px;margin:0 auto;background:#fff;border:1px solid #e6e6e6;border-bottom:none;border-radius:8px 8px 0 0;font-family:Arial,sans-serif;overflow:hidden;">' +
      '<div style="padding:10px 16px;border-bottom:1px solid #f0f0f0;font-size:12px;color:#888;"><strong style="color:#444;">From:</strong> ' + esc(ME) + ' via COSECSA</div>' +
      '<div style="padding:10px 16px;border-bottom:1px solid #f0f0f0;font-size:12px;color:#888;"><strong style="color:#444;">To:</strong> ' + toHtml + '</div>' +
      (ccHtml ? '<div style="padding:10px 16px;border-bottom:1px solid #f0f0f0;font-size:12px;color:#888;"><strong style="color:#444;">Cc:</strong> ' + ccHtml + '</div>' : '') +
      '<div style="padding:12px 16px;"><div style="font-size:10px;color:#999;text-transform:uppercase;letter-spacing:.04em;">Subject</div><div style="font-size:14px;font-weight:600;color:#2d2d2d;">' + esc(subject) + '</div></div></div>';
  }

  // HTML to a message for chat apps: *bold*, _italic_, numbered and bulleted lines, links as plain addresses
  function toText(html) {
    var root = document.createElement('div'); root.innerHTML = html;
    function walk(n, ctx) {
      if (n.nodeType === 3) return n.nodeValue.replace(/\s+/g, ' ');
      if (n.nodeType !== 1) return '';
      var tag = n.tagName.toLowerCase(), inner = function (c) { return Array.prototype.map.call(n.childNodes, function (k) { return walk(k, c || ctx); }).join(''); };
      if (tag === 'strong' || tag === 'b') { var t = inner().trim(); return t ? '*' + t + '*' : ''; }
      if (tag === 'em' || tag === 'i') { var u = inner().trim(); return u ? '_' + u + '_' : ''; }
      if (tag === 'a') { var h = n.getAttribute('href') || '', tx = inner().trim(); return (tx && tx.replace(/\*/g, '') !== h) ? tx + ' (' + h + ')' : h; }
      if (tag === 'br') return '\n';
      if (tag === 'hr') return '\n';
      if (tag === 'ol' || tag === 'ul') { var i = 0; return '\n' + Array.prototype.map.call(n.children, function (li) { i++; return (tag === 'ol' ? i + '. ' : '• ') + walk(li, ctx).trim(); }).join('\n') + '\n\n'; }
      if (tag === 'p' || tag === 'div' || tag === 'li') return inner() + (tag === 'li' ? '' : '\n\n');
      return inner();
    }
    return walk(root, {}).replace(/[ \t]+\n/g, '\n').replace(/\n{3,}/g, '\n\n').replace(/^\s+|\s+$/g, '');
  }
  function shareText() {
    if (textEdited) return;
    var c = current();
    $('#rmText').val(toText(fill(forShare($('#rmBody').summernote('code')), c, false)));
    $('#rmWhatsapp').attr('href', 'https://wa.me/?text=' + encodeURIComponent($('#rmText').val()));
  }
  function refresh() { preview(); shareText(); jointPreview(); }
  $('#rmAs, #rmCreds').on('change', function () { textEdited = false; refresh(); });
  $('#rmText').on('input', function () { textEdited = true; $('#rmWhatsapp').attr('href', 'https://wa.me/?text=' + encodeURIComponent(this.value)); });
  $('#rmRegen').on('click', function () { textEdited = false; shareText(); });
  $('.rm-toggle button').on('click', function () { $('.rm-toggle button').removeClass('active'); $(this).addClass('active'); $('#rmFrame').css('width', $(this).data('width') + 'px'); });

  function shared(t) { $('#rmShareMsg').text(t); setTimeout(function () { $('#rmShareMsg').text(''); }, 3500); }
  function copy(text, html, done) {
    function legacy() {
      var el = document.createElement('div'); el.contentEditable = true; el.style.cssText = 'position:fixed;left:-9999px;top:0';
      if (html) { el.innerHTML = html; } else { el.textContent = text; el.style.whiteSpace = 'pre-wrap'; }
      document.body.appendChild(el); var r = document.createRange(); r.selectNodeContents(el); var s = getSelection(); s.removeAllRanges(); s.addRange(r);
      var ok = false; try { ok = document.execCommand('copy'); } catch (e) {} s.removeAllRanges(); document.body.removeChild(el); done(ok);
    }
    if (navigator.clipboard && window.isSecureContext) {
      var p = (html && window.ClipboardItem)
        ? navigator.clipboard.write([new ClipboardItem({ 'text/html': new Blob([html], { type: 'text/html' }), 'text/plain': new Blob([text], { type: 'text/plain' }) })])
        : navigator.clipboard.writeText(text);
      p.then(function () { done(true); }, legacy);
    } else { legacy(); }
  }
  $('#rmCopyText').on('click', function () { copy($('#rmText').val(), null, function (ok) { shared(ok ? 'Copied. Paste it in WhatsApp or any other app.' : 'Could not copy: select the text and copy it.'); }); });
  $('#rmCopyHtml').on('click', function () { var c = current(); copy(toText(fill(forShare($('#rmBody').summernote('code')), c, false)), '<div>' + headerHtml + emailHtml(c, true) + footerHtml + '</div>', function (ok) { shared(ok ? 'Copied with its layout. Paste it into an e-mail.' : 'Could not copy.'); }); });
  $('#rmCopyLink').on('click', function () { copy(WEB, null, function (ok) { shared(ok ? 'Copied ' + WEB : 'Could not copy.'); }); });

  // ── Sending ───────────────────────────────────────────────────────────────────────────────
  function say(t, bad) { $('#rmMsg').text(t || '').css('color', bad ? '#b42318' : ''); }
  function sendSelected() {
    var chosen = selected();
    if (!chosen.length) { say('Tick at least one person.', true); return; }
    var names = chosen.map(function (c) { return c.email; });
    var hasLogin = $('#rmBody').summernote('code').indexOf(O + 'password' + C) > -1;
    if (!confirm('Send the reminder to ' + (chosen.length === 1 ? names[0] : chosen.length + ' selected people (' + names.slice(0, 5).join(', ') + (names.length > 5 ? ', …' : '') + ')') + ' now?' +
      '\n\nNo one else is written to, and no shared note goes to a country address.' +
      (hasLogin ? '\n\nIt carries login details: ' + ($('#rmCreds').val() === 'all' ? 'they get a new password, including anyone who has signed in before.' : 'a new password is made only for people who have never signed in.') : ''))) return;
    say('Sending…');
    var keys = chosen.map(function (c) { return c.key; }).filter(function (k, i, a) { return a.indexOf(k) === i; });
    post(@json(url('admin/salesforce/review/reminders')), { keys: keys, selected: chosen, subject: $('#rmSubject').val(), body: $('#rmBody').summernote('code'), test: false, again: $('#rmAgain').prop('checked'), credentials: $('#rmCreds').val() })
      .then(function (j) {
        var t = j.sent + ' e-mail(s) are on their way.';
        if (j.logins || j.kept) t += ' Login details sent to ' + j.logins + '; ' + j.kept + ' keep their own password.';
        if ((j.skipped || []).length) t += ' Skipped (reminded in the last 12 hours): ' + j.skipped.map(function (s) { return s.to || s.country; }).join(', ') + '.';
        if ((j.failed || []).length) t += ' Not sent: ' + j.failed.map(function (f) { return f.to + ' (' + f.why + ')'; }).join('; ');
        say(t);
        sel = {};
        fetch(@json(url('admin/salesforce/review/reminders')), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (n) { D.groups = n.groups; D.nobody = n.nobody; picked = {}; render(); });
      }).catch(function (err) { say(err.message, true); });
  }
  function send(test) {
    var keys = D.groups.filter(function (g) { return picked[g.key] && g.recipients.length; }).map(function (g) { return g.key; });
    if (!test && !keys.length) { say('Choose at least one country.', true); return; }
    if (test && !keys.length) keys = D.groups.filter(function (g) { return g.recipients.length; }).slice(0, 1).map(function (g) { return g.key; });
    if (!keys.length) { say('There is no one to remind.', true); return; }
    var people = D.groups.filter(function (g) { return keys.indexOf(g.key) > -1; }).reduce(function (n, g) { return n + g.recipients.length; }, 0);
    var hasLogin = $('#rmBody').summernote('code').indexOf(O + 'password' + C) > -1;
    var shared = hasLogin ? D.groups.filter(function (g) { return keys.indexOf(g.key) > -1 && g.joint && g.joint.to; }).length : 0;
    if (!test && !confirm('Send the reminder to ' + people + ' people in ' + keys.length + ' countr' + (keys.length === 1 ? 'y' : 'ies') + ' now?' +
      (hasLogin && shared ? '\n\n' + shared + ' country address(es) also get the shared note, with the Country Representatives and the admission officer in copy.' : '') + (hasLogin ? '\n\nIt carries login details: ' + ($('#rmCreds').val() === 'all' ? 'EVERYONE gets a new password, including people who have signed in before.' : 'a new password is made only for people who have never signed in.') : ''))) return;
    say(test ? 'Sending a test to you…' : 'Sending…');
    post(@json(url('admin/salesforce/review/reminders')), { keys: keys, subject: $('#rmSubject').val(), body: $('#rmBody').summernote('code'), test: test, again: $('#rmAgain').prop('checked'), credentials: $('#rmCreds').val(), joint_subject: $('#rmJSubject').val(), joint_body: $('#rmJBody').summernote('code') })
      .then(function (j) {
        var t = test ? 'A test e-mail was sent to you.' : j.sent + ' e-mail(s) are on their way to ' + j.groups + ' countr' + (j.groups === 1 ? 'y' : 'ies') + '.';
        if (!test && j.joint) t += ' Including ' + j.joint + ' shared note(s) to country addresses.';
        if (!test && (j.logins || j.kept)) t += ' Login details sent to ' + j.logins + '; ' + j.kept + ' keep their own password.';
        if ((j.skipped || []).length) t += ' Skipped (reminded recently): ' + j.skipped.map(function (s) { return s.country; }).join(', ') + '.';
        if ((j.failed || []).length) t += ' Not sent: ' + j.failed.map(function (f) { return f.to + ' (' + f.why + ')'; }).join('; ');
        say(t);
        if (!test) fetch(@json(url('admin/salesforce/review/reminders')), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (n) { D.groups = n.groups; D.nobody = n.nobody; picked = {}; render(); });
      }).catch(function (err) { say(err.message, true); });
  }
  $('#rmTest').on('click', function () { send(true); });
  $('#rmSend').on('click', function () { send(false); });
  $('#rmSendSel').on('click', sendSelected);

  render();
});
</script>
@endpush
