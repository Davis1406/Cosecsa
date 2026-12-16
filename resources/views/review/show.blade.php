@extends('layout.app')

@section('title', 'Review application')

@section('content')
@php
    use Carbon\Carbon;
    $a = $d->application;
    $ctx = array_filter($filters);
    $q = $d->queue;
    $go = fn ($id) => $id ? url($base . '/' . $id) . '?' . http_build_query($ctx + ['tile' => request('tile', 'todo')]) : null;
    $stage = $d->stage;
    $pill = ['Application Received' => 'received', 'In the Approval Process' => 'review', 'Question' => 'question', 'Approved' => 'approved', 'Invoiced' => 'approved', 'Complete' => 'approved', 'Rejected' => 'rejected', 'Withdrawn by applicant' => 'rejected', 'Closed' => 'rejected'][$stage] ?? '';
    $waited = $a->date_of_application ? (int) Carbon::parse($a->date_of_application)->diffInDays(now()) : null;
    $notes = collect($d->notes);
    $reasonRow = collect($d->sections)->flatMap(fn ($s) => $s->rows)->firstWhere('label', 'Rejected reason');
    $why = in_array($a->application_stage, ['Question', 'Rejected', 'Closed', 'Withdrawn by applicant'], true) || $notes->isNotEmpty();
    $files = collect($d->files)->map(fn ($f) => ['id' => $f->id, 'title' => $f->title, 'ext' => $f->extension, 'preview' => $f->preview, 'size' => $f->size, 'author' => $f->author, 'at' => $f->at ? Carbon::parse($f->at)->format('d M Y') : null, 'url' => url($base . '/file/' . $f->id)])->values();
    $pending = $d->pending;
    $dec = ['approve' => 'Approved', 'review' => 'Marked as under review', 'question' => 'Question sent to the applicant', 'reject' => 'Rejected'];
