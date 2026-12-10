{{-- Certify a transcript: drag the "Certified True Copy of the Original" stamp (with the date written in) onto the transcript, keep the copy, download it or share it with Country Representatives. --}}
@extends('layout.app')

@php
  // a certified transcript by default; a document passes its own addresses and wording
  $heading = $heading ?? 'Certify transcript';
  $subtitle = $subtitle ?? 'Drag the stamp to where it should go, set the date, then certify. The certified copy is kept as it is.';
  $backUrl = $backUrl ?? url('admin/transcripts/edit/'.$userId);
  $backLabel = $backLabel ?? 'Back to transcript';
  $pdfUrl = $pdfUrl ?? url('admin/transcripts/pdf/'.$userId);
  $makeUrl = $makeUrl ?? url('admin/transcripts/certify/'.$userId);
  $listUrl = $listUrl ?? url('admin/transcripts/certify/'.$userId.'/list');
  $stampUrl = url('admin/transcripts/certify/'.$userId.'/stamp');
@endphp

@section('content')
<div class="content-wrapper">
  <section class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-7">
          <h1 class="mb-0" style="font-size:1.35rem;">{{ $heading }}</h1>
          <p class="text-muted mb-0" style="font-size:.85rem;">{{ $name }}. {{ $subtitle }}</p>
        </div>
        <div class="col-sm-5 text-right">
          <a href="{{ $backUrl }}" class="btn btn-cosecsa-dark"><i class="fas fa-arrow-left mr-1"></i> {{ $backLabel }}</a>
        </div>
      </div>
    </div>
  </section>

  <div class="col-md-12">@include('_message')</div>
  <div class="col-md-12" id="cvMsg" role="status"></div>

  <section class="content">
    <div class="container-fluid">
      <div class="row">
        <div class="col-xl-8 mb-3">
          <div class="card mb-0">
            <div class="card-body p-2" style="background:#e9ecef;">
              <div id="cvLoading" class="text-center text-muted py-5"><i class="fas fa-spinner fa-spin mr-1"></i> Loading the transcript…</div>
              <div id="cvStage" class="mx-auto" style="position:relative; width:fit-content; max-width:100%; touch-action:pan-y;">
                <div id="cvPages"></div>
                <img id="cvStamp" alt="Certified True Copy stamp" draggable="false" style="display:none; position:absolute; cursor:grab; touch-action:none; user-select:none; filter:drop-shadow(0 0 1px rgba(0,0,0,.25)); outline:2px dashed rgba(160,38,38,.55); outline-offset:2px; z-index:5;">
              </div>
            </div>
          </div>
        </div>

        <div class="col-xl-4">
          <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">Stamp</h3></div>
            <div class="card-body">
              <div class="form-group mb-2">
                <label class="small mb-1" for="cvDate">Date</label>
                <div class="d-flex" style="gap:.4rem;">
                  <input type="date" id="cvDate" class="form-control form-control-sm" style="max-width:160px;">
                  <select id="cvFormat" class="form-control form-control-sm" aria-label="How the date is written">
                    <option value="num">10/12/2026</option><option value="short">10 Dec 2026</option><option value="long">10 December 2026</option>
                  </select>
                </div>
                <div class="small text-muted mt-1">Written on the stamp as <strong id="cvDateText"></strong></div>
              </div>
              <div class="form-group mb-2">
                <label class="small mb-1" for="cvSize">Size</label>
                <input type="range" id="cvSize" class="custom-range" min="16" max="50" value="30">
              </div>
              <p class="small text-muted mb-2" id="cvWhere"></p>
              @if($canManage)
                <button type="button" class="btn btn-cosecsa btn-block" id="cvCertify" disabled><i class="fas fa-stamp mr-1"></i> Certify and save</button>
              @else
                <div class="alert alert-light border small mb-0">You can look at the certified copies, but certifying needs the manage permission for transcripts.</div>
              @endif
              <div id="cvDone" class="alert alert-success mt-3 mb-0 d-none">
                <div class="font-weight-bold mb-2"><i class="fas fa-check-circle mr-1"></i> The certified copy is saved.</div>
                <a href="#" target="_blank" class="btn btn-sm btn-cosecsa-dark" id="cvDoneView"><i class="fas fa-eye mr-1"></i> View</a>
                <a href="#" download class="btn btn-sm btn-cosecsa-yellow" id="cvDoneDownload"><i class="fas fa-download mr-1"></i> Download</a>
                <button type="button" class="btn btn-sm btn-cosecsa" id="cvDoneShare"><i class="fas fa-share-alt mr-1"></i> Share with Country Co-ordinators</button>
              </div>
            </div>
          </div>

          <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">Certified copies</h3></div>
            <div class="card-body p-0" id="cvList"></div>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>

