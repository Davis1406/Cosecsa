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
    $why = in_array($a->application_stage, ['Question', 'Rejected', 'Closed', 'Withdrawn by applicant'], true) || $notes->isNotEmpty();
    $files = collect($d->files)->map(fn ($f) => ['id' => $f->id, 'title' => $f->title, 'ext' => $f->extension, 'preview' => $f->preview, 'size' => $f->size, 'author' => $f->author, 'reply' => !empty($f->reply), 'at' => $f->at ? Carbon::parse($f->at)->format('d M Y') : null, 'url' => url($base . '/file/' . $f->id)])->values();
    $pending = $d->pending;
    $dec = ['approve' => 'Approved', 'review' => 'Marked as under review', 'question' => 'Question sent to the applicant', 'reject' => 'Rejected'];
@endphp
<div class="content-wrapper rv-page">
  <section class="content">
    <div class="container-fluid" style="padding-top:.4rem;">
      @include('_message')
      @include('review._style')

      {{-- where you are, and the decision: always on top --}}
      <div class="rv-top">
        <a href="{{ url($base) . '?' . http_build_query($ctx + ['tile' => request('tile', 'todo')]) }}" class="rv-btn neutral sm" title="Back to the list"><i class="fas fa-arrow-left"></i>View List</a>
        @if($q->position)<span class="rv-pos">{{ $q->position }} of {{ $q->total }}</span>@endif
        <a @if($go($q->previous)) href="{{ $go($q->previous) }}" @endif class="rv-btn neutral sm icon {{ $q->previous ? '' : 'disabled' }}" title="Previous (K)"><i class="fas fa-chevron-left"></i></a>
        <a @if($go($q->next)) href="{{ $go($q->next) }}" @endif class="rv-btn neutral sm {{ $q->next ? '' : 'disabled' }}" title="Next (J)">Next<i class="fas fa-chevron-right"></i></a>
        <span class="sp"></span>
        <span class="rv-split"></span>
        <form method="POST" action="{{ url($base . '/' . $a->id . '/refresh') }}" class="d-inline">@csrf
          @foreach($ctx as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
          <button class="rv-btn ghost sm icon" title="{{ $a->review_synced_at ? 'Read from Salesforce ' . Carbon::parse($a->review_synced_at)->diffForHumans() . '. Click to read it again.' : 'Not read from Salesforce yet' }}"><i class="fas fa-sync-alt"></i></button>
        </form>
        <button type="button" class="rv-btn ghost sm icon" data-toggle="modal" data-target="#rvHelp" title="Keyboard shortcuts"><i class="far fa-keyboard"></i></button>
        <button type="button" class="rv-btn ghost sm icon" id="rvTourBtn" title="Show me around"><i class="far fa-question-circle"></i></button>
      </div>
      @if($d->refreshed === false)<div class="rv-flag warn mb-3" style="display:flex;"><i class="fas fa-exclamation-triangle mt-1"></i><span>Salesforce could not be reached just now, so this is the last copy kept here.</span></div>@endif

      <div class="rv-head" id="rvHead">
        <div class="rv-head-top">
          <div class="rv-ico"><i class="fas fa-file-signature"></i></div>
          <div style="min-width:0;flex:1;">
            <div class="cap">Application · {{ $a->name }}</div>
            <h3>{{ $a->applicant_name ?: $a->name }}</h3>
          </div>
          <div class="d-flex align-items-center" style="gap:.4rem;"><span class="rv-pill {{ $pill }}">{{ $stage }}</span>@if($pending && $pending->status !== 'sent')<span class="rv-pill" title="The stage you set here">decided here</span>@endif</div>
        </div>
        {{-- The stage path with the decisions in it: the steps already reached are filled in COSECSA maroon (the current one deepest),
             Under review / Ask a question / Approve / Reject are buttons, the others only show where it stands. --}}
        @php
          $flow = ['Application Received', 'In the Approval Process', 'Question', 'Approved', 'Invoiced', 'Complete'];
          $pos = array_search($stage, $flow, true);
          if ($stage === 'Payment Verification Pending') $pos = 4;
          if ($pos === false) $pos = -1;                      // Rejected, Withdrawn, Closed ...
          $can = $d->can_decide; $canReview = $can && $a->application_stage === 'Application Received';
          $sc = fn ($i) => $pos < 0 ? '' : ($i < $pos ? 'reached' : ($i === $pos ? 'reached now' : ''));
          $ended = in_array($stage, ['Rejected', 'Withdrawn by applicant', 'Closed'], true);
        @endphp
        <ol class="rv-path rv-acts" aria-label="Stage and decision" data-tour="decide">
          <li class="rv-step {{ $sc(0) }}" title="Application Received"><span>@if($pos > 0)<i class="fas fa-check"></i>@endif Application Received</span></li>
          <li class="{{ $sc(1) }}"><button type="button" data-decide="review" title="{{ $canReview ? 'Mark as under review' : 'Only for an application that has just been received' }}" {{ $canReview ? '' : 'disabled' }}><i class="fas fa-hourglass-half"></i>Under review</button></li>
          <li class="{{ $sc(2) }}"><button type="button" data-decide="question" title="Ask the applicant a question (Q)" {{ $can ? '' : 'disabled' }}><i class="fas fa-question"></i>Ask a question</button></li>
          <li class="{{ $sc(3) }}"><button type="button" data-decide="approve" title="Approve (A)" {{ $can ? '' : 'disabled' }}><i class="fas fa-check"></i>Approve</button></li>
          <li class="rv-step {{ $sc(4) }}" title="Invoiced"><span>@if($pos > 4)<i class="fas fa-check"></i>@endif Invoiced</span></li>
          <li class="rv-step {{ $sc(5) }}" title="Complete"><span>Complete</span></li>
          @unless(in_array($stage, ['Invoiced', 'Complete'], true))
          <li class="{{ $ended ? 'reached now' : '' }}"><button type="button" data-decide="reject" title="{{ $ended ? $stage : 'Reject (R)' }}" {{ $can ? '' : 'disabled' }}><i class="fas fa-times"></i>{{ in_array($stage, ['Withdrawn by applicant', 'Closed'], true) ? $stage : 'Reject' }}</button></li>
          @endunless
        </ol>
        @unless($can)<div class="rv-decide locked"><i class="fas fa-lock"></i><span>At "{{ $a->application_stage }}": past the review stage, so there is nothing to decide here.</span></div>@endunless
        <div class="rv-meta">
          @if($a->programme_name)<span><i class="fas fa-graduation-cap"></i><strong>{{ $a->programme_name }}</strong></span>@endif
          @if($a->hospital_name)<span><i class="fas fa-hospital"></i><strong>{{ $a->hospital_name }}</strong></span>@endif
          @if($a->country)<span><i class="fas fa-globe-africa"></i>{{ $a->country }}</span>@endif
          @if($a->applicant_email)<span><i class="far fa-envelope"></i><a href="mailto:{{ $a->applicant_email }}">{{ $a->applicant_email }}</a></span>@endif
          @if($a->date_of_application)<span><i class="far fa-calendar"></i>Applied {{ Carbon::parse($a->date_of_application)->format('d M Y') }}@if($waited !== null && in_array($a->application_stage, ['Application Received', 'In the Approval Process', 'Question'])) <strong style="{{ $waited > 14 ? 'color:var(--rv-bad-fg)' : '' }}">({{ $waited }} days ago)</strong>@endif</span>@endif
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
        <div class="col-lg-4 order-2 order-lg-1" data-tour="details">
          @if($pending)
            <div class="rv-pending {{ $pending->status }}">
              <i class="fas {{ in_array($pending->status, ['failed', 'conflict']) ? 'fa-exclamation-circle text-danger' : 'fa-clock text-primary' }}"></i>
              <div style="flex:1;min-width:200px;">
                <strong>{{ $dec[$pending->decision] ?? $pending->decision }}</strong>
                by {{ $pending->user_name ?? 'you' }}, {{ Carbon::parse($pending->created_at)->diffForHumans() }}.
                @if($pending->status === 'held'){{ $d->writeback ? 'Waiting to be sent to Salesforce.' : ($staff ? 'Saved here; writing to Salesforce is switched off.' : 'Saved. The Secretariat confirms it in Salesforce.') }}
                @elseif($pending->status === 'failed')Salesforce did not accept it: {{ $pending->error }}
                @else{{ $pending->error }}@endif
                @if($pending->comment)<div class="rv-note">{{ $pending->comment }}</div>@endif
              </div>
              <button type="button" class="rv-btn neutral sm" id="rvUndo" data-id="{{ $pending->id }}"><i class="fas fa-undo"></i>Undo</button>
              @if($staff && $d->writeback)<form method="POST" action="{{ url($base . '/push/' . $pending->id) }}">@csrf<button class="rv-btn brand sm">Send now</button></form>@endif
            </div>
          @endif

          @if(!empty($d->reply->waiting))
            <div class="rv-replybar"><i class="fas fa-reply"></i><div><strong>The applicant has replied</strong>@if($d->reply->at) <span class="text-muted">· added {{ Carbon::parse($d->reply->at)->format('d M Y H:i') }}</span>@endif<div class="small">Their documents are marked <span class="rv-reply">Reply</span> in the list on the right, and their note is under the question below. Decide when you have looked at them.</div></div></div>
          @endif

          @if($why)
            <div class="rv-why {{ $a->application_stage === 'Question' ? 'question' : (in_array($a->application_stage, ['Rejected', 'Closed', 'Withdrawn by applicant']) ? 'rejected' : '') }}">
              <h6><i class="fas fa-question-circle mr-1"></i>@if($a->application_stage === 'Question')Why this is in question @elseif(in_array($a->application_stage, ['Rejected', 'Closed']))Why this was {{ strtolower($a->application_stage) }} @else Notes @endif</h6>
              @if(!empty($d->rejected_reason))<div><strong>Reason recorded in Salesforce:</strong> {{ $d->rejected_reason }}</div>@endif
              @forelse($notes as $n)
                <div class="rv-note"><small><strong>{{ $n->author ?? 'Secretariat' }}</strong>@if(!empty($n->reply)) <span class="rv-reply">Reply</span>@endif · {{ $n->at ? Carbon::parse($n->at)->format('d M Y H:i') : '' }}</small>{{ $n->text }}</div>
              @empty
                <div class="text-muted small mt-1">No note was written with this stage in Salesforce.</div>
              @endforelse
            </div>
          @endif

          @foreach($d->sections as $s)
            <div class="rv-card">
              <div class="rv-card-head" style="cursor:default;">{{ $s->title }}</div>
              <div class="rv-card-body"><dl class="rv-kv">
                @foreach($s->rows as $r)
                  <dt>{{ $r->label }}</dt><dd class="{{ $r->value === 'No' && str_contains($r->label, 'evidence') ? 'no' : '' }}">@if($r->label === 'Hospital')<strong>{{ $r->value }}</strong>@else{{ $r->value }}@endif</dd>
                @endforeach
              </dl></div>
            </div>
          @endforeach

          @if($staff)
            <details class="rv-card">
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
          @endif
        </div>

        <div class="col-lg-8 order-1 order-lg-2">
          <div class="rv-card" data-tour="docs">
            <div class="rv-card-head" style="cursor:default;"><i class="far fa-folder-open"></i>Documents ({{ $files->count() }})<span class="ml-auto text-muted font-weight-normal small">Click a document to open it</span></div>
            @if($files->isEmpty())
              <div class="rv-empty"><i class="far fa-file fa-3x mb-2"></i><div><strong>No documents were uploaded with this application.</strong></div><div class="small">Ask the applicant to upload them (send a question), or reject if they are required.</div></div>
            @else
              <div class="rv-grid" id="rvGrid">
                @foreach($files as $i => $f)
                  <div class="rv-thumb" data-i="{{ $i }}">
                    <div class="rv-tbox" data-kind="{{ $f['preview'] }}" data-id="{{ $f['id'] }}">
                      @if($f['preview'] === 'image')<img loading="lazy" src="{{ $f['url'] }}" alt="{{ $f['title'] }}">
                      @elseif($f['preview'] === 'pdf')<canvas class="pdfthumb" aria-label="{{ $f['title'] }}"></canvas>
                      @else<div class="big"><i class="far fa-file fa-4x"></i><span>{{ strtoupper($f['ext'] ?: 'file') }}</span></div>@endif
                      <div class="over"><span><i class="fas fa-search-plus mr-1"></i>Open</span></div>
                    </div>
                    <div class="rv-tcap"><span class="n">{{ $i + 1 }}</span><div class="t" title="{{ $f['title'] }}">{{ $f['title'] }}@if($f['reply']) <span class="rv-reply">Reply</span>@endif<small>{{ strtoupper($f['ext'] ?: '') }}{{ $f['size'] ? ' · ' . max(1, round($f['size'] / 1024)) . ' KB' : '' }}{{ $f['at'] ? ' · ' . $f['at'] : '' }}</small></div></div>
                  </div>
                @endforeach
              </div>
            @endif
          </div>

          @if(!empty($d->can_reply) && !empty($d->applicant_mail))
            @php $m = $d->applicant_mail; @endphp
            <details class="rv-card" id="rvMailBox" {{ ($a->application_stage === 'Question' && empty($m->history)) || $errors->any() || old('body') ? 'open' : '' }}>
              <summary><i class="far fa-envelope"></i>E-mail the question to the applicant @include('review._contact', ['c' => $m->summary, 'stage' => $a->application_stage, 'after' => true])</summary>
              <div class="rv-card-body">
                <form method="POST" action="{{ url($base . '/' . $a->id . '/message') }}" onsubmit="return confirm('Send this e-mail to {{ $m->draft->to }} now?');">@csrf
                  @foreach($ctx as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                  @if($m->draft->to)
                    <p class="small text-muted mb-2">Goes to <strong>{{ $m->draft->to }}</strong> in your name in the COSECSA e-mail design, with a copy to your own inbox and a blind copy to the admission mailbox. Their reply arrives in your inbox: add it under <em>Add the applicant's reply</em> below, and this list and the Country Representative's list will show it as replied. <strong>[Name]</strong> becomes the applicant's name.</p>
                    <div class="form-group mb-2"><label class="small font-weight-bold mb-1">Subject</label>
                      <input type="text" name="subject" class="form-control" maxlength="200" value="{{ old('subject', $m->draft->subject) }}" required></div>
                    <div class="form-group mb-2"><label class="small font-weight-bold mb-1">Message</label>
                      <textarea name="body" class="form-control" rows="11" maxlength="8000" required>{{ old('body', $m->draft->body) }}</textarea>
                      <div class="small text-muted mt-1">Text between <code>**</code> and <code>**</code> is sent in <strong>bold</strong>.</div></div>
                    <button class="rv-btn brand sm"><i class="far fa-paper-plane"></i>Send e-mail</button>
                  @else
                    <p class="small mb-0" style="color:var(--rv-bad-fg);">This application has no e-mail address for the applicant, so nothing can be sent from here.</p>
                  @endif
                </form>
                @if(!empty($m->history))
                  <hr class="my-3">
                  <div class="small font-weight-bold mb-1">Sent so far</div>
                  @foreach($m->history as $h)
                    <details class="small mb-1"><summary>{{ \Carbon\Carbon::parse($h->sent_at ?: $h->created_at)->format('d M Y H:i') }} · {{ $h->by ?? 'Secretariat' }} · to {{ $h->to_email }}@if($h->status !== 'sent') <span style="color:var(--rv-bad-fg);">· not sent</span>@endif</summary>
                      <div class="p-2 mt-1" style="background:#f7f7f9;border-radius:6px;white-space:pre-line;"><strong>{{ $h->subject }}</strong>{!! "\n" . preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', e($h->body)) !!}@if($h->error)<div style="color:var(--rv-bad-fg);">{{ $h->error }}</div>@endif</div></details>
                  @endforeach
                @endif
              </div>
            </details>
          @endif

          @if(!empty($d->can_reply))
            <details class="rv-card" id="rvReplyBox" {{ in_array($a->application_stage, ['Question']) ? 'open' : '' }}>
              <summary><i class="fas fa-reply"></i>Add the applicant's reply</summary>
              <div class="rv-card-body">
                <form method="POST" action="{{ url($base . '/' . $a->id . '/reply') }}" enctype="multipart/form-data">@csrf
                  @foreach($ctx as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                  <p class="small text-muted mb-2">When the applicant answers a question outside Salesforce (e-mail, WhatsApp), add what they sent. The Country Representative then sees this application at the top of their list, with your documents marked Reply. These stay in the MIS; nothing is sent to Salesforce or to the applicant.</p>
                  <div class="form-group mb-2"><label class="small font-weight-bold mb-1">Documents <span class="text-muted font-weight-normal">(up to 10 · PDF, image, Word or Excel · 20 MB each)</span></label>
                    <input type="file" name="files[]" multiple accept=".pdf,.jpg,.jpeg,.png,.gif,.webp,.doc,.docx,.xls,.xlsx,.txt" class="form-control-file"></div>
                  <div class="form-group mb-2"><label class="small font-weight-bold mb-1">Note <span class="text-muted font-weight-normal">(optional: what they said, when and how they sent it)</span></label>
                    <textarea name="note" class="form-control" rows="3" maxlength="4000" placeholder="e.g. Sent the licence by e-mail on 21 Dec, and confirmed the start date."></textarea></div>
                  <button class="rv-btn brand sm"><i class="fas fa-upload"></i>Add reply</button>
                </form>
              </div>
            </details>
          @endif
        </div>
      </div>
    </div>
  </section>
</div>

<div class="rv-toast" id="rvToast"><span id="rvToastText"></span><a id="rvToastUndo">Undo</a></div>

{{-- document popup --}}
<div class="modal fade" id="rvDoc" tabindex="-1" role="dialog" aria-label="Document"><div class="modal-dialog" role="document"><div class="modal-content">
  <div class="rv-vtools">
    <span class="title" id="rvTitle"></span>
    <span class="text-muted small" id="rvSub"></span>
    <span class="grp" id="rvImgTools">
      <button type="button" class="rv-btn neutral sm icon" id="rvZoomOut" title="Zoom out (−)"><i class="fas fa-search-minus"></i></button>
      <button type="button" class="rv-btn neutral sm icon" id="rvZoomIn" title="Zoom in (+)"><i class="fas fa-search-plus"></i></button>
      <button type="button" class="rv-btn neutral sm" id="rvFit" title="Switch between filling the width and showing the whole page (F)"><i class="fas fa-arrows-alt-h"></i><span>Fit width</span></button>
    </span>
    <span class="grp">
      <button type="button" class="rv-btn neutral sm icon" id="rvRotL" title="Rotate left (L)"><i class="fas fa-undo"></i></button>
      <button type="button" class="rv-btn neutral sm icon" id="rvRotR" title="Rotate right (R)"><i class="fas fa-redo"></i></button>
      <button type="button" class="rv-btn neutral sm" id="rvRotReset" title="Straighten again"><span class="rv-rot" id="rvRotLabel">0°</span></button>
    </span>
    <span class="grp">
      <a class="rv-btn neutral sm icon" id="rvOpen" target="_blank" rel="noopener" title="Open in a new tab"><i class="fas fa-external-link-alt"></i></a>
      <a class="rv-btn neutral sm icon" id="rvDownload" title="Download"><i class="fas fa-download"></i></a>
      <button type="button" class="rv-btn brand sm icon" data-dismiss="modal" title="Close (Esc)"><i class="fas fa-times"></i></button>
    </span>
  </div>
  <div class="rv-stage" id="rvStage"></div>
</div></div></div>

<div class="modal fade" id="rvDecision" tabindex="-1" role="dialog"><div class="modal-dialog modal-dialog-centered" role="document"><div class="modal-content" style="border-radius:.9rem;overflow:hidden;">
  <div class="rv-mh"><div class="ic" id="rvDIcon"><i class="fas"></i></div><div style="flex:1;"><h5 id="rvDTitle"></h5><div class="who" id="rvDLead"></div></div><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
  <div class="modal-body">
    <div id="rvDSummary" class="rv-sum"></div>
    <div id="rvDConfirm" class="rv-confirm-note" style="display:none;"><i class="fas fa-info-circle mt-1"></i><span id="rvDConfirmText"></span></div>
    <div id="rvDWarn" class="rv-flag warn mb-3" style="display:none;"></div>
    <div class="form-group" id="rvDReasonWrap" style="display:none;"><label class="font-weight-bold">Reason for rejecting <span class="text-danger">*</span></label>
      <select class="form-control" id="rvDReason"><option value="">Choose…</option>@foreach($d->reject_reasons as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
    <div class="form-group mb-1" id="rvDCommentWrap"><label class="font-weight-bold" id="rvDLabel">Comment</label>
      <div class="rv-phrases" id="rvDPhrases"></div>
      <textarea class="form-control" id="rvDComment" rows="4" maxlength="4000"></textarea>
      <small class="text-muted" id="rvDHelp"></small></div>
    <div id="rvDError" class="small mt-2" style="display:none;color:var(--rv-bad-fg);font-weight:700;"></div>
  </div>
  <div class="modal-footer"><button type="button" class="rv-btn neutral" data-dismiss="modal">Cancel</button><button type="button" class="rv-btn" id="rvDSubmit">Save</button></div>
</div></div></div>

<div class="modal fade" id="rvHelp" tabindex="-1"><div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content">
  <div class="modal-header"><h6 class="modal-title">Keyboard shortcuts</h6><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
  <div class="modal-body small"><table class="table table-sm mb-0">
    @foreach([['A / Q / R', 'Approve · ask a question · reject'], ['J or →', 'Next application'], ['K or ←', 'Previous application'], ['1 – 9', 'Open that document'], ['In a document:', ''], ['← →', 'Previous · next document'], ['R / L', 'Rotate right · left'], ['F', 'Fit the width · whole page (PDF)'], ['+ / −', 'Zoom'], ['Esc', 'Close']] as [$k, $t])<tr><td><kbd>{{ $k }}</kbd></td><td>{{ $t }}</td></tr>@endforeach
  </table></div>
</div></div></div>
@endsection

@push('scripts')
<script src="{{ asset('plugins/pdfjs/pdf.min.js') }}"></script>
<script>
(function () {
  var RV = {
    files: @json($files),
    decideUrl: @json(url($base . '/' . $a->id . '/decision')),
    undoUrl: @json(url($base . '/undo')),
    nextUrl: @json($go($q->next)), prevUrl: @json($go($q->previous)),
    thisUrl: @json($go($a->id)), listUrl: @json(url($base) . '?' . http_build_query($ctx + ['tile' => request('tile', 'todo')])), name: @json($a->applicant_name ?: $a->name),
    flags: @json(collect($d->flags)->whereIn('level', ['danger', 'warn'])->pluck('text')->values()),
    csrf: @json(csrf_token()), writeback: @json($d->writeback), stage: @json($a->application_stage),
    programme: @json($a->programme_name), country: @json($a->country)
  };
  var $ = window.jQuery, cur = -1, zoom = 1, fitMode = localStorage.getItem('rv.fit') === 'page' ? 'page' : 'width';
  var el = function (id) { return document.getElementById(id); };
  var phrases = {
    question: ['Please upload a clear copy of your medical degree certificate.', 'Please upload your current medical registration or practising licence.', 'Please confirm your training post and supervising surgeon.', 'The documents are unreadable. Please upload them again.'],
    reject: ['Does not hold the required medical qualification.', 'Full licence not available.', 'Training post not confirmed.', 'The hospital is not accredited for this programme.', 'Duplicate application.']
  };

  // ── rotation: kept per document (a scan that arrives sideways is straightened once and stays straight) ──
  function getRot(f) { return parseInt(localStorage.getItem('rv.rot.' + f.id) || '0', 10) || 0; }
  function setRot(f, r) { r = ((r % 360) + 360) % 360; if (r) localStorage.setItem('rv.rot.' + f.id, r); else localStorage.removeItem('rv.rot.' + f.id); return r; }

  // PDFs are drawn by PDF.js so that turning and zooming act on the pages themselves (the browser's own viewer cannot be turned).
  var pdfjs = window.pdfjsLib, docs = {};
  if (pdfjs) pdfjs.GlobalWorkerOptions.workerSrc = @json(asset('plugins/pdfjs/pdf.worker.min.js'));
  function loadPdf(url) { return docs[url] || (docs[url] = pdfjs.getDocument({ url: url, isEvalSupported: false }).promise); }
  // draw one page into a canvas so that it is `cssW` wide on the screen, turned by rot; returns the size it took
  function drawPage(page, canvas, rot, cssW, maxH) {
    var turn = ((page.rotate || 0) + rot) % 360, base = page.getViewport({ scale: 1, rotation: turn });
    var scale = cssW / base.width; if (maxH && base.height * scale > maxH) scale = maxH / base.height;
    var dpr = Math.min(window.devicePixelRatio || 1, 2), vp = page.getViewport({ scale: scale * dpr, rotation: turn });
    canvas.width = Math.floor(vp.width); canvas.height = Math.floor(vp.height);
    canvas.style.width = Math.floor(vp.width / dpr) + 'px'; canvas.style.height = Math.floor(vp.height / dpr) + 'px';
    return page.render({ canvasContext: canvas.getContext('2d'), viewport: vp }).promise;
  }

  // Scans arrive with wide white margins. Find the printed part of a page (as fractions of the page) so the view can zoom onto it.
  var boxes = {};
  function contentBox(page, rot, key) {
    if (boxes[key]) return Promise.resolve(boxes[key]);
    var turn = ((page.rotate || 0) + rot) % 360, base = page.getViewport({ scale: 1, rotation: turn }), vp = page.getViewport({ scale: 280 / base.width, rotation: turn });
    var c = document.createElement('canvas'); c.width = Math.max(1, Math.floor(vp.width)); c.height = Math.max(1, Math.floor(vp.height));
    var full = { x0: 0, y0: 0, w: 1, h: 1 };
    return page.render({ canvasContext: c.getContext('2d'), viewport: vp, background: '#ffffff' }).promise.then(function () {
      var w = c.width, h = c.height, d = c.getContext('2d').getImageData(0, 0, w, h).data, cols = new Array(w).fill(0), rows = new Array(h).fill(0);
      for (var y = 0; y < h; y++) for (var x = 0; x < w; x++) { var i = (y * w + x) * 4; if (d[i] < 225 || d[i + 1] < 225 || d[i + 2] < 225) { cols[x]++; rows[y]++; } }
      var first = function (a) { for (var i = 0; i < a.length; i++) if (a[i] >= 2) return i; return -1; }, last = function (a) { for (var i = a.length - 1; i >= 0; i--) if (a[i] >= 2) return i; return -1; };
      var x0 = first(cols), x1 = last(cols), y0 = first(rows), y1 = last(rows);
      if (x0 < 0 || y0 < 0) return (boxes[key] = full);
      var px = 0.03, py = 0.02, fx0 = Math.max(0, x0 / w - px), fx1 = Math.min(1, (x1 + 1) / w + px), fy0 = Math.max(0, y0 / h - py), fy1 = Math.min(1, (y1 + 1) / h + py);
      // nothing worth cutting, or an implausibly small scrap (a stamp on a blank page): show the whole page
      if (fx1 - fx0 > 0.9 || fx1 - fx0 < 0.2 || fy1 - fy0 < 0.12) return (boxes[key] = full);
      return (boxes[key] = { x0: fx0, y0: fy0, w: fx1 - fx0, h: fy1 - fy0 });
    }).catch(function () { return full; });
  }
  // draw only the printed part of a page, F css pixels being the width of the whole page
  function drawRegion(page, canvas, rot, F, box) {
    var turn = ((page.rotate || 0) + rot) % 360, base = page.getViewport({ scale: 1, rotation: turn }), aspect = base.height / base.width;
    var visW = box.w * F, visH = box.h * F * aspect, dpr = Math.min(window.devicePixelRatio || 1, 2);
    if (visW * visH * dpr * dpr > 16e6) dpr = Math.sqrt(16e6 / (visW * visH));
    var vp = page.getViewport({ scale: (F / base.width) * dpr, rotation: turn });
    canvas.width = Math.max(1, Math.floor(visW * dpr)); canvas.height = Math.max(1, Math.floor(visH * dpr));
    canvas.style.width = Math.floor(visW) + 'px'; canvas.style.height = Math.floor(visH) + 'px';
    return page.render({ canvasContext: canvas.getContext('2d'), viewport: vp, transform: [1, 0, 0, 1, -box.x0 * vp.width, -box.y0 * vp.height], background: '#ffffff' }).promise;
  }

  // Put an element (an image) centred in a box, turned by rot degrees. For a quarter turn its width and height swap so it fills the box.
  function place(node, box, rot) {
    var w = box.clientWidth, h = box.clientHeight, side = rot % 180 !== 0;
    node.style.width = (side ? h : w) + 'px'; node.style.height = (side ? w : h) + 'px';
    node.style.transform = 'translate(-50%,-50%) rotate(' + rot + 'deg)';
  }
  function thumbs() {
    document.querySelectorAll('.rv-tbox[data-kind]').forEach(function (box) {
      var f = RV.files.find(function (x) { return String(x.id) === box.dataset.id; }); if (!f) return;
      if (f.preview === 'image') {
        var im = box.querySelector('img'); if (!im) return;
        var go = function () { place(im, box, getRot(f)); im.style.objectFit = 'contain'; }; go(); if (!im.dataset.bound) { im.dataset.bound = 1; im.addEventListener('load', go); }
      } else if (f.preview === 'pdf' && pdfjs) {
        var cv = box.querySelector('canvas'); if (!cv) return;
        loadPdf(f.url).then(function (doc) { return doc.getPage(1); }).then(function (page) {
          var rot = getRot(f), turn = ((page.rotate || 0) + rot) % 360, vp = page.getViewport({ scale: 1, rotation: turn });
          var w = Math.min(box.clientWidth, (box.clientHeight / vp.height) * vp.width);
          return drawPage(page, cv, rot, w, box.clientHeight);
        }).catch(function () { box.innerHTML = '<div class="big"><i class="far fa-file-pdf fa-4x"></i><span>PDF</span></div><div class="over"><span><i class="fas fa-search-plus mr-1"></i>Open</span></div>'; });
      }
    });
  }

  // ── the popup ──
  var token = 0;
  function fitLabel() { var b = el('rvFit'); b.querySelector('span').textContent = fitMode === 'width' ? 'Fit width' : 'Whole page'; b.querySelector('i').className = 'fas ' + (fitMode === 'width' ? 'fa-arrows-alt-h' : 'fa-expand'); }
  function paint() {
    var f = RV.files[cur], stage = el('rvStage'), rot = getRot(f), my = ++token;
    stage.innerHTML = '';
    el('rvTitle').textContent = (cur + 1) + '/' + RV.files.length + '  ' + f.title + (f.ext ? '.' + f.ext : '');
    el('rvSub').textContent = [f.size ? Math.max(1, Math.round(f.size / 1024)) + ' KB' : '', f.author, f.at].filter(Boolean).join(' · ');
    el('rvOpen').href = f.url; el('rvDownload').href = f.url + '?download=1';
    el('rvRotLabel').textContent = rot + '°';
    el('rvFit').style.display = f.preview === 'pdf' ? '' : 'none'; fitLabel();
    el('rvImgTools').style.display = f.preview === 'download' ? 'none' : '';
    ['rvRotL', 'rvRotR', 'rvRotReset'].forEach(function (id) { el(id).style.display = f.preview === 'download' ? 'none' : ''; });
    if (f.preview === 'pdf' && pdfjs) {
      var holder = document.createElement('div'); holder.className = 'rv-pages'; stage.appendChild(holder);
      loadPdf(f.url).then(function (doc) {
        if (my !== token) return;
        // every page is zoomed onto its printed part: that fills the width of the window ("Fit width"), or the whole
        // printed part is kept on screen ("Whole page"); the zoom buttons then act on top of that
        var stageW = stage.clientWidth - 34, stageH = stage.clientHeight - 28, chain = Promise.resolve();
        for (var n = 1; n <= doc.numPages; n++) (function (n) {
          var cv = document.createElement('canvas'); cv.className = 'rv-page-c'; holder.appendChild(cv);
          chain = chain.then(function () {
            if (my !== token) return;
            return doc.getPage(n).then(function (pg) {
              return contentBox(pg, rot, f.id + ':' + rot + ':' + n).then(function (box) {
                if (my !== token) return;
                var base = pg.getViewport({ scale: 1, rotation: ((pg.rotate || 0) + rot) % 360 }), aspect = base.height / base.width;
                var F = Math.min(stageW / box.w, stageW * 2.4);
                if (fitMode === 'page') F = Math.min(F, stageH / (box.h * aspect));
                F = Math.max(80, F * zoom);
                return drawRegion(pg, cv, rot, F, box);
              });
            });
          });
        })(n);
        return chain;
      }).catch(function () { if (my === token) { stage.innerHTML = ''; var fr = document.createElement('iframe'); fr.src = f.url + '#view=FitH'; fr.className = 'rv-fallback'; stage.appendChild(fr); } });
    } else if (f.preview === 'pdf') {
      var fr2 = document.createElement('iframe'); fr2.src = f.url + '#view=FitH'; fr2.className = 'rv-fallback'; stage.appendChild(fr2);
    } else if (f.preview === 'image') {
      var wrap = document.createElement('div'); wrap.className = 'rv-imgwrap'; var im2 = document.createElement('img'); im2.alt = f.title; wrap.appendChild(im2); stage.appendChild(wrap);
      im2.onload = function () { sizeImg(im2, wrap, rot); }; im2.src = f.url;
    } else {
      stage.innerHTML = '<div class="none"><i class="far fa-file fa-3x mb-2"></i><div>This kind of file cannot be shown in the page.</div><a class="btn btn-light btn-sm mt-2" href="' + f.url + '?download=1"><i class="fas fa-download mr-1"></i>Download it</a></div>';
    }
    if (RV.files.length > 1) {
      stage.insertAdjacentHTML('beforeend', '<button class="arrow l" id="rvPrevDoc" title="Previous document"><i class="fas fa-chevron-left"></i></button><button class="arrow r" id="rvNextDoc" title="Next document"><i class="fas fa-chevron-right"></i></button>');
      el('rvPrevDoc').onclick = function () { open(cur - 1); }; el('rvNextDoc').onclick = function () { open(cur + 1); };
    }
  }
  // fit the picture (as turned) inside the stage, times the zoom; the wrapper takes the turned size so scrolling covers all of it
  function sizeImg(im, wrap, rot) {
    var stage = el('rvStage'), side = rot % 180 !== 0, nw = im.naturalWidth, nh = im.naturalHeight;
    var rw = side ? nh : nw, rh = side ? nw : nh;
    var fit = Math.min((stage.clientWidth - 28) / rw, (stage.clientHeight - 28) / rh);
    var s = Math.max(0.02, fit * zoom);
    im.style.width = (nw * s) + 'px'; im.style.height = (nh * s) + 'px';
    im.style.transform = 'translate(-50%,-50%) rotate(' + rot + 'deg)';
    wrap.style.width = (rw * s) + 'px'; wrap.style.height = (rh * s) + 'px';
  }
  function relayout() {
    if (cur < 0) return; var f = RV.files[cur], stage = el('rvStage');
    if (f.preview === 'pdf') { paint(); }
    else if (f.preview === 'image') { var im = stage.querySelector('img'); if (im && im.naturalWidth) sizeImg(im, im.parentNode, getRot(f)); }
  }
  function open(i) {
    if (!RV.files.length) return; cur = (i + RV.files.length) % RV.files.length; zoom = 1;
    if (!$('#rvDoc').hasClass('show')) { $('#rvDoc').modal('show'); $('#rvDoc').one('shown.bs.modal', paint); } else paint();
  }
  function rotate(d) { var f = RV.files[cur]; setRot(f, getRot(f) + d); relayout(); el('rvRotLabel').textContent = getRot(f) + '°'; thumbs(); }
  el('rvRotR') && (el('rvRotR').onclick = function () { rotate(90); });
  el('rvRotL') && (el('rvRotL').onclick = function () { rotate(-90); });
  el('rvRotReset') && (el('rvRotReset').onclick = function () { var f = RV.files[cur]; setRot(f, 0); relayout(); el('rvRotLabel').textContent = '0°'; thumbs(); });
  el('rvFit').onclick = function () { fitMode = fitMode === 'width' ? 'page' : 'width'; localStorage.setItem('rv.fit', fitMode); zoom = 1; fitLabel(); relayout(); };
  el('rvZoomIn') && (el('rvZoomIn').onclick = function () { zoom = Math.min(5, zoom * 1.25); relayout(); });
  el('rvZoomOut') && (el('rvZoomOut').onclick = function () { zoom = Math.max(0.3, zoom / 1.25); relayout(); });
  $('#rvDoc').on('hidden.bs.modal', function () { token++; el('rvStage').innerHTML = ''; cur = -1; });
  var rt; window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(relayout, 200); });
  document.querySelectorAll('.rv-thumb').forEach(function (t) { t.addEventListener('click', function () { open(+t.dataset.i); }); });
  thumbs();

  // ── deciding ──
  var decision = null;
  var cfg = {
    approve: { icon: 'fa-check', title: 'Approve this application?', btn: 'success', save: 'Yes, approve', req: false, to: 'Approved', label: 'Comment (optional)', help: '', rows: 2 },
    review: { icon: 'fa-hourglass-half', title: 'Mark as under review?', btn: 'blue', save: 'Yes, mark it', req: false, to: 'In the Approval Process', label: 'Comment (optional)', help: '', rows: 2 },
    question: { icon: 'fa-question', title: 'Ask the applicant a question', btn: 'ask', save: 'Send question', req: true, to: 'Question', label: 'What do you need to know or see?', help: 'Written as a note on the application in Salesforce, so the applicant and the Secretariat can read it.', rows: 4 },
    reject: { icon: 'fa-times', title: 'Reject this application?', btn: 'danger', save: 'Yes, reject', req: true, to: 'Rejected', label: 'Why is it rejected?', help: 'Written as a note on the application in Salesforce. Be specific: the applicant and the Secretariat will read it.', rows: 4 }
  };
  function esc(t) { return $('<div>').text(t == null ? '' : t).html(); }
  function openDecision(kind) {
    var bt = document.querySelector('[data-decide="' + kind + '"]'); if (!bt || bt.disabled) return;
    decision = kind; var c = cfg[kind];
    $('#rvDIcon').attr('class', 'ic ' + kind).find('i').attr('class', 'fas ' + c.icon);
    $('#rvDTitle').text(c.title); $('#rvDLabel').text(c.label); $('#rvDHelp').text(c.help); $('#rvDLead').text('Please confirm');
    $('#rvDSummary').html('<div><span>Applicant</span><strong>' + esc(RV.name) + '</strong></div>' + (RV.programme ? '<div><span>Programme</span><span>' + esc(RV.programme) + '</span></div>' : '') +
      (RV.country ? '<div><span>Country</span><span>' + esc(RV.country) + '</span></div>' : '') + '<div><span>Stage</span><span>' + esc(RV.stage) + ' &rarr; <strong>' + esc(c.to) + '</strong></span></div>');
    $('#rvDConfirmText').text(RV.writeback ? 'This is sent to Salesforce straight away and the application moves to "' + c.to + '".' : 'This is saved here. The Secretariat then moves the application to "' + c.to + '" in Salesforce.');
    $('#rvDConfirm').show();
    $('#rvDReasonWrap').toggle(kind === 'reject'); $('#rvDReason').val('');
    $('#rvDComment').val('').attr('rows', c.rows); $('#rvDError').hide();
    var w = (kind === 'approve' && RV.flags.length) ? 'Still open: ' + RV.flags.join(' ') : '';
    $('#rvDWarn').text(w).toggle(!!w);
    var p = $('#rvDPhrases').empty();
    (phrases[kind] || []).forEach(function (t) { $('<span class="rv-phrase"></span>').text(t).appendTo(p).on('click', function () { var v = $('#rvDComment').val(); $('#rvDComment').val(v ? v.replace(/\s*$/, ' ') + t : t).focus(); }); });
    $('#rvDSubmit').attr('class', 'rv-btn ' + c.btn).text(c.save).prop('disabled', false);
    $('#rvDecision').modal('show');
  }
  document.querySelectorAll('[data-decide]').forEach(function (b) { b.addEventListener('click', function () { openDecision(b.dataset.decide); }); });
  $('#rvDecision').on('shown.bs.modal', function () { if (decision === 'reject') $('#rvDReason').focus(); else if (decision === 'question') $('#rvDComment').focus(); else $('#rvDSubmit').focus(); });
  $('#rvDSubmit').on('click', function () {
    var c = cfg[decision], comment = $('#rvDComment').val().trim(), reason = $('#rvDReason').val();
    var err = function (m) { $('#rvDError').text(m).show(); };
    if (decision === 'reject' && !reason) return err('Choose the reason for the rejection.');
    if (c.req && comment.length < 5) return err(decision === 'reject' ? 'Say why it is rejected.' : 'Say what the question is.');
    var btn = $(this).prop('disabled', true).text('Saving…');
    fetch(RV.decideUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': RV.csrf, 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify({ decision: decision, reason: reason, comment: comment }) })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (x) {
        if (!x.ok) { btn.prop('disabled', false).text(c.save); return err((x.j && x.j.message) || 'It could not be saved.'); }
        var s = x.j.review.status, done = { approve: 'Approved', review: 'Marked under review', question: 'Question recorded', reject: 'Rejected' }[decision] + ': ' + RV.name;
        if (s === 'conflict' || s === 'failed') done = (x.j.review.error || 'It was not applied.');
        sessionStorage.setItem('rvToast', JSON.stringify({ text: done, review: s === 'held' || s === 'failed' ? x.j.review.id : null, back: RV.thisUrl, name: RV.name, undoUrl: RV.undoUrl, csrf: RV.csrf, bad: s === 'conflict' || s === 'failed' }));
        // back to the list of applications; one that could not be applied stays open so the reason can be read
        location.href = s === 'conflict' ? RV.thisUrl : RV.listUrl;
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
    if (tg === 'input' || tg === 'textarea' || tg === 'select') return;
    var k = e.key.toLowerCase(), go = function (u) { if (u) location.href = u; };
    if ($('#rvDoc').hasClass('show')) {   // inside a document
      if (k === 'arrowright' || k === ']') open(cur + 1); else if (k === 'arrowleft' || k === '[') open(cur - 1);
      else if (k === 'r') rotate(90); else if (k === 'l') rotate(-90);
      else if (k === 'f') el('rvFit').click(); else if (k === '+' || k === '=') el('rvZoomIn').click(); else if (k === '-') el('rvZoomOut').click();
      return;
    }
    if (document.body.classList.contains('modal-open')) return;
    if (k === 'j' || k === 'arrowright') go(RV.nextUrl); else if (k === 'k' || k === 'arrowleft') go(RV.prevUrl);
    else if (/^[1-9]$/.test(k) && RV.files[+k - 1]) open(+k - 1);
    else if (k === 'a') openDecision('approve'); else if (k === 'q') openDecision('question'); else if (k === 'r') openDecision('reject');
    else if (k === '?') $('#rvHelp').modal('show');
  });
})();
</script>
@include('review._tour', ['page' => 'show', 'staff' => $staff])
@endpush