@endphp
<div class="content-wrapper" style="background:#f4f6f9;">
  <section class="content">
    <div class="container-fluid" style="padding-top:.75rem;">
      @include('_message')
      @include('portal._style')
      @include('review._style')

      <div class="rv-bar">
        <a href="{{ url($base) . '?' . http_build_query($ctx + ['tile' => request('tile', 'todo')]) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left mr-1"></i>Queue</a>
        @if($q->position)<span class="pos">{{ $q->position }} of {{ $q->total }}</span>@endif
        <a @if($go($q->previous)) href="{{ $go($q->previous) }}" @endif class="btn btn-sm btn-outline-dark {{ $q->previous ? '' : 'disabled' }}" id="rvPrev" title="Previous (K)"><i class="fas fa-chevron-left"></i></a>
        <a @if($go($q->next)) href="{{ $go($q->next) }}" @endif class="btn btn-sm btn-outline-dark {{ $q->next ? '' : 'disabled' }}" id="rvNext" title="Next (J)">Next <i class="fas fa-chevron-right ml-1"></i></a>
        <form method="POST" action="{{ url($base . '/' . $a->id . '/refresh') }}" class="ml-auto">@csrf
          @foreach($ctx as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
          <span class="text-muted small mr-1">{{ $a->review_synced_at ? 'Read from Salesforce ' . Carbon::parse($a->review_synced_at)->diffForHumans() : 'Not read from Salesforce yet' }}</span>
          <button class="btn btn-sm btn-outline-secondary" title="Read this application again from Salesforce"><i class="fas fa-sync-alt mr-1"></i>Refresh</button>
        </form>
        <button type="button" class="btn btn-sm btn-link text-muted" data-toggle="modal" data-target="#rvHelp" title="Keyboard shortcuts"><i class="far fa-keyboard"></i></button>
      </div>
      @if($d->refreshed === false)<div class="alert alert-warning py-2"><i class="fas fa-exclamation-triangle mr-1"></i>Salesforce could not be reached just now, so this is the last copy kept here.</div>@endif

      <div class="rv-head">
        <div class="d-flex flex-wrap align-items-center" style="gap:.6rem;">
          <h3>{{ $a->applicant_name ?: $a->name }}</h3>
          <span class="rv-pill {{ $pill }}">{{ $stage }}</span>
          @if($pending && $pending->status !== 'sent')<span class="rv-pill" title="The stage you set here">decided here</span>@endif
          <span class="ml-auto text-muted small">{{ $a->name }}</span>
        </div>
        <div class="rv-meta">
          @if($a->programme_name)<span><i class="fas fa-graduation-cap"></i>{{ $a->programme_name }}@if($a->application_level) ({{ $a->application_level }})@endif</span>@endif
          @if($a->hospital_name)<span><i class="fas fa-hospital"></i>{{ $a->hospital_name }}</span>@endif
          @if($a->country)<span><i class="fas fa-globe-africa"></i>{{ $a->country }}</span>@endif
          @if($a->applicant_email)<span><i class="far fa-envelope"></i><a href="mailto:{{ $a->applicant_email }}">{{ $a->applicant_email }}</a></span>@endif
          @if($a->date_of_application)<span><i class="far fa-calendar"></i>Applied {{ Carbon::parse($a->date_of_application)->format('d M Y') }}@if($waited !== null && in_array($a->application_stage, ['Application Received', 'In the Approval Process', 'Question'])) <strong class="{{ $waited > 14 ? 'text-danger' : '' }}">({{ $waited }} days ago)</strong>@endif</span>@endif
        </div>
        @if(count($d->flags))
          <div class="rv-flags">
            @foreach($d->flags as $f)
              <span class="rv-flag {{ $f->level }}"><i class="fas {{ ['danger' => 'fa-times-circle', 'warn' => 'fa-exclamation-triangle', 'info' => 'fa-info-circle', 'ok' => 'fa-check-circle'][$f->level] ?? 'fa-info-circle' }} mt-1"></i><span>{{ $f->text }}</span></span>
            @endforeach
          </div>
        @endif
      </div>

      <div class="row">
        <div class="col-lg-5 order-2 order-lg-1">
        @if($pending)
          <div class="rv-pending {{ $pending->status }}">
            <i class="fas {{ in_array($pending->status, ['failed', 'conflict']) ? 'fa-exclamation-circle text-danger' : 'fa-clock text-primary' }}"></i>
            <div style="flex:1;min-width:220px;">
              <strong>{{ $dec[$pending->decision] ?? $pending->decision }}</strong>
              by {{ $pending->user_name ?? 'you' }}, {{ Carbon::parse($pending->created_at)->diffForHumans() }}.
              @if($pending->status === 'held'){{ $d->writeback ? 'Waiting to be sent to Salesforce.' : ($staff ? 'Saved here; writing to Salesforce is switched off.' : 'Saved. The Secretariat confirms it in Salesforce.') }}
              @elseif($pending->status === 'failed')Salesforce did not accept it: {{ $pending->error }}
              @else{{ $pending->error }}@endif
              @if($pending->comment)<div class="rv-note">{{ $pending->comment }}</div>@endif
            </div>
            <button type="button" class="btn btn-sm btn-outline-dark" id="rvUndo" data-id="{{ $pending->id }}"><i class="fas fa-undo mr-1"></i>Undo</button>
            @if($staff && $d->writeback)<form method="POST" action="{{ url($base . '/push/' . $pending->id) }}">@csrf<button class="btn btn-sm btn-dark">Send now</button></form>@endif
          </div>
        @endif

        @if($why)
          <div class="rv-why {{ $a->application_stage === 'Question' ? 'question' : (in_array($a->application_stage, ['Rejected', 'Closed', 'Withdrawn by applicant']) ? 'rejected' : '') }}">
            <h6><i class="fas fa-question-circle mr-1"></i>@if($a->application_stage === 'Question')Why this is in question @elseif(in_array($a->application_stage, ['Rejected', 'Closed']))Why this was {{ strtolower($a->application_stage) }} @else Notes on this application @endif</h6>
            @if($reasonRow)<div><strong>Reason recorded in Salesforce:</strong> {{ $reasonRow->value }}</div>@endif
            @forelse($notes as $n)
              <div class="rv-note"><small><strong>{{ $n->author ?? 'Secretariat' }}</strong> · {{ $n->at ? Carbon::parse($n->at)->format('d M Y H:i') : '' }}@if($n->title && !str_starts_with($n->title, 'Untitled')) · {{ $n->title }}@endif</small>{{ $n->text }}</div>
            @empty
              <div class="text-muted small mt-1">No note was written with this stage in Salesforce.</div>
            @endforelse
          </div>
        @endif

          <div class="d-flex mb-2" style="gap:.4rem;"><button type="button" class="btn btn-xs btn-outline-secondary" id="rvOpenAll">Open all</button><button type="button" class="btn btn-xs btn-outline-secondary" id="rvCloseAll">Close all</button></div>
          @foreach($d->sections as $i => $s)
            <details class="rv-card" @if($i < 4) open @endif>
              <summary>{{ $s->title }}</summary>
              <div class="rv-card-body"><dl class="rv-kv">
                @foreach($s->rows as $r)
                  <dt>{{ $r->label }}</dt><dd class="{{ $r->value === 'No' && str_contains($r->label, 'evidence') ? 'no' : '' }}">{{ $r->value }}</dd>
                @endforeach
              </dl></div>
            </details>
          @endforeach
          <details class="rv-card" open>
            <summary><i class="fas fa-stream"></i>History ({{ count($d->timeline) }})</summary>
            <div class="rv-card-body">
              @if(count($d->timeline))
              <ul class="rv-tl">
                @foreach($d->timeline as $t)
                  <li class="{{ $t->type }}">
                    @if($t->type === 'created')<strong>Application submitted</strong>
                    @else Moved <strong>{{ $t->from ?: '—' }}</strong> → <strong>{{ $t->to }}</strong>@endif
                    <small>{{ $t->by ?? 'Salesforce' }} · {{ $t->at ? Carbon::parse($t->at)->format('d M Y H:i') : '' }} · {{ $t->source }}@if($t->type === 'decision' && $t->status !== 'sent') · {{ ['held' => 'waiting to be sent', 'failed' => 'not accepted', 'conflict' => 'not applied', 'cancelled' => 'taken back'][$t->status] ?? $t->status }}@endif</small>
                    @if(!empty($t->comment))<div class="rv-note mt-1">{{ $t->comment }}</div>@endif
                  </li>
                @endforeach
              </ul>
              @else<div class="text-muted small">No history yet.</div>@endif
            </div>
          </details>
        </div>

        <div class="col-lg-7 order-1 order-lg-2">
          <div class="rv-card rv-viewer" id="rvViewer">
            <div class="rv-card-head" style="cursor:default;"><i class="far fa-folder-open"></i>Documents ({{ $files->count() }})</div>
            @if($files->isEmpty())
              <div class="rv-stage"><div class="none"><i class="far fa-file fa-3x mb-2"></i><div><strong>No documents were uploaded with this application.</strong></div><div class="small">Ask the applicant to upload them (send a question), or reject if they are required.</div></div></div>
            @else
              <div class="rv-files" id="rvFiles">
                @foreach($files as $i => $f)
                  <div class="rv-file" data-i="{{ $i }}" title="{{ $f['title'] }}"><kbd>{{ $i + 1 }}</kbd><i class="far {{ $f['preview'] === 'pdf' ? 'fa-file-pdf' : ($f['preview'] === 'image' ? 'fa-file-image' : 'fa-file') }}"></i>{{ \Illuminate\Support\Str::limit($f['title'], 26) }}</div>
                @endforeach
              </div>
              <div class="rv-vtools">
                <span class="title" id="rvTitle"></span>
                <span class="text-muted" id="rvSub"></span>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="rvZoomOut" title="Zoom out (−)"><i class="fas fa-search-minus"></i></button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="rvZoomIn" title="Zoom in (+)"><i class="fas fa-search-plus"></i></button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="rvRotate" title="Rotate (R)"><i class="fas fa-redo"></i></button>
                <a class="btn btn-sm btn-outline-secondary" id="rvOpen" target="_blank" rel="noopener" title="Open in a new tab"><i class="fas fa-external-link-alt"></i></a>
                <a class="btn btn-sm btn-outline-secondary" id="rvDownload" title="Download"><i class="fas fa-download"></i></a>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="rvFull" title="Full screen (F)"><i class="fas fa-expand"></i></button>
              </div>
              <div class="rv-stage" id="rvStage"></div>
            @endif
          </div>
        </div>
      </div>

      <div class="rv-decide">
        @if($d->can_decide)
          <button class="btn btn-success" data-decide="approve">Approve<kbd>A</kbd></button>
          @if($a->application_stage === 'Application Received')<button class="btn btn-outline-primary" data-decide="review">Under review</button>@endif
          <button class="btn btn-outline-secondary" style="border-color:#7c3aed;color:#6d28d9;" data-decide="question">Ask a question<kbd style="background:#ede9fe">Q</kbd></button>
          <button class="btn btn-danger" data-decide="reject">Reject<kbd>R</kbd></button>
          <span class="hint">J / K next · previous application &nbsp; 1–9 documents</span>
        @else
          <span class="text-muted"><i class="fas fa-lock mr-1"></i>This application is at "{{ $a->application_stage }}", so it is past the review stage.</span>
          @if($q->next)<a href="{{ $go($q->next) }}" class="btn btn-outline-dark ml-auto">Next application <i class="fas fa-chevron-right ml-1"></i></a>@endif
        @endif
      </div>
    </div>
  </section>
</div>

<div class="rv-toast" id="rvToast"><span id="rvToastText"></span><a id="rvToastUndo">Undo</a></div>

<div class="modal fade" id="rvDecision" tabindex="-1" role="dialog"><div class="modal-dialog modal-dialog-centered" role="document"><div class="modal-content">
  <div class="modal-header"><h5 class="modal-title" id="rvDTitle"></h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
  <div class="modal-body">
    <div id="rvDLead" class="mb-2 text-muted small"></div>
    <div id="rvDWarn" class="alert alert-warning py-2 small" style="display:none;"></div>
    <div class="form-group" id="rvDReasonWrap" style="display:none;"><label class="font-weight-bold">Reason for rejecting <span class="text-danger">*</span></label>
      <select class="form-control" id="rvDReason"><option value="">Choose…</option>@foreach($d->reject_reasons as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
    <div class="form-group mb-1"><label class="font-weight-bold" id="rvDLabel">Comment</label>
      <div class="rv-phrases" id="rvDPhrases"></div>
      <textarea class="form-control" id="rvDComment" rows="4" maxlength="4000"></textarea>
      <small class="text-muted" id="rvDHelp"></small></div>
    <div id="rvDError" class="text-danger small mt-2" style="display:none;"></div>
    @if($q->next)<div class="custom-control custom-checkbox mt-3"><input type="checkbox" class="custom-control-input" id="rvGoNext" checked><label class="custom-control-label" for="rvGoNext">Go to the next application afterwards</label></div>@endif
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button><button type="button" class="btn" id="rvDSubmit">Save</button></div>
</div></div></div>

<div class="modal fade" id="rvHelp" tabindex="-1"><div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content">
  <div class="modal-header"><h6 class="modal-title">Keyboard shortcuts</h6><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
  <div class="modal-body small"><table class="table table-sm mb-0">
    @foreach([['J or →', 'Next application'], ['K or ←', 'Previous application'], ['1 – 9', 'Open that document'], ['[ and ]', 'Previous · next document'], ['+ / −', 'Zoom the document'], ['R', 'Reject'], ['A', 'Approve'], ['Q', 'Ask a question'], ['F', 'Document full screen'], ['?', 'This list']] as [$k, $t])<tr><td><kbd>{{ $k }}</kbd></td><td>{{ $t }}</td></tr>@endforeach
  </table></div>
</div></div></div>
@endsection

@push('scripts')
<script>
(function () {
  var RV = {
    files: @json($files),
    decideUrl: @json(url($base . '/' . $a->id . '/decision')),
    undoUrl: @json(url($base . '/undo')),
    nextUrl: @json($go($q->next)), prevUrl: @json($go($q->previous)), queueUrl: @json(url($base) . '?' . http_build_query($ctx + ['tile' => request('tile', 'todo')])),
    thisUrl: @json($go($a->id)), name: @json($a->applicant_name ?: $a->name),
    flags: @json(collect($d->flags)->whereIn('level', ['danger', 'warn'])->pluck('text')->values()),
    csrf: @json(csrf_token()), staff: @json($staff), writeback: @json($d->writeback)
  };
  var $ = window.jQuery, cur = -1, zoom = 100, rot = 0;
  var phrases = {
    question: ['Please upload a clear copy of your medical degree certificate.', 'Please upload your current medical registration or practising licence.', 'Please confirm your training post and supervising surgeon.', 'The documents are unreadable. Please upload them again.'],
    reject: ['Does not hold the required medical qualification.', 'Full licence not available.', 'Training post not confirmed.', 'The hospital is not accredited for this programme.', 'Duplicate application.']
  };

  // ── documents ──
  function show(i) {
    if (!RV.files.length) return;
    cur = Math.max(0, Math.min(RV.files.length - 1, i)); zoom = 100; rot = 0;
    var f = RV.files[cur], stage = document.getElementById('rvStage');
    document.querySelectorAll('.rv-file').forEach(function (e, k) { e.classList.toggle('active', k === cur); });
    document.getElementById('rvTitle').textContent = f.title + (f.ext ? '.' + f.ext : '');
    document.getElementById('rvSub').textContent = [f.size ? Math.max(1, Math.round(f.size / 1024)) + ' KB' : '', f.author, f.at].filter(Boolean).join(' · ');
    document.getElementById('rvOpen').href = f.url;
    document.getElementById('rvDownload').href = f.url + '?download=1';
    var img = f.preview === 'image';
    ['rvZoomIn', 'rvZoomOut', 'rvRotate'].forEach(function (id) { document.getElementById(id).style.display = img ? '' : 'none'; });
    stage.innerHTML = '';
    if (f.preview === 'pdf') { var fr = document.createElement('iframe'); fr.src = f.url + '#view=FitH'; fr.title = f.title; stage.appendChild(fr); }
    else if (img) { var im = document.createElement('img'); im.src = f.url; im.alt = f.title; im.id = 'rvImg'; im.style.width = '100%'; stage.appendChild(im); }
    else { stage.innerHTML = '<div class="none"><i class="far fa-file fa-3x mb-2"></i><div>This kind of file cannot be shown in the page.</div><a class="btn btn-light btn-sm mt-2" href="' + f.url + '?download=1"><i class="fas fa-download mr-1"></i>Download it</a></div>'; }
  }
  function applyImg() { var im = document.getElementById('rvImg'); if (im) { im.style.width = zoom + '%'; im.style.transform = 'rotate(' + rot + 'deg)'; } }
  document.querySelectorAll('.rv-file').forEach(function (e) { e.addEventListener('click', function () { show(+e.dataset.i); }); });
  var el = function (id) { return document.getElementById(id); };
  if (el('rvZoomIn')) {
    el('rvZoomIn').onclick = function () { zoom = Math.min(400, zoom + 25); applyImg(); };
    el('rvZoomOut').onclick = function () { zoom = Math.max(25, zoom - 25); applyImg(); };
    el('rvRotate').onclick = function () { rot = (rot + 90) % 360; applyImg(); };
    el('rvFull').onclick = function () { el('rvViewer').classList.toggle('full'); };
  }
  document.getElementById('rvOpenAll').onclick = function () { document.querySelectorAll('details.rv-card').forEach(function (d) { d.open = true; }); };
  document.getElementById('rvCloseAll').onclick = function () { document.querySelectorAll('details.rv-card').forEach(function (d) { d.open = false; }); };
  show(0);

  // ── deciding ──
  var decision = null;
  var cfg = {
    approve: { title: 'Approve this application', btn: 'btn-success', save: 'Approve', req: false, label: 'Comment (optional)', help: '' },
    review: { title: 'Mark as under review', btn: 'btn-primary', save: 'Save', req: false, label: 'Comment (optional)', help: '' },
    question: { title: 'Ask the applicant a question', btn: 'btn-primary', save: 'Send question', req: true, label: 'What do you need to know or see?', help: 'Written as a note on the application in Salesforce, so the applicant and the Secretariat can read it.' },
    reject: { title: 'Reject this application', btn: 'btn-danger', save: 'Reject', req: true, label: 'Why is it rejected?', help: 'Written as a note on the application in Salesforce. Be specific: the applicant and the Secretariat will read it.' }
  };
  function openDecision(kind) {
    if (!document.querySelector('[data-decide="' + kind + '"]')) return;
    decision = kind; var c = cfg[kind];
    $('#rvDTitle').text(c.title); $('#rvDLabel').text(c.label); $('#rvDHelp').text(c.help);
    $('#rvDLead').text(RV.name);
    $('#rvDReasonWrap').toggle(kind === 'reject'); $('#rvDReason').val('');
    $('#rvDComment').val(''); $('#rvDError').hide();
    var w = (kind === 'approve' && RV.flags.length) ? 'Before approving: ' + RV.flags.join(' ') : '';
    $('#rvDWarn').text(w).toggle(!!w);
    var p = $('#rvDPhrases').empty();
    (phrases[kind] || []).forEach(function (t) { $('<span class="rv-phrase"></span>').text(t).appendTo(p).on('click', function () { var v = $('#rvDComment').val(); $('#rvDComment').val(v ? v.replace(/\s*$/, ' ') + t : t).focus(); }); });
    $('#rvDSubmit').attr('class', 'btn ' + c.btn).text(c.save).prop('disabled', false);
    if ($('#rvGoNext').length) $('#rvGoNext').prop('checked', localStorage.getItem('rvGoNext') !== '0');
    $('#rvDecision').modal('show');
  }
  document.querySelectorAll('[data-decide]').forEach(function (b) { b.addEventListener('click', function () { openDecision(b.dataset.decide); }); });
  $('#rvDecision').on('shown.bs.modal', function () { $(decision === 'reject' ? '#rvDReason' : '#rvDComment').focus(); });
  $('#rvDSubmit').on('click', function () {
    var c = cfg[decision], comment = $('#rvDComment').val().trim(), reason = $('#rvDReason').val();
    var err = function (m) { $('#rvDError').text(m).show(); };
    if (decision === 'reject' && !reason) return err('Choose the reason for the rejection.');
    if (c.req && comment.length < 5) return err(decision === 'reject' ? 'Say why it is rejected.' : 'Say what the question is.');
    var goNext = $('#rvGoNext').length && $('#rvGoNext').is(':checked');
    if ($('#rvGoNext').length) localStorage.setItem('rvGoNext', goNext ? '1' : '0');
    var btn = $(this).prop('disabled', true).text('Saving…');
    fetch(RV.decideUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': RV.csrf, 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify({ decision: decision, reason: reason, comment: comment }) })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (x) {
        if (!x.ok) { btn.prop('disabled', false).text(c.save); return err((x.j && x.j.message) || 'It could not be saved.'); }
        var s = x.j.review.status, done = { approve: 'Approved', review: 'Marked under review', question: 'Question recorded', reject: 'Rejected' }[decision] + ': ' + RV.name;
        if (s === 'conflict' || s === 'failed') done = (x.j.review.error || 'It was not applied.');
        sessionStorage.setItem('rvToast', JSON.stringify({ text: done, review: s === 'held' || s === 'failed' ? x.j.review.id : null, back: RV.thisUrl, bad: s === 'conflict' || s === 'failed' }));
        location.href = goNext && RV.nextUrl && s !== 'conflict' ? RV.nextUrl : RV.thisUrl;
      }).catch(function () { btn.prop('disabled', false).text(c.save); err('The connection failed. Try again.'); });
  });

  // ── undo + the toast shown after a decision ──
  function undo(id, back) {
    fetch(RV.undoUrl + '/' + id, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': RV.csrf, 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json(); }).then(function (j) {
        sessionStorage.setItem('rvToast', JSON.stringify({ text: j.cancelled ? 'Taken back: ' + RV.name : 'It has already reached Salesforce and cannot be taken back here.', bad: !j.cancelled }));
        location.href = back || RV.thisUrl;
      });
  }
  if (el('rvUndo')) el('rvUndo').onclick = function () { undo(this.dataset.id); };
  var t = sessionStorage.getItem('rvToast');
  if (t) {
    sessionStorage.removeItem('rvToast'); t = JSON.parse(t);
    var box = el('rvToast'); el('rvToastText').textContent = t.text; box.style.display = 'flex'; if (t.bad) box.style.background = '#991b1b';
    var u = el('rvToastUndo'); if (t.review) { u.onclick = function () { undo(t.review, t.back); }; } else { u.style.display = 'none'; }
    setTimeout(function () { box.style.display = 'none'; }, 12000);
  }

  // ── keyboard ──
  document.addEventListener('keydown', function (e) {
    if (e.ctrlKey || e.metaKey || e.altKey) return;
    var tg = (e.target.tagName || '').toLowerCase();
    if (tg === 'input' || tg === 'textarea' || tg === 'select' || document.body.classList.contains('modal-open')) return;
    var k = e.key, go = function (u) { if (u) location.href = u; };
    if (k === 'j' || k === 'ArrowRight') go(RV.nextUrl); else if (k === 'k' || k === 'ArrowLeft') go(RV.prevUrl);
    else if (/^[1-9]$/.test(k) && RV.files[+k - 1]) show(+k - 1);
    else if (k === ']') show(cur + 1); else if (k === '[') show(cur - 1);
    else if (k === '+' || k === '=') { if (el('rvZoomIn')) el('rvZoomIn').click(); } else if (k === '-') { if (el('rvZoomOut')) el('rvZoomOut').click(); }
    else if (k === 'f') { if (el('rvFull')) el('rvFull').click(); }
    else if (k === 'a') openDecision('approve'); else if (k === 'q') openDecision('question'); else if (k === 'r') openDecision('reject');
    else if (k === '?') $('#rvHelp').modal('show');
    else if (k === 'Escape') el('rvViewer').classList.remove('full');
  });
})();
</script>
@endpush