{{-- Share with Country Representatives --}}
<div class="modal fade" id="cvShareModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
  <div class="modal-header"><h5 class="modal-title"><i class="fas fa-share-alt mr-1"></i> Share with Country Co-ordinators</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
  <div class="modal-body">
    <p class="small text-muted mb-2">They see it under Certified Documents in their menu, where they can view and download it.</p>
    <div class="d-flex flex-wrap align-items-center mb-2" style="gap:.5rem;">
      <input type="search" id="cvRepSearch" class="form-control form-control-sm" style="max-width:260px;" placeholder="Search name or country" autocomplete="off">
      <button type="button" class="btn btn-sm btn-outline-secondary" id="cvRepAll">Tick everyone shown</button>
      <button type="button" class="btn btn-sm btn-link" id="cvRepNone">Clear</button>
      <span class="small text-muted ml-auto" id="cvRepCount"></span>
    </div>
    <div class="custom-control custom-checkbox mb-2">
      <input type="checkbox" class="custom-control-input" id="cvRepAllStaff"><label class="custom-control-label small" for="cvRepAllStaff">Also show other staff (for someone whose title is not set as Country Co-ordinator in Profile Settings)</label>
    </div>
    <div id="cvReps" style="max-height:320px; overflow:auto; border:1px solid #dee2e6; border-radius:4px;"></div>
    <div class="form-group mt-2 mb-0">
      <label class="small mb-1" for="cvNote">Note (optional)</label>
      <input type="text" id="cvNote" class="form-control form-control-sm" maxlength="300" placeholder="For example: for the licensing file">
    </div>
    <div id="cvShareResult" class="small mt-2"></div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-sm btn-light" data-dismiss="modal">Close</button><button type="button" class="btn btn-sm btn-cosecsa" id="cvShareGo" disabled>Share</button></div>
