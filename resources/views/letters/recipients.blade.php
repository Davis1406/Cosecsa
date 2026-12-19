@extends('layout.app')

@section('content')
  <style>
    .rchk-filter-wrap  { position:relative; display:inline-block; }
    .rchk-filter-panel { position:absolute; top:calc(100% + 4px); left:0; z-index:1055;
                        background:#fff; border:1px solid #ced4da; border-radius:6px;
                        min-width:200px; max-width:260px; padding:8px;
                        box-shadow:0 4px 12px rgba(0,0,0,.12); }
    .rchk-list  { max-height:220px; overflow-y:auto; }
    .rchk-item  { display:flex; align-items:center; gap:6px; padding:3px 2px;
                 font-size:.82rem; font-weight:normal; cursor:pointer; white-space:nowrap; margin:0; }
    .rchk-item:hover { background:#f8f0f0; border-radius:4px; }
    .rchk-item input[type="checkbox"] { margin:0; cursor:pointer; accent-color:#a02626; }
    .rchk-footer { display:flex; justify-content:space-between; border-top:1px solid #eee;
                  margin-top:6px; padding-top:5px; font-size:.78rem; }
    .rchk-footer a { color:#6c757d; }
    .rchk-footer a:hover { color:#a02626; text-decoration:none; }
    .rchk-filter-btn { white-space:nowrap; }
    .cond-row { display:flex; flex-wrap:wrap; align-items:center; gap:.4rem; margin-top:.4rem; }
    .cond-row select, .cond-row input { width:auto; min-width:150px; }
    .cond-row .cond-op { min-width:130px; }
    .cond-del { border:0; background:transparent; color:#c0392b; cursor:pointer; padding:0 .35rem; }
    body.dark-mode .rchk-filter-panel { background:#374151 !important; border-color:#4a5568 !important; }
    body.dark-mode .rchk-item { color:#e0e0e0 !important; }
    body.dark-mode .rchk-item:hover { background:#4a5568 !important; }
    body.dark-mode .rchk-footer { border-top-color:#4a5568 !important; }
    body.dark-mode .rchk-footer a { color:#9ca3af !important; }
  </style>

  <style>
    .rs-th { cursor:pointer; user-select:none; white-space:nowrap; }
    .rs-th:hover { text-decoration:underline; }
    .rs-th::after { content:'\2195'; margin-left:.3rem; font-size:.7rem; opacity:.3; }
    .rs-th.rs-asc::after { content:'\2191'; opacity:.9; }
    .rs-th.rs-desc::after { content:'\2193'; opacity:.9; }
    #recipTable thead th { position:sticky; top:0; background:#fff; z-index:1; }
    body.dark-mode #recipTable thead th { background:#343a40; }
  </style>
  <div class="content-wrapper">
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2 align-items-center">
          <div class="col-sm-6"><h1 style="font-size:1.4rem;">{{ $header_title }}</h1></div>
          <div class="col-sm-6 text-right">
            <a href="{{ url('admin/letters') }}" class="btn btn-cosecsa-outline"><i class="fas fa-arrow-left mr-1"></i> Back</a>
          </div>
        </div>
      </div>
    </section>

    <section class="content">
      <div class="container-fluid">
        @include('_message')

        @php
          $selectedCountryIds = array_map('strval', (array) ($filters['country_id'] ?? []));
          $selectedProgrammeIds = array_map('strval', (array) ($filters['programme_id'] ?? []));
        @endphp

        <div class="card card-outline card-secondary mb-2 shadow-sm">
          <div class="card-body py-2">
            <form method="GET" action="{{ url('admin/letters/'.$template->id.'/recipients') }}" id="recipFilterForm" class="d-flex flex-wrap align-items-center" style="gap:.5rem;">
              <div class="d-flex align-items-center" style="gap:.4rem;">
                <label class="mb-0 font-weight-bold" style="font-size:.85rem;" for="sendTo">Send to</label>
                <select name="source" id="sendTo" class="form-control form-control-sm" style="width:auto;">
                  @foreach($sources as $key => $label)
                    <option value="{{ $key }}" {{ $source === $key ? 'selected' : '' }}>{{ $label }}</option>
                  @endforeach
                </select>
              </div>

              <div class="rchk-filter-wrap">
                <button type="button" class="btn btn-sm btn-outline-secondary rchk-filter-btn" data-filter="rFilterCountry">
                  Country
                  <span class="badge badge-danger rchk-badge ml-1" style="{{ count($selectedCountryIds) ? '' : 'display:none;' }}font-size:.65rem;">{{ count($selectedCountryIds) }}</span>
                  <i class="fas fa-caret-down ml-1" style="font-size:.7rem;"></i>
                </button>
                <div class="rchk-filter-panel shadow" id="rFilterCountry-panel" style="display:none;">
                  <input type="text" class="form-control form-control-sm rchk-search mb-1" placeholder="Search…" autocomplete="off">
                  <div class="rchk-list">
                    @foreach($countries as $id => $name)
                      <label class="rchk-item">
                        <input type="checkbox" name="country_id[]" value="{{ $id }}" {{ in_array((string) $id, $selectedCountryIds) ? 'checked' : '' }}>
                        {{ $name }}
                      </label>
                    @endforeach
                  </div>
                  <div class="rchk-footer">
                    <a href="#" class="rchk-select-all small">All</a>
                    <a href="#" class="rchk-clear small text-danger">Clear</a>
                  </div>
                </div>
              </div>

              <div class="rchk-filter-wrap">
                <button type="button" class="btn btn-sm btn-outline-secondary rchk-filter-btn" data-filter="rFilterProgramme">
                  Programme
                  <span class="badge badge-danger rchk-badge ml-1" style="{{ count($selectedProgrammeIds) ? '' : 'display:none;' }}font-size:.65rem;">{{ count($selectedProgrammeIds) }}</span>
                  <i class="fas fa-caret-down ml-1" style="font-size:.7rem;"></i>
                </button>
                <div class="rchk-filter-panel shadow" id="rFilterProgramme-panel" style="display:none;">
                  <input type="text" class="form-control form-control-sm rchk-search mb-1" placeholder="Search…" autocomplete="off">
                  <div class="rchk-list">
                    @foreach($programmes as $id => $name)
                      <label class="rchk-item">
                        <input type="checkbox" name="programme_id[]" value="{{ $id }}" {{ in_array((string) $id, $selectedProgrammeIds) ? 'checked' : '' }}>
                        {{ $name }}
                      </label>
                    @endforeach
                  </div>
                  <div class="rchk-footer">
                    <a href="#" class="rchk-select-all small">All</a>
                    <a href="#" class="rchk-clear small text-danger">Clear</a>
                  </div>
                </div>
              </div>

              <input type="number" name="year" id="yearBox" class="form-control form-control-sm" style="max-width:120px;" value="{{ $filters['year'] ?? '' }}" placeholder="Year" title="Clear it to list every year">
              <input type="search" id="recipSearch" autocomplete="off" class="form-control form-control-sm" style="max-width:240px;" value="{{ $filters['search'] ?? '' }}" placeholder="Search name, e-mail, country…" title="Filters the list below as you type">

              <div class="form-check ml-1">
                <input type="checkbox" name="unsent_only" id="unsent_only" class="form-check-input" value="1" {{ !empty($filters['unsent_only']) ? 'checked' : '' }}>
                <label class="form-check-label" for="unsent_only" style="font-size:.85rem;">Not sent yet</label>
              </div>

              <button type="submit" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-filter mr-1"></i>Apply
              </button>
              <a href="{{ url('admin/letters/'.$template->id.'/recipients') }}" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-times mr-1"></i>Clear All
              </a>

              @if(!empty($default_year))
                <div class="w-100 small text-info"><i class="fas fa-bolt mr-1"></i> Showing the current intake, <strong>{{ $default_year }}</strong>, so the list opens quickly. To see other years, change the Year box (or clear it for everyone); the list updates by itself.</div>
              @endif

              {{-- Conditions on the columns of the chosen group's table: every condition must hold --}}
              <div class="w-100 pt-2 mt-1" style="border-top:1px dashed #ddd;">
                <div class="d-flex align-items-center" style="gap:.5rem;">
                  <strong style="font-size:.85rem;"><i class="fas fa-sliders-h mr-1"></i> Only those where</strong>
                  <button type="button" class="btn btn-xs btn-outline-secondary" id="addCondition"><i class="fas fa-plus mr-1"></i>Add condition</button>
                  <small class="text-muted">all conditions must match (up to 5) · for example Admission year is 2027, Application stage is Complete, Admission letter status is Pending</small>
                </div>
                <div id="conditionRows"></div>
              </div>
            </form>
          </div>
        </div>

        {{-- Check before sending: see exactly what goes out, and try it on your own address --}}
        <div class="card card-outline card-info mb-2 shadow-sm">
          <div class="card-body py-2">
            <div class="d-flex flex-wrap align-items-center" style="gap:.6rem;">
              <strong style="font-size:.9rem;"><i class="fas fa-search mr-1"></i> Check before sending</strong>
              <label class="mb-0 small" for="previewWho">Using the details of</label>
              <select id="previewWho" class="form-control form-control-sm" style="width:auto;max-width:260px;">
                @foreach($recipients->take(500) as $r)
                  <option value="{{ $r->id }}">{{ $r->name }}</option>
                @endforeach
                <option value="">Sample details</option>
              </select>
              <button type="button" class="btn btn-sm btn-outline-secondary" id="btnPreview"><i class="fas fa-eye mr-1"></i> See what will be sent</button>
              <span class="text-muted">·</span>
              <label class="mb-0 small" for="testTo">Send a test to</label>
              <input type="email" id="testTo" class="form-control form-control-sm" style="width:250px;" value="{{ Auth::user()->email }}" placeholder="E-mail address">
              <button type="button" class="btn btn-sm btn-outline-secondary" id="btnTest"><i class="fas fa-paper-plane mr-1"></i> Send test</button>
              <span id="testMsg" class="small"></span>
            </div>
            <div class="small text-muted mt-1">A test is the real e-mail and PDF, marked [TEST], sent only to the address above. Nobody on the list receives it and nothing is recorded or marked as sent.@if($recipients->count() > 500) The list above shows the first 500 people.@endif</div>
          </div>
        </div>

        <form method="POST" action="{{ url('admin/letters/'.$template->id.'/dispatch') }}" id="dispatchForm" enctype="multipart/form-data">
          @csrf
          @foreach($selectedCountryIds as $cid)
            <input type="hidden" name="country_id[]" value="{{ $cid }}">
          @endforeach
          @foreach($selectedProgrammeIds as $pid)
            <input type="hidden" name="programme_id[]" value="{{ $pid }}">
          @endforeach
          <input type="hidden" name="year" value="{{ $filters['year'] ?? '' }}">
          <input type="hidden" name="search" value="{{ $filters['search'] ?? '' }}">
          <input type="hidden" name="unsent_only" value="{{ !empty($filters['unsent_only']) ? '1' : '' }}">
          <input type="hidden" name="source" value="{{ $source }}">
          <input type="hidden" name="conditions_json" value="{{ json_encode(array_values($filters['conditions'] ?? [])) }}">

          <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem;">
              <h3 class="card-title mb-0">Recipients <small class="text-muted font-weight-normal" id="recipShown">({{ $recipients->count() }})</small></h3>
              <div class="d-flex align-items-center flex-wrap" style="gap:.75rem;">
                <div>
                  <label class="mr-2 mb-0" style="font-size:.85rem;">Attach extra file(s)</label>
                  <input type="file" name="attachments[]" class="d-inline-block" multiple style="font-size:.82rem;">
                </div>
                <div>
                  <label class="mr-2 mb-0" style="font-size:.85rem;">Letter date</label>
                  <input type="date" name="letter_date" class="form-control d-inline-block" style="width:170px;" value="{{ now()->format('Y-m-d') }}">
                </div>
              </div>
            </div>
            <div class="card-body p-0">
              <div class="table-responsive" style="max-height:480px; overflow-y:auto;">
                <table class="table table-striped table-sm mb-0" id="recipTable">
                  <thead>
                    <tr>
                      <th style="width:3%;"><input type="checkbox" id="checkAll" title="Tick everyone shown"></th>
                      <th class="rs-th" data-col="1">Name</th><th class="rs-th" data-col="2">Email</th><th class="rs-th" data-col="3">Country</th><th class="rs-th" data-col="4">Programme</th><th class="rs-th" data-col="5" data-num="1">Year</th><th class="rs-th" data-col="6">Status</th>@if($source === 'trainees')<th class="rs-th" data-col="7" data-num="1" style="min-width:15rem;">Details</th>@endif
                    </tr>
                  </thead>
                  <tbody>
                    @foreach($recipients as $r)
                      <tr data-id="{{ $r->id }}" data-name="{{ $r->name }}" data-email="{{ $r->email }}" data-country="{{ $r->country }}" data-programme="{{ $r->programme }}" data-year="{{ $r->admission_year ?: $r->exam_year }}" data-sent="{{ $r->already_sent ? 1 : 0 }}">
                        <td><input type="checkbox" name="recipient_ids[]" value="{{ $r->id }}" class="recip-check"></td>
                        <td>{{ $r->name }}</td>
                        <td>{{ $r->email ?: '—' }}</td>
                        <td>{{ $r->country ?: '—' }}</td>
                        <td>{{ $r->programme ?: '—' }}</td>
                        <td data-sort="{{ $r->admission_year ?: ($r->exam_year ?: 0) }}">{{ $r->admission_year ?: ($r->exam_year ?: '—') }}</td>
                        <td>
                          @if($r->already_sent)
                            <span class="badge badge-success">Already Sent</span>
                          @else
                            <span class="badge badge-secondary">Not Sent</span>
                          @endif
                        </td>
                        @if($source === 'trainees')
                          <td data-sort="{{ count($r->details->pending ?? []) * 10 + count($r->details->updated ?? []) }}">
                            @if(!empty($r->details))
                              @include('letters._details', ['d' => $r->details, 'compact' => true])
                              @if(Auth::user()->hasPermission('letters.manage') && collect($r->details->pending ?? [])->contains(fn ($c) => !empty($c->can_apply)))
                                <button type="button" class="btn btn-sm btn-cosecsa btn-sync-trainee" data-id="{{ $r->id }}" title="Bring the new details from Salesforce onto the profile, so the letter carries them"><i class="fas fa-sync-alt mr-1"></i> Update</button>
                              @endif
                            @endif
                          </td>
                        @endif
                      </tr>
                    @endforeach
                    <tr id="rsNoMatch" style="display:none;"><td colspan="{{ $source === 'trainees' ? 8 : 7 }}" class="text-center text-muted py-3">Nobody matches that search.</td></tr>
                    @if($recipients->isEmpty())
                      <tr><td colspan="{{ $source === 'trainees' ? 8 : 7 }}" class="text-center text-muted py-3">No recipients match these filters.</td></tr>
                    @endif
                  </tbody>
                </table>
              </div>
            </div>
            <div class="card-footer text-right">
              <button type="button" class="btn btn-cosecsa" id="btnReview">
                <i class="fas fa-paper-plane mr-1"></i> Review &amp; Dispatch Selected
              </button>
            </div>
          </div>
        </form>
      </div>
    </section>
  </div>

  {{-- What will be sent: the e-mail and the letter for one person --}}
  <div class="modal fade" id="previewModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
      <div class="modal-content">
        <div class="modal-header py-2">
          <h5 class="modal-title"><i class="fas fa-eye mr-1"></i> What will be sent <small class="text-muted ml-2" id="pvWho"></small></h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body p-0">
          <div class="px-3 pt-2 small" id="pvMeta" style="min-height:3.2em;"></div>
          <ul class="nav nav-tabs px-3 pt-1" id="pvTabs">
            <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#pvEmailPane">E-mail</a></li>
            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#pvLetterPane">Letter (PDF)</a></li>
          </ul>
          <div class="tab-content">
            <div class="tab-pane fade show active" id="pvEmailPane"><iframe id="pvEmail" title="E-mail" sandbox style="width:100%;height:62vh;border:0;"></iframe></div>
            <div class="tab-pane fade" id="pvLetterPane"><iframe id="pvLetter" title="Letter" sandbox="allow-scripts" style="width:100%;height:62vh;border:0;background:#e9ecef;"></iframe></div>
          </div>
        </div>
        <div class="modal-footer py-2"><button type="button" class="btn btn-light" data-dismiss="modal">Close</button></div>
      </div>
    </div>
  </div>

  {{-- The list that will receive the letter, for a last look --}}
  <div class="modal fade" id="reviewModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content">
        <div class="modal-header py-2">
          <h5 class="modal-title"><i class="fas fa-clipboard-check mr-1"></i> Review before sending</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body">
          <p class="mb-2" id="rvSummary"></p>
          <div id="rvWarnings"></div>
          {{-- shown while the letters are going out, a few at a time --}}
          <div id="rvProgressBox" class="d-none mb-3">
            <div class="progress" style="height:22px;"><div id="rvBar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" style="width:0%">0%</div></div>
            <div id="rvProgressText" class="small mt-2"></div>
            <div id="rvResult" class="mt-2"></div>
          </div>
          <div class="table-responsive" id="rvTableBox" style="max-height:340px;overflow-y:auto;border:1px solid #eee;">
            <table class="table table-sm table-striped mb-0"><thead><tr><th>#</th><th>Name</th><th>E-mail</th><th>Country</th><th>Programme</th><th>Year</th><th></th></tr></thead><tbody id="rvRows"></tbody></table>
          </div>
        </div>
        <div class="modal-footer py-2">
          <button type="button" class="btn btn-light" data-dismiss="modal" id="rvBack"><i class="fas fa-arrow-left mr-1"></i> Back</button>
          <a href="{{ url('admin/letters') }}" class="btn btn-cosecsa d-none" id="rvDone"><i class="fas fa-list mr-1"></i> Go to College Letters</a>
          <button type="button" class="btn btn-cosecsa" id="rvSend"><i class="fas fa-paper-plane mr-1"></i> <span id="rvSendLabel">Send</span></button>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
// ── Search as you type, and sort by any column: all on the page, nothing reloads ──
(function () {
  var box = document.getElementById('recipSearch'), body = document.querySelector('#recipTable tbody');
  if (!body) return;
  var noMatch = document.getElementById('rsNoMatch'), shown = document.getElementById('recipShown');
  function rows() { return Array.prototype.filter.call(body.rows, function (r) { return r.dataset.id; }); }
  function filter() {
    var words = (box ? box.value : '').toLowerCase().split(/\s+/).filter(Boolean), n = 0, all = rows();
    all.forEach(function (r) {
      var hay = (r.dataset.name + ' ' + r.dataset.email + ' ' + r.dataset.country + ' ' + r.dataset.programme + ' ' + r.dataset.year + ' ' + r.cells[6].textContent).toLowerCase();
      var ok = words.every(function (w) { return hay.indexOf(w) !== -1; });
      r.style.display = ok ? '' : 'none';
      if (ok) n++;
    });
    if (noMatch) noMatch.style.display = (all.length && !n) ? '' : 'none';
    if (shown) shown.textContent = words.length ? (n + ' of ' + all.length + ' shown') : (all.length + ' ' + (all.length === 1 ? 'person' : 'people'));
  }
  if (box) { box.addEventListener('input', filter); box.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); }); }

  var dir = {}, last = null;
  document.querySelectorAll('.rs-th').forEach(function (th) {
    th.addEventListener('click', function () {
      var c = parseInt(th.dataset.col, 10), num = th.dataset.num === '1';
      dir[c] = (last === c && dir[c] === 1) ? -1 : 1; last = c;
      var key = function (r) { var cell = r.cells[c], v = cell.dataset.sort !== undefined ? cell.dataset.sort : cell.textContent.trim(); return num ? parseFloat(v) || 0 : v.toLowerCase(); };
      var list = rows().sort(function (a, b) { var x = key(a), y = key(b); return (x < y ? -1 : x > y ? 1 : 0) * dir[c]; });
      list.forEach(function (r) { body.insertBefore(r, noMatch); });
      document.querySelectorAll('.rs-th').forEach(function (o) { o.classList.remove('rs-asc', 'rs-desc'); });
      th.classList.add(dir[c] === 1 ? 'rs-asc' : 'rs-desc');
    });
  });
  filter();
})();
// ── Bring a person's changed Salesforce details onto the profile (the page reloads with the same filters; ticked people stay ticked) ──
(function () {
  var KEY = 'letterTicked{{ $template->id ?? '' }}';
  try {
    var kept = JSON.parse(sessionStorage.getItem(KEY) || 'null');
    if (kept) {
      sessionStorage.removeItem(KEY);
      document.querySelectorAll('.recip-check').forEach(function (c) { if (kept.indexOf(c.value) !== -1) c.checked = true; });
    }
  } catch (e) {}
  document.querySelectorAll('.btn-sync-trainee').forEach(function (b) {
    b.addEventListener('click', function () {
      b.disabled = true;
      var ticked = Array.prototype.map.call(document.querySelectorAll('.recip-check:checked'), function (c) { return c.value; });
      fetch(@json(url('admin/letters/trainees')) + '/' + b.dataset.id + '/sync-details', { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': @json(csrf_token()), 'Accept': 'application/json' } })
        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
        .then(function (x) {
          alert((x.j && x.j.message) || (x.ok ? 'Done.' : 'That did not work.'));
          if (x.ok) { try { sessionStorage.setItem(KEY, JSON.stringify(ticked)); } catch (e) {} location.reload(); } else { b.disabled = false; }
        })
        .catch(function () { alert('No answer from the server.'); b.disabled = false; });
    });
  });
})();
// ── Conditions on the columns of the chosen group ──
(function () {
  var COLUMNS = @json($columns);
  var INITIAL = @json(array_values($filters['conditions'] ?? []));
  var form = document.getElementById('recipFilterForm'), rows = document.getElementById('conditionRows'), add = document.getElementById('addCondition');
  var n = 0, MAX = 5;
  var OPS = {
    eq: 'is', ne: 'is not', contains: 'contains', gt: 'is greater than', lt: 'is less than', empty: 'is empty', not_empty: 'is not empty'
  };
  function opsFor(col) {
    if (!col) return ['eq'];
    if (col.type === 'options') return ['eq', 'ne'];
    if (col.type === 'number' || col.type === 'date') return ['eq', 'ne', 'gt', 'lt', 'empty', 'not_empty'];
    return ['eq', 'ne', 'contains', 'empty', 'not_empty'];
  }
  function esc(v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function col(key) { return COLUMNS.filter(function (c) { return c.key === key; })[0]; }

  function valueControl(row, c, op, value) {
    var box = row.querySelector('.cond-val'), i = row.dataset.i;
    if (op === 'empty' || op === 'not_empty') { box.innerHTML = ''; return; }
    if (c && c.type === 'options' && c.options) {
      box.innerHTML = '<select name="conditions[' + i + '][value]" class="form-control form-control-sm"><option value="">Choose…</option>' +
        c.options.map(function (o) { return '<option value="' + esc(o.value) + '"' + (String(o.value) === String(value) ? ' selected' : '') + '>' + esc(o.label) + '</option>'; }).join('') + '</select>';
    } else {
      box.innerHTML = '<input name="conditions[' + i + '][value]" type="' + (c && c.type === 'number' ? 'number' : (c && c.type === 'date' ? 'date' : 'text')) + '" class="form-control form-control-sm" value="' + esc(value || '') + '" placeholder="Value">';
    }
  }
  function opsControl(row, c, op) {
    var sel = row.querySelector('.cond-op');
    sel.innerHTML = opsFor(c).map(function (o) { return '<option value="' + o + '"' + (o === op ? ' selected' : '') + '>' + OPS[o] + '</option>'; }).join('');
    if (!opsFor(c).includes(op)) sel.value = 'eq';
  }
  function addRow(c) {
    if (rows.children.length >= MAX) return;
    c = c || { field: '', op: 'eq', value: '' };
    var row = document.createElement('div'); row.className = 'cond-row'; row.dataset.i = n++;
    row.innerHTML = '<select name="conditions[' + row.dataset.i + '][field]" class="form-control form-control-sm cond-field"><option value="">Choose a column…</option>' +
      COLUMNS.map(function (x) { return '<option value="' + esc(x.key) + '"' + (x.key === c.field ? ' selected' : '') + '>' + esc(x.label) + '</option>'; }).join('') + '</select>' +
      '<select name="conditions[' + row.dataset.i + '][op]" class="form-control form-control-sm cond-op"></select><span class="cond-val"></span>' +
      '<button type="button" class="cond-del" title="Remove this condition"><i class="fas fa-times"></i></button>';
    rows.appendChild(row);
    opsControl(row, col(c.field), c.op); valueControl(row, col(c.field), c.op, c.value);
    add.disabled = rows.children.length >= MAX;
  }
  add.addEventListener('click', function () { addRow(); });
  rows.addEventListener('click', function (e) { var d = e.target.closest('.cond-del'); if (d) { d.closest('.cond-row').remove(); add.disabled = rows.children.length >= MAX; } });
  rows.addEventListener('change', function (e) {
    var row = e.target.closest('.cond-row'); if (!row) return;
    var c = col(row.querySelector('.cond-field').value);
    if (e.target.classList.contains('cond-field')) { opsControl(row, c, 'eq'); valueControl(row, c, 'eq', ''); }
    else if (e.target.classList.contains('cond-op')) { valueControl(row, c, e.target.value, ''); }
  });
  INITIAL.forEach(addRow);

  // a different group has different columns: start its conditions afresh
  document.getElementById('sendTo').addEventListener('change', function () {
    rows.innerHTML = '';
    document.getElementById('yearBox').disabled = true;   // not sent, so the new group opens on its own current intake
    form.submit();
  });
  // rows with no column chosen are not sent
  form.addEventListener('submit', function () {
    Array.prototype.forEach.call(rows.querySelectorAll('.cond-row'), function (r) { if (!r.querySelector('.cond-field').value) r.remove(); });
  });
})();

// ── The list filters itself: no need to press Apply ──
(function () {
  var form = document.getElementById('recipFilterForm');
  if (!form) return;
  var timer = null, KEY = 'recipFilterFocus';

  function incomplete() {
    // a condition still being filled in (column chosen, value not yet) waits until it is finished
    return Array.prototype.some.call(form.querySelectorAll('.cond-row'), function (r) {
      var f = r.querySelector('.cond-field'), op = r.querySelector('.cond-op'), v = r.querySelector('[name$="[value]"]');
      if (!f || !f.value) return false;
      if (op && (op.value === 'empty' || op.value === 'not_empty')) return false;
      return !v || String(v.value).trim() === '';
    });
  }
  function go(delay, focusName) {
    clearTimeout(timer);
    timer = setTimeout(function () {
      if (incomplete()) return;
      var y = document.getElementById('yearBox');
      if (y && y.value !== '' && !/^\d{4}$/.test(y.value)) return;   // a half-typed year
      if (focusName) { try { sessionStorage.setItem(KEY, focusName); } catch (e) {} }
      if (form.requestSubmit) form.requestSubmit(); else form.submit();
    }, delay);
  }

  var search = null;   // the search box filters the list on the page: it does not reload it
  var year = document.getElementById('yearBox');
  if (year) year.addEventListener('input', function () { go(800, 'year'); });
  var unsent = document.getElementById('unsent_only');
  if (unsent) unsent.addEventListener('change', function () { go(100); });

  // country / programme ticks: wait a moment so several can be ticked in one go
  form.addEventListener('change', function (e) {
    if (e.target.closest('.rchk-filter-panel') && e.target.type === 'checkbox') go(900);
  });
  document.querySelectorAll('.rchk-select-all, .rchk-clear').forEach(function (a) {
    a.addEventListener('click', function () { go(900); });
  });

  // conditions: when a column, comparison or value changes, or one is removed
  var rows = document.getElementById('conditionRows');
  if (rows) {
    rows.addEventListener('change', function () { go(300); });
    rows.addEventListener('input', function (e) { if (e.target.matches('input')) go(800); });
    rows.addEventListener('click', function (e) { if (e.target.closest('.cond-del')) go(300); });
  }

  // after the list reloads, put the cursor back where the person was typing
  try {
    var f = sessionStorage.getItem(KEY);
    if (f) {
      sessionStorage.removeItem(KEY);
      var el = f === 'year' ? year : search;
      if (el) { el.focus(); var n = el.value.length; if (el.setSelectionRange && el.type === 'text') el.setSelectionRange(n, n); }
    }
  } catch (e) {}
})();

// ── Check before sending: preview, test, and the review of the list ──
(function () {
  var base = @json(url('admin/letters/' . $template->id));
  var csrf = @json(csrf_token());
  var form = document.getElementById('dispatchForm');
  function esc(v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function field(name) { var e = form.querySelector('[name="' + name + '"]'); return e ? e.value : ''; }
  function files() { var i = form.querySelector('input[type=file]'); return i ? Array.prototype.slice.call(i.files) : []; }

  // the person whose details are used: the one picked above (the first on the list by default), or sample details
  function whoId() {
    return document.getElementById('previewWho').value;   // empty: the sample details
  }

  // See what will be sent
  // $back: the review list is put back when the preview is closed
  function openPreview(id, btn, back) {
    btn.disabled = true;
    var q = new URLSearchParams({ source: field('source'), recipient_id: id, letter_date: field('letter_date') });
    fetch(base + '/compose?' + q.toString(), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
      .then(function (res) {
        btn.disabled = false;
        if (!res.ok) { alert((res.d && res.d.message) || 'The preview could not be made.'); return; }
        var d = res.d, att = files().map(function (f) { return f.name; });
        document.getElementById('pvWho').textContent = d.recipient.sample ? '(sample details)' : '— ' + d.recipient.name;
        document.getElementById('pvMeta').innerHTML = 'To: <strong>' + esc(d.recipient.email || 'no e-mail address') + '</strong><br>Subject: <strong>' + esc(d.subject) + '</strong><br>Attached: <strong>' + esc(d.pdf_filename) + '</strong>' + (att.length ? ', ' + att.map(esc).join(', ') : '');
        document.getElementById('pvEmail').srcdoc = d.email_html; document.getElementById('pvLetter').srcdoc = d.letter_html;
        var show = function () {
          if (back) $('#previewModal').one('hidden.bs.modal', function () { $('#reviewModal').modal({ backdrop: 'static', keyboard: false, show: true }); });
          $('#previewModal').modal('show');
        };
        if (back) { $('#reviewModal').one('hidden.bs.modal', show); $('#reviewModal').modal('hide'); } else { show(); }
      })
      .catch(function () { btn.disabled = false; alert('No connection. The preview could not be made.'); });
  }
  document.getElementById('btnPreview').addEventListener('click', function () { openPreview(whoId(), this, false); });
  // a preview of any one letter on the review list (the review comes back when it is closed)
  document.getElementById('rvRows').addEventListener('click', function (e) {
    var b = e.target.closest('.rv-preview');
    if (b) openPreview(b.dataset.id, b, true);
  });

  // Send a test to one address
  document.getElementById('btnTest').addEventListener('click', function () {
    var btn = this, msg = document.getElementById('testMsg'), to = document.getElementById('testTo').value.trim();
    if (!to) { msg.className = 'small text-danger'; msg.textContent = 'Type the address to send the test to.'; return; }
    btn.disabled = true; msg.className = 'small text-muted'; msg.textContent = 'Sending the test…';
    var body = new FormData();
    body.append('to', to); body.append('source', field('source')); body.append('recipient_id', whoId()); body.append('letter_date', field('letter_date'));
    files().forEach(function (f) { body.append('attachments[]', f); });
    fetch(base + '/test', { method: 'POST', body: body, credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } })
      .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
      .then(function (res) { btn.disabled = false; msg.className = 'small ' + (res.ok ? 'text-success' : 'text-danger'); msg.textContent = (res.d && res.d.message) || (res.ok ? 'Test sent.' : 'The test could not be sent.'); })
      .catch(function () { btn.disabled = false; msg.className = 'small text-danger'; msg.textContent = 'No connection. Nothing was sent.'; });
  });

  // Review the list that will receive the letter, then send
  document.getElementById('btnReview').addEventListener('click', function () {
    var rows = Array.prototype.map.call(form.querySelectorAll('.recip-check:checked'), function (c) { return c.closest('tr'); });
    if (!rows.length) { alert('Tick the people who should receive this letter first.'); return; }
    var noEmail = rows.filter(function (r) { return !r.dataset.email; }).length, already = rows.filter(function (r) { return r.dataset.sent === '1'; }).length;
    document.getElementById('rvSummary').innerHTML = '<strong>' + rows.length + '</strong> letter' + (rows.length === 1 ? '' : 's') + ' will be sent, dated <strong>' + esc(field('letter_date')) + '</strong>' +
      (files().length ? ', each with ' + files().length + ' extra file' + (files().length === 1 ? '' : 's') + ' (' + files().map(function (f) { return esc(f.name); }).join(', ') + ')' : '') + '.';
    var warn = '';
    if (noEmail) warn += '<div class="alert alert-warning py-1 mb-2 small"><i class="fas fa-exclamation-triangle mr-1"></i><strong>' + noEmail + '</strong> of them ' + (noEmail === 1 ? 'has' : 'have') + ' no e-mail address: the letter is made and recorded but not e-mailed.</div>';
    if (already) warn += '<div class="alert alert-info py-1 mb-2 small"><i class="fas fa-info-circle mr-1"></i><strong>' + already + '</strong> already received this letter and will get it again.</div>';
    document.getElementById('rvWarnings').innerHTML = warn;
    document.getElementById('rvRows').innerHTML = rows.map(function (r, i) {
      var d = r.dataset;
      return '<tr><td>' + (i + 1) + '</td><td>' + esc(d.name) + (d.sent === '1' ? ' <span class="badge badge-success">Already sent</span>' : '') + '</td><td>' + (d.email ? esc(d.email) : '<span class="text-danger">none</span>') + '</td><td>' + esc(d.country) + '</td><td>' + esc(d.programme) + '</td><td>' + esc(d.year) + '</td><td class="text-right"><button type="button" class="btn btn-xs btn-outline-secondary rv-preview" data-id="' + esc(d.id) + '" title="See this person\'s letter and e-mail exactly as they will receive it"><i class="fas fa-eye"></i> Preview</button></td></tr>';
    }).join('');
    document.getElementById('rvSendLabel').textContent = 'Send ' + rows.length + ' letter' + (rows.length === 1 ? '' : 's');
    $('#reviewModal').modal({ backdrop: 'static', keyboard: false, show: true });   // not closed by a stray click while sending
  });

  // Send: a few letters at a time, so no single request runs long enough to time out (each letter takes about three
  // seconds). The first batch creates the dispatch and the rest add to it; the progress bar follows the batches.
  var BATCH = 5;
  document.getElementById('rvSend').addEventListener('click', function () {
    var btn = this;
    var ids = Array.prototype.map.call(form.querySelectorAll('.recip-check:checked'), function (c) { return c.value; });
    if (!ids.length) return;
    var batches = [], k;
    for (k = 0; k < ids.length; k += BATCH) batches.push(ids.slice(k, k + BATCH));
    var total = ids.length, sent = 0, failed = 0, dispatchId = '', i = 0;
    var bar = document.getElementById('rvBar'), text = document.getElementById('rvProgressText'), result = document.getElementById('rvResult');

    btn.disabled = true; document.getElementById('rvBack').disabled = true;
    document.getElementById('rvTableBox').classList.add('d-none');
    document.getElementById('rvWarnings').classList.add('d-none');
    document.getElementById('rvProgressBox').classList.remove('d-none');
    window.onbeforeunload = function () { return 'Letters are still being sent. Leaving now stops the sending.'; };

    // everything in the form except the ticked people (sent a batch at a time) and the extra files (sent once)
    function baseBody() {
      var body = new FormData();
      Array.prototype.forEach.call(form.elements, function (el) {
        if (!el.name || el.disabled || el.type === 'file' || el.classList.contains('recip-check')) return;
        if ((el.type === 'checkbox' || el.type === 'radio') && !el.checked) return;
        body.append(el.name, el.value);
      });
      return body;
    }
    function show() {
      var pct = Math.round(100 * (sent + failed) / total);
      bar.style.width = pct + '%'; bar.textContent = pct + '%';
      text.textContent = 'Sending… ' + (sent + failed) + ' of ' + total + ' done. Please keep this page open.';
    }
    function finish(problem) {
      window.onbeforeunload = null;
      bar.classList.remove('progress-bar-animated', 'progress-bar-striped');
      var cls = problem ? 'danger' : (failed ? 'warning' : 'success');
      bar.className = 'progress-bar bg-' + cls;
      text.textContent = '';
      result.innerHTML = '<div class="alert alert-' + cls + ' mb-0">' +
        (problem ? '<strong>Sending stopped after ' + (sent + failed) + ' of ' + total + '.</strong> ' + esc(problem) + '<br>' : '') +
        '<strong>' + sent + '</strong> letter' + (sent === 1 ? '' : 's') + ' sent' + (failed ? ', <strong>' + failed + '</strong> could not be sent (see the Sent Letters report)' : '') + '.' +
        (problem ? ' After reloading, those already sent show as "Already Sent": tick only the rest.' : '') + '</div>';
      document.getElementById('rvSend').classList.add('d-none');
      var done = document.getElementById('rvDone'); done.classList.remove('d-none');
      if (problem) { var back = document.getElementById('rvBack'); back.disabled = false; back.removeAttribute('data-dismiss'); back.innerHTML = '<i class="fas fa-redo mr-1"></i> Reload the list'; back.onclick = function () { window.location.reload(); }; }
    }
    function next() {
      if (i >= batches.length) { finish(null); return; }
      var body = baseBody();
      batches[i].forEach(function (id) { body.append('recipient_ids[]', id); });
      if (dispatchId) body.append('dispatch_id', dispatchId);
      if (i === 0) files().forEach(function (f) { body.append('attachments[]', f); });   // stored with the dispatch: later batches reuse them
      fetch(base + '/dispatch-batch', { method: 'POST', body: body, credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } })
        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }, function () { return { ok: false, d: null }; }); })
        .then(function (res) {
          if (!res.ok) { finish((res.d && res.d.message) || 'This batch could not be sent.'); return; }
          dispatchId = res.d.dispatch_id || dispatchId;
          sent += res.d.sent || 0; failed += res.d.failed || 0; i++;
          show(); next();
        })
        .catch(function () { finish('No connection to the server, so it is not known whether this batch went out. Check the Sent Letters report before sending again.'); });
    }
    show(); next();
  });
})();

document.getElementById('checkAll').addEventListener('change', function () {
  document.querySelectorAll('.recip-check').forEach(cb => { if (cb.closest('tr').style.display !== 'none') cb.checked = this.checked; });
});

document.addEventListener('click', function (e) {
  const btn = e.target.closest('.rchk-filter-btn');
  if (btn) {
    e.stopPropagation();
    const filterId = btn.dataset.filter;
    const panel = document.getElementById(filterId + '-panel');
    document.querySelectorAll('.rchk-filter-panel').forEach(p => { if (p !== panel) p.style.display = 'none'; });
    panel.style.display = panel.style.display === 'block' ? 'none' : 'block';
    return;
  }
  if (e.target.closest('.rchk-filter-panel')) { e.stopPropagation(); return; }
  document.querySelectorAll('.rchk-filter-panel').forEach(p => p.style.display = 'none');
});

document.querySelectorAll('.rchk-search').forEach(function (input) {
  input.addEventListener('input', function () {
    const q = this.value.toLowerCase();
    this.closest('.rchk-filter-panel').querySelectorAll('.rchk-item').forEach(function (item) {
      item.style.display = item.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
    });
  });
});

document.querySelectorAll('.rchk-select-all').forEach(function (link) {
  link.addEventListener('click', function (e) {
    e.preventDefault();
    this.closest('.rchk-filter-panel').querySelectorAll('.rchk-item:not([style*="display: none"]) input[type="checkbox"]').forEach(cb => cb.checked = true);
  });
});
document.querySelectorAll('.rchk-clear').forEach(function (link) {
  link.addEventListener('click', function (e) {
    e.preventDefault();
    this.closest('.rchk-filter-panel').querySelectorAll('input[type="checkbox"]').forEach(cb => cb.checked = false);
  });
});
</script>
@endpush