</div></div></div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.min.js"></script>
<script>
$(function () {
  var userId = {{ (int) $userId }}, canManage = @json($canManage), token = @json(csrf_token());
  var urls = { pdf: @json($pdfUrl), stamp: @json($stampUrl), make: @json($makeUrl),
    list: @json($listUrl), file: @json(url('admin/transcripts/certified')), reps: @json(url('admin/transcripts/certify/recipients')) };
  var RATIO = 455 / 1003, esc = function (t) { return $('<div>').text(t == null ? '' : t).html(); };
  var stamp = document.getElementById('cvStamp'), stage = document.getElementById('cvStage'), pages = [], lastId = null, shareFor = null, reps = null;

  function say(text, kind) { $('#cvMsg').html('<div class="alert alert-' + kind + ' alert-dismissible py-2">' + esc(text) + '<button type="button" class="close" data-dismiss="alert">&times;</button></div>'); window.scrollTo({ top: 0, behavior: 'smooth' }); }
  function why(x) { return (x.responseJSON && x.responseJSON.message) || 'That did not work. Please try again.'; }

  // ── the date as written on the stamp ──
  var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
  function dateText() {
    var v = $('#cvDate').val(); if (!v) return '';
    var p = v.split('-'), d = +p[2], m = +p[1] - 1, y = p[0], f = $('#cvFormat').val();
    if (f === 'short') return d + ' ' + MONTHS[m].slice(0, 3) + ' ' + y;
    if (f === 'long') return d + ' ' + MONTHS[m] + ' ' + y;
    return ('0' + d).slice(-2) + '/' + ('0' + (m + 1)).slice(-2) + '/' + y;
  }
  var timer = null;
  function showStamp() {
    var t = dateText(); $('#cvDateText').text(t || '…');
    clearTimeout(timer);
    timer = setTimeout(function () { if (t) stamp.src = urls.stamp + '?date=' + encodeURIComponent(t); }, 250);
    ready();
  }
  (function () { var n = new Date(); $('#cvDate').val(n.getFullYear() + '-' + ('0' + (n.getMonth() + 1)).slice(-2) + '-' + ('0' + n.getDate()).slice(-2)); })();
  $('#cvDate, #cvFormat').on('input change', showStamp);

  // ── the transcript pages (the PDF as it will be certified) ──
  function ready() { $('#cvCertify').prop('disabled', !(pages.length && dateText() && stamp.style.display !== 'none')); }
  function pageWidth() { return pages.length ? pages[0].el.getBoundingClientRect().width : 0; }
  function sizeStamp() { var w = pageWidth() * (+$('#cvSize').val() / 100); stamp.style.width = w + 'px'; stamp.style.height = (w * RATIO) + 'px'; }
  function place(page, x, y) {   // x, y as shares of the page
    var st = stage.getBoundingClientRect(), pr = pages[page].el.getBoundingClientRect();
    stamp.style.left = (pr.left - st.left + x * pr.width) + 'px'; stamp.style.top = (pr.top - st.top + y * pr.height) + 'px';
  }
  function where() {   // the page under the middle of the stamp, and the stamp's place on it
    var st = stage.getBoundingClientRect(), s = stamp.getBoundingClientRect(), cx = s.left + s.width / 2, cy = s.top + s.height / 2, best = 0, gap = 1e9;
    pages.forEach(function (p, i) { var r = p.el.getBoundingClientRect(), d = cy < r.top ? r.top - cy : cy > r.bottom ? cy - r.bottom : 0; if (d < gap) { gap = d; best = i; } });
    var r = pages[best].el.getBoundingClientRect(), w = s.width / r.width;
    return { page: best + 1, x: Math.min(Math.max(0, (s.left - r.left) / r.width), 1 - w), y: Math.min(Math.max(0, (s.top - r.top) / r.height), 1 - (s.height / r.height)), width: w };
  }
  function describe() { if (!pages.length) return; var w = where(); $('#cvWhere').text('Page ' + w.page + ' of ' + pages.length + '. Drag the stamp to move it.'); }

  pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.worker.min.js';
  pdfjsLib.getDocument({ url: urls.pdf, withCredentials: true }).promise.then(function (pdf) {
    var avail = Math.min(760, $('#cvStage').parent().width() - 8), chain = Promise.resolve();
    for (var n = 1; n <= pdf.numPages; n++) (function (n) {
      chain = chain.then(function () { return pdf.getPage(n); }).then(function (page) {
        var base = page.getViewport({ scale: 1 }), scale = avail / base.width, vp = page.getViewport({ scale: scale * (window.devicePixelRatio || 1) });
        var wrap = document.createElement('div'); wrap.className = 'cv-page'; wrap.style.cssText = 'position:relative; width:' + avail + 'px; height:' + (base.height * scale) + 'px; margin:0 auto 12px; background:#fff; box-shadow:0 1px 4px rgba(0,0,0,.25);';
        var canvas = document.createElement('canvas'); canvas.width = vp.width; canvas.height = vp.height; canvas.style.cssText = 'width:100%; height:100%; display:block;';
        wrap.appendChild(canvas); document.getElementById('cvPages').appendChild(wrap); pages.push({ el: wrap });
        return page.render({ canvasContext: canvas.getContext('2d'), viewport: vp }).promise;
      });
    })(n);
    return chain;
  }).then(function () {
    $('#cvLoading').remove(); sizeStamp(); stamp.style.display = 'block';
    // to start with: the last page, bottom right, where a signature goes
    var last = pages.length - 1; place(last, 0.55, Math.min(0.9, 0.72)); describe(); showStamp();
  }).catch(function () { $('#cvLoading').html('<span class="text-danger">The transcript could not be shown. Reload the page.</span>'); });

  // ── moving the stamp ──
  var drag = null;
  stamp.addEventListener('pointerdown', function (e) { drag = { x: e.clientX, y: e.clientY, l: parseFloat(stamp.style.left) || 0, t: parseFloat(stamp.style.top) || 0 }; stamp.setPointerCapture(e.pointerId); stamp.style.cursor = 'grabbing'; e.preventDefault(); });
  stamp.addEventListener('pointermove', function (e) {
    if (!drag) return;
    var maxL = stage.clientWidth - stamp.offsetWidth, maxT = stage.clientHeight - stamp.offsetHeight;
    stamp.style.left = Math.min(Math.max(0, drag.l + e.clientX - drag.x), maxL) + 'px'; stamp.style.top = Math.min(Math.max(0, drag.t + e.clientY - drag.y), maxT) + 'px';
  });
  stamp.addEventListener('pointerup', function () { drag = null; stamp.style.cursor = 'grab'; describe(); });
  $('#cvSize').on('input', function () { var w = where(); sizeStamp(); place(w.page - 1, w.x, w.y); describe(); });

  // ── certify ──
  $('#cvCertify').on('click', function () {
    var button = $(this).prop('disabled', true), w = where();
    $.ajax({ method: 'POST', url: urls.make, dataType: 'json', headers: { 'X-CSRF-TOKEN': token }, data: { date: dateText(), page: w.page, x: w.x, y: w.y, width: w.width } }).done(function (r) {
      lastId = r.id; $('#cvDone').removeClass('d-none'); $('#cvDoneView, #cvDoneDownload').attr('href', urls.file + '/' + r.id); refresh();
    }).fail(function (x) { say(why(x), 'danger'); }).always(function () { button.prop('disabled', false); ready(); });
  });

  // ── the certified copies ──
  function refresh() {
    $.getJSON(urls.list).done(function (r) {
      var rows = r.certifications || [];
      $('#cvList').html(rows.length ? rows.map(function (c) {
        var shares = (c.shares || []).map(function (s) {
          return '<span class="badge badge-light border mr-1 mb-1" title="' + (s.opened_at ? 'Opened ' + esc(s.opened_at) : 'Not opened yet') + '">' + esc(s.name) + (s.opened_at ? ' <i class="fas fa-check text-success"></i>' : '')
            + (canManage ? ' <a href="#" class="cv-unshare text-muted" data-id="' + c.id + '" data-user="' + s.user_id + '" title="Stop sharing">&times;</a>' : '') + '</span>';
        }).join('');
        return '<div class="p-3 border-bottom"><div class="d-flex justify-content-between"><div><strong>' + esc(c.date_text) + '</strong> <span class="text-muted small">page ' + c.page + '</span><div class="small text-muted">' + esc(c.by || '') + ' · ' + esc(String(c.certified_at || '').slice(0, 16)) + '</div></div>'
          + '<div class="text-nowrap"><a class="btn btn-xs btn-outline-secondary" target="_blank" href="' + urls.file + '/' + c.id + '"><i class="fas fa-eye"></i></a> <a class="btn btn-xs btn-outline-secondary" download href="' + urls.file + '/' + c.id + '"><i class="fas fa-download"></i></a>'
          + (canManage ? ' <button type="button" class="btn btn-xs btn-outline-primary cv-share" data-id="' + c.id + '"><i class="fas fa-share-alt"></i> Share</button>' : '') + '</div></div>'
          + (shares ? '<div class="mt-2 small"><span class="text-muted">Shared with:</span> ' + shares + '</div>' : '') + '</div>';
      }).join('') : '<p class="text-muted small p-3 mb-0">Nothing is certified yet.</p>');
    });
  }
  refresh();
  $('#cvList').on('click', '.cv-unshare', function (e) {
    e.preventDefault(); var b = $(this);
    CosecsaAlert.confirm('Stop sharing this with them? They will no longer see it.', { variant: 'question', confirmText: 'Stop sharing' }).then(function (ok) {
      if (ok) $.ajax({ method: 'DELETE', url: urls.file + '/' + b.data('id') + '/share/' + b.data('user'), headers: { 'X-CSRF-TOKEN': token }, dataType: 'json' }).done(refresh).fail(function (x) { say(why(x), 'danger'); });
    });
  });

  // ── share with the Country Co-ordinators (staff) ──
  function drawReps() {
    var q = $('#cvRepSearch').val().toLowerCase().trim(), shown = 0;
    $('#cvReps').html((reps || []).map(function (r) {
      var text = (r.name + ' ' + (r.title || '')).toLowerCase();
      if (q && text.indexOf(q) === -1) return '';
      shown++;
      return '<label class="d-flex align-items-center px-3 py-2 mb-0 border-bottom" style="gap:.6rem; font-weight:normal;"><input type="checkbox" class="cv-rep" value="' + r.user_id + '">'
        + '<span class="flex-grow-1">' + esc(r.name) + '</span><span class="small text-muted">' + esc(r.title || '') + '</span></label>';
    }).join('') || '<p class="text-muted small p-3 mb-0">Nobody matches. Tick "Also show other staff" to see everyone.</p>');
    $('#cvRepCount').text(shown + ' shown'); count();
  }
  function count() { var n = $('.cv-rep:checked').length; $('#cvShareGo').prop('disabled', !n).text(n ? 'Share with ' + n : 'Share'); }
  function loadReps() {
    $('#cvReps').html('<p class="text-muted small p-3 mb-0">Loading…</p>');
    $.getJSON(urls.reps, { all: $('#cvRepAllStaff').prop('checked') ? 1 : 0 }).done(function (r) { reps = r.recipients || []; drawReps(); }).fail(function () { $('#cvReps').html('<p class="text-danger small p-3 mb-0">The list could not be loaded.</p>'); });
  }
  function openShare(id) { shareFor = id; $('#cvShareResult').empty(); $('#cvNote').val(''); $('#cvRepSearch').val(''); $('#cvShareModal').modal('show'); loadReps(); }
  $('#cvRepAllStaff').on('change', loadReps);
  $('#cvList').on('click', '.cv-share', function () { openShare($(this).data('id')); });
  $('#cvDoneShare').on('click', function () { openShare(lastId); });
  $('#cvRepSearch').on('input', drawReps);
  $('#cvReps').on('change', '.cv-rep', count);
  $('#cvRepAll').on('click', function () { $('#cvReps .cv-rep:enabled').prop('checked', true); count(); });
  $('#cvRepNone').on('click', function () { $('.cv-rep').prop('checked', false); count(); });
  $('#cvShareGo').on('click', function () {
    var button = $(this).prop('disabled', true), ids = $('.cv-rep:checked').map(function () { return +this.value; }).get();
    $.ajax({ method: 'POST', url: urls.file + '/' + shareFor + '/share', dataType: 'json', headers: { 'X-CSRF-TOKEN': token }, data: { user_ids: ids, note: $('#cvNote').val() } }).done(function (r) {
      $('#cvShareResult').html('<div class="alert alert-success py-2 mb-0">' + esc(r.message) + '</div>'); $('.cv-rep').prop('checked', false); refresh();
    }).fail(function (x) { $('#cvShareResult').html('<div class="alert alert-danger py-2 mb-0">' + esc(why(x)) + '</div>'); }).always(count);
  });
});
</script>
@endpush
