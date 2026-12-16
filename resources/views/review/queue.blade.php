@extends('layout.app')

@section('title', 'Applications to review')

@section('content')
@php
    $ctx = array_filter(\Illuminate\Support\Arr::only($filters, ['tile', 'q', 'year', 'programme', 'hospital', 'country']));
    $tileUrl = fn ($k) => url($base) . '?' . http_build_query(array_merge(\Illuminate\Support\Arr::except($filters, ['tile']), ['tile' => $k]));
    $pill = fn ($s) => ['Application Received' => 'received', 'In the Approval Process' => 'review', 'Question' => 'question', 'Approved' => 'approved', 'Invoiced' => 'approved', 'Complete' => 'approved', 'Rejected' => 'rejected', 'Withdrawn by applicant' => 'rejected', 'Closed' => 'rejected'][$s] ?? '';
    $decisionLabel = ['approve' => 'Approved', 'review' => 'Marked as under review', 'question' => 'Question sent', 'reject' => 'Rejected'];
    $rows = collect($q->rows);
    $first = $rows->first();
    $late = $q->late_after_days;
    // grouped per country (largest first) whenever more than one country is in the list
    $groups = $rows->groupBy(fn ($r) => $r->country ?: 'No country')->sortByDesc(fn ($g) => $g->count());
    $grouped = $groups->count() > 1;
    $maxCount = max(1, $groups->map->count()->max() ?: 1);
    $tileIcons = ['todo' => 'fa-inbox', 'question' => 'fa-question-circle', 'approved' => 'fa-check-circle', 'rejected' => 'fa-ban'];
@endphp
<div class="content-wrapper rv-page">
  <section class="content">
    <div class="container-fluid" style="padding-top:1rem;">
      @include('_message')
      @include('review._style')

      <div class="d-flex flex-wrap align-items-center mb-3" style="gap:.6rem;">
        <div>
          <h4 class="mb-0 font-weight-bold" style="color:var(--rv-text);"><i class="fas fa-clipboard-check mr-2" style="color:var(--rv-brand-text);"></i>Applications to review</h4>
          <div class="text-muted" style="font-size:.85rem;">
            @if($staff) All countries @else {{ implode(' · ', $q->countries ?? []) }} @endif
            @if($q->last_sync) &nbsp;·&nbsp; Salesforce last read {{ \Carbon\Carbon::parse($q->last_sync)->diffForHumans() }} @endif
          </div>
        </div>
        <div class="ml-auto d-flex flex-wrap" style="gap:.5rem;" data-tour="guide">
          <button type="button" class="rv-btn ghost sm" id="rvTourBtn"><i class="far fa-question-circle"></i>Show me around</button>
          <a href="{{ route('guide.application-review') }}" target="_blank" rel="noopener" class="rv-btn ghost sm"><i class="fas fa-photo-video"></i>Picture guide</a>
          @php
            $myRoles = $staff ? [] : array_values(array_filter(auth()->user()->getRoles(), fn ($r) => (int) $r !== 5));
            $roleNames = [1 => 'Admin', 2 => 'Trainee', 4 => 'Programme Director', 7 => 'Fellow', 8 => 'Member', 9 => 'Examiner'];
            $roleIcons = [1 => 'fa-shield-alt', 2 => 'fa-user-graduate', 4 => 'fa-chalkboard-teacher', 7 => 'fa-award', 8 => 'fa-id-badge', 9 => 'fa-user-md'];
          @endphp
          @foreach($myRoles as $r)
            @if(isset($roleNames[$r]))
              <form action="{{ route('switch.role') }}" method="POST" class="d-inline">@csrf<input type="hidden" name="role" value="{{ $r }}"><button type="submit" class="rv-btn neutral sm" title="Switch to your {{ $roleNames[$r] }} role"><i class="fas fa-exchange-alt"></i>Switch to {{ $roleNames[$r] }}</button></form>
            @endif
          @endforeach
          @if($staff)
            <button type="button" class="rv-btn neutral sm" id="rvRemindBtn" title="E-mail the Country Representatives (and Programme Directors where a country has none) to log in and review"><i class="fas fa-bell"></i>Remind reviewers</button>
            <a href="{{ url('admin/salesforce/review/export/list') . '?' . http_build_query(request()->query()) }}" class="rv-btn neutral sm" title="This list as a spreadsheet (CSV)"><i class="fas fa-file-csv"></i>Download list</a>
            <a href="{{ url('admin/salesforce/review/export/documents') . '?' . http_build_query(request()->query()) }}" class="rv-btn neutral sm" title="This list with all its documents, in one zip"><i class="fas fa-file-archive"></i>Documents (zip)</a>
            <a href="{{ url('admin/salesforce') }}" class="rv-btn neutral sm"><i class="fas fa-list"></i>Salesforce list</a>@else<a href="{{ url($home) }}" class="rv-btn neutral sm"><i class="fas fa-home"></i>Dashboard</a>@endif
          @if($first && ($q->tile ?? 'todo') === 'todo')
            <a id="rvStart" href="{{ url($base . '/' . $first->id) . '?' . http_build_query($ctx + ['tile' => 'todo']) }}" class="rv-btn brand sm"><i class="fas fa-play"></i>Start reviewing</a>
          @endif
        </div>
      </div>

      @if($q->held > 0)
        <div class="rv-pending" style="margin-bottom:1rem;">
          <i class="fas fa-info-circle text-primary"></i>
          <div style="flex:1;min-width:220px;">
            @if($staff)
              {{ $q->held }} decision(s) made here {{ $q->writeback ? 'have not reached Salesforce yet (failed, or waiting for the next send).' : 'are saved but not yet written to Salesforce (writing to Salesforce is switched off).' }}
            @else
              {{ $q->held }} of your decision(s) are saved and counted here. The Secretariat confirms them in Salesforce.
            @endif
          </div>
          @if($staff && $q->writeback)<form action="{{ url('admin/salesforce/review/push') }}" method="POST">@csrf<button class="rv-btn neutral sm">Send them now</button></form>@endif
        </div>
      @endif

      <div class="rv-tiles" data-tour="tiles">
        @foreach($q->tiles as $t)
          <a class="rv-tile t-{{ $t->key }} {{ $t->key === $q->tile ? 'active' : '' }}" href="{{ $tileUrl($t->key) }}"><div class="d-flex align-items-center"><div><div class="n">{{ number_format($t->count) }}</div><div class="l">{{ $t->label }}</div></div><i class="fas {{ $tileIcons[$t->key] ?? 'fa-circle' }} ml-auto" style="font-size:1.5rem;opacity:.25;"></i></div></a>
        @endforeach
      </div>

      <form method="GET" action="{{ url($base) }}" class="rv-card" data-tour="filters">
        <input type="hidden" name="tile" value="{{ $q->tile }}">
        <div class="rv-filters">
          <div style="flex:2 1 200px;"><label>Search</label><input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm" placeholder="Name, e-mail, hospital…"></div>
          <div style="flex:1 1 150px;"><label>Programme</label>
            <select name="programme" class="form-control form-control-sm"><option value="">All</option>@foreach($q->options->programmes as $p)<option value="{{ $p }}" @selected(($filters['programme'] ?? '') === $p)>{{ $p }}</option>@endforeach</select></div>
          <div style="flex:1 1 170px;"><label>Hospital</label>
            <select name="hospital" class="form-control form-control-sm"><option value="">All</option>@foreach($q->options->hospitals as $h)<option value="{{ $h }}" @selected(($filters['hospital'] ?? '') === $h)>{{ $h }}</option>@endforeach</select></div>
          <div style="flex:0 1 90px;"><label>Intake</label>
            <select name="year" class="form-control form-control-sm">@foreach(['2027' => '2027', '2026' => '2026', 'all' => 'All'] as $v => $l)<option value="{{ $v }}" @selected(($filters['year'] ?? '2027') === (string) $v)>{{ $l }}</option>@endforeach</select></div>
          <div style="flex:0 1 170px;"><label>Order</label>
            <select name="sort" class="form-control form-control-sm"><option value="">Waiting longest first</option><option value="newest" @selected(($filters['sort'] ?? '') === 'newest')>Newest first</option></select></div>
          <label class="rv-late"><input type="checkbox" name="late" value="1" @checked(!empty($filters['late']))> Late (over {{ $late }} days)</label>
          <div class="ml-auto d-flex" style="gap:.4rem;"><button class="rv-btn brand sm"><i class="fas fa-filter"></i>Apply</button><a href="{{ url($base) }}" class="rv-btn neutral sm">Reset</a></div>
        </div>
      </form>

      @if($grouped)
        <select class="form-control rv-co-select" id="rvCoSelect">
          <option value="">All countries ({{ $rows->count() }})</option>
          @foreach($groups as $country => $g)<option value="{{ $country }}">{{ $country }} ({{ $g->count() }})</option>@endforeach
        </select>
      @endif

      <div class="{{ $grouped ? 'rv-split-view' : '' }}">
        @if($grouped)
          <aside class="rv-card rv-rail" data-tour="countries">
            <div class="rv-card-head"><span><i class="fas fa-globe-africa mr-1"></i>Countries</span><span class="text-muted" style="text-transform:none;letter-spacing:0;font-weight:600;">{{ $groups->count() }}</span></div>
            <div class="rv-rail-search"><input type="search" class="form-control form-control-sm" id="rvCoSearch" placeholder="Find a country…"></div>
            <div class="rv-rail-list">
              <button type="button" class="rv-co all active" data-c=""><div class="top"><i class="fas fa-layer-group" style="color:var(--rv-brand-text);"></i><span class="name">All countries</span><span class="cnt">{{ $rows->count() }}</span></div></button>
              @foreach($groups as $country => $g)
                @php($lateN = $g->filter(fn ($r) => ($r->waiting_days ?? 0) > $late)->count())
                <button type="button" class="rv-co" data-c="{{ $country }}" data-name="{{ strtolower($country) }}">
                  <div class="top"><span class="name">{{ $country }}</span><span class="cnt">{{ $g->count() }}</span></div>
                  <div class="bar" style="width:{{ max(8, round($g->count() / $maxCount * 100)) }}%;"><i style="width:{{ 100 - ($g->count() ? round($lateN / $g->count() * 100) : 0) }}%"></i><i class="late" style="width:{{ $g->count() ? round($lateN / $g->count() * 100) : 0 }}%"></i></div>
                  @if($lateN)<div class="sub"><b>{{ $lateN }} late</b> · longest {{ $g->max('waiting_days') }} d</div>@endif
                </button>
              @endforeach
            </div>
          </aside>
        @endif

        <div class="rv-card" style="margin:0;" data-tour="table">
          <div class="rv-listhead">
            <span id="rvListTitle">{{ $grouped ? 'All countries' : ($staff ? 'All countries' : implode(' · ', $q->countries ?? [])) }}</span><small id="rvListCount">{{ number_format($q->total) }} application(s)</small>
            @if($grouped)<span class="ml-auto d-flex align-items-center" style="gap:.5rem;"><span class="rv-seg" title="Show the list in one piece or under each country"><button type="button" class="on" data-view="grouped">By country</button><button type="button" data-view="flat">One list</button></span><span class="d-flex" id="rvFold" style="gap:.3rem;"><button type="button" class="rv-btn neutral xs" id="rvExpand">Open all</button><button type="button" class="rv-btn neutral xs" id="rvCollapse">Close all</button></span></span>@endif
          </div>
          <div class="table-responsive">
            <table class="rv-table {{ $grouped ? '' : 'nogroups' }}" id="rvTable">
              <thead><tr><th class="rv-n" title="Number on this screen">#</th>
                <th class="rv-sortable" data-k="name">Applicant<i class="fas fa-sort"></i></th>
                <th class="rv-sortable rv-col-country" data-k="country">Country<i class="fas fa-sort"></i></th>
                <th class="rv-sortable" data-k="programme">Programme<i class="fas fa-sort"></i></th>
                <th class="rv-sortable" data-k="hospital">Hospital<i class="fas fa-sort"></i></th>
                <th class="rv-sortable" data-k="waiting" data-num="1">Waiting<i class="fas fa-sort"></i></th>
                <th class="rv-sortable text-center" data-k="docs" data-num="1" title="Documents">Docs<i class="fas fa-sort"></i></th>
                <th class="rv-sortable" data-k="stage">Stage<i class="fas fa-sort"></i></th><th></th></tr></thead>
              @forelse($groups as $country => $g)
                <tbody class="rv-grp" data-c="{{ $country }}">
                  @if($grouped)
                    <tr class="rv-group"><td colspan="9"><i class="fas fa-chevron-down mr-2 rv-caret" style="color:var(--rv-muted);"></i>{{ $country }} <span class="text-muted font-weight-normal">· {{ $g->count() }} application(s)@php($oldest = $g->max('waiting_days'))@if($oldest !== null), longest waiting {{ $oldest }} d @endif</span></td></tr>
                  @endif
                  @foreach($g as $r)
                    @php($href = url($base . '/' . $r->id) . '?' . http_build_query($ctx + ['tile' => $q->tile]))
                    <tr class="rv-row" data-href="{{ $href }}" data-c="{{ $country }}" data-name="{{ strtolower($r->applicant_name ?: $r->name) }}" data-country="{{ strtolower($country) }}" data-programme="{{ strtolower($r->programme_name) }}" data-hospital="{{ strtolower($r->hospital_name) }}" data-waiting="{{ $r->waiting_days ?? -1 }}" data-docs="{{ $r->file_count ?? -1 }}" data-stage="{{ strtolower($r->effective_stage) }}">
                      <td class="rv-n"></td>
                      <td><strong>{{ $r->applicant_name ?: $r->name }}</strong><div class="small text-muted">{{ $r->applicant_email }}</div></td>
                      <td class="rv-col-country">{{ $country }}</td>
                      <td>{{ $r->programme_name }}</td>
                      <td style="min-width:9rem;">{{ $r->hospital_name }}</td>
                      <td data-order="{{ $r->waiting_days }}"><span class="rv-wait {{ ($r->waiting_days ?? 0) > $late ? 'late' : (($r->waiting_days ?? 0) > 7 ? 'soon' : '') }}">{{ $r->waiting_days !== null ? $r->waiting_days . ' d' : '—' }}</span><div class="small text-muted">{{ $r->date_of_application ? \Carbon\Carbon::parse($r->date_of_application)->format('d M Y') : '' }}</div></td>
                      <td class="text-center">@if($r->file_count === null)<span class="text-muted">—</span>@elseif($r->file_count === 0)<span class="font-weight-bold" style="color:var(--rv-bad-fg);" title="Nothing uploaded">0</span>@else<i class="far fa-file-alt text-muted"></i> {{ $r->file_count }}@endif</td>
                      <td><span class="rv-pill {{ $pill($r->effective_stage) }}">{{ $r->effective_stage }}</span>
                        @if($r->decision)<div><span class="rv-mine {{ $r->decision->status === 'failed' ? 'bad' : '' }}">{{ $r->decision->status === 'failed' ? 'Not sent: ' . \Illuminate\Support\Str::limit($r->decision->error, 60) : ($decisionLabel[$r->decision->decision] ?? $r->decision->decision) . ($q->writeback ? ' · sending' : ' · saved') }}</span></div>@endif</td>
                      <td class="text-right"><a href="{{ $href }}" class="rv-btn neutral sm icon" title="Review"><i class="fas fa-chevron-right"></i></a></td>
                    </tr>
                  @endforeach
                </tbody>
              @empty
                <tbody><tr><td colspan="9"><div class="rv-empty"><i class="fas fa-check-circle"></i>Nothing here{{ ($q->tile ?? 'todo') === 'todo' ? ' — every application has been looked at.' : '.' }}</div></td></tr></tbody>
              @endforelse
            </table>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>
<div class="rv-toast" id="rvToast" style="display:none"><span id="rvToastText"></span><a id="rvToastUndo">Undo</a></div>

@if($staff)
<div id="rvRemind" class="rv-modal" hidden>
  <div class="rv-modal-in" role="dialog" aria-modal="true" aria-labelledby="rvRemindT">
    <div class="rv-modal-h"><h5 id="rvRemindT"><i class="fas fa-bell"></i> Remind reviewers</h5><button type="button" class="rv-x" data-close aria-label="Close">&times;</button></div>
    <div class="rv-modal-b">
      <p class="rv-hint" style="margin-top:0">Each country below has applications waiting for review. The e-mail tells them to log in, <strong>choose their role</strong> and review. Where a country has no Country Representative with a login, the Programme Directors of the hospitals concerned are reminded instead. Nothing is sent until you press <em>Send</em>.</p>
      <div id="rvRemindList" class="rv-rlist">Loading…</div>
      <div id="rvRemindNobody" class="rv-hint" style="display:none"></div>
      <label class="rv-lbl" for="rvRemindSub">Subject</label>
      <input id="rvRemindSub" class="rv-in" type="text" maxlength="250">
      <label class="rv-lbl" for="rvRemindBody">E-mail (HTML). <span class="rv-hint">[Name] and @{{number}} are filled in per person; {country}, {role}, {login}, {guide}, {for} per country.</span></label>
      <textarea id="rvRemindBody" class="rv-in" rows="11" style="font-family:ui-monospace,monospace;font-size:.78rem"></textarea>
      <div id="rvRemindMsg" class="rv-hint" style="margin-top:.5rem"></div>
    </div>
    <div class="rv-modal-f">
      <label class="rv-hint" style="margin-right:auto"><input type="checkbox" id="rvRemindAgain"> Send even if reminded in the last 12 hours</label>
      <button type="button" class="rv-btn neutral sm" id="rvRemindTest"><i class="far fa-paper-plane"></i>Send me a test</button>
      <button type="button" class="rv-btn brand sm" id="rvRemindSend"><i class="fas fa-paper-plane"></i>Send reminders</button>
    </div>
  </div>
</div>
<style>
  .rv-modal[hidden]{display:none} .rv-modal{position:fixed;inset:0;z-index:2000;background:rgba(0,0,0,.5);display:flex;align-items:flex-start;justify-content:center;overflow:auto;padding:4vh 1rem}
  .rv-modal-in{background:var(--rv-card,#fff);color:var(--rv-text,#222);border:1px solid var(--rv-line,#ddd);border-radius:.8rem;width:min(820px,100%);box-shadow:0 20px 50px rgba(0,0,0,.3)}
  .rv-modal-h,.rv-modal-f{display:flex;align-items:center;gap:.5rem;padding:.8rem 1.1rem;border-bottom:1px solid var(--rv-line,#ddd)} .rv-modal-f{border-bottom:0;border-top:1px solid var(--rv-line,#ddd);flex-wrap:wrap}
  .rv-modal-h h5{margin:0;font-weight:700;flex:1} .rv-x{background:none;border:0;font-size:1.6rem;line-height:1;color:inherit;cursor:pointer} .rv-modal-b{padding:1rem 1.1rem}
  .rv-rlist{border:1px solid var(--rv-line,#ddd);border-radius:.5rem;max-height:240px;overflow:auto;margin-bottom:.8rem}
  .rv-rrow{display:flex;gap:.6rem;align-items:flex-start;padding:.5rem .7rem;border-bottom:1px solid var(--rv-line,#ddd)} .rv-rrow:last-child{border-bottom:0} .rv-rrow small{display:block;color:var(--rv-muted,#777)}
  .rv-lbl{display:block;font-weight:700;margin:.6rem 0 .25rem;font-size:.85rem} .rv-in{width:100%;border:1px solid var(--rv-line,#ccc);border-radius:.4rem;padding:.4rem .6rem;background:var(--rv-card,#fff);color:inherit}
  .rv-hint{color:var(--rv-muted,#777);font-size:.82rem;font-weight:400}
</style>
@endif
@endsection

@push('scripts')
<script>
(function () {
  var $ = window.jQuery, pick = '', view = 'grouped', sortKey = '', sortDir = 1;
  var $table = $('#rvTable'), $rows = $('tr.rv-row').each(function (i) { $(this).data('i', i); });
  var $flat = $('<tbody id="rvFlat" style="display:none"></tbody>').appendTo($table);
  $(document).on('click', 'tr.rv-row', function (e) { if (!$(e.target).closest('a').length) location = $(this).data('href'); });

  function cmp(a, b) {
    var x = $(a).data(sortKey), y = $(b).data(sortKey), num = $('th[data-k="' + sortKey + '"]').data('num');
    var r = num ? (+x) - (+y) : String(x).localeCompare(String(y), undefined, { numeric: true });
    return r === 0 ? $(a).data('i') - $(b).data('i') : r * sortDir;
  }
  function ordered(list) { return sortKey ? list.slice().sort(cmp) : list.slice().sort(function (a, b) { return $(a).data('i') - $(b).data('i'); }); }

  // one place decides what is shown, in which order and with which number
  function apply() {
    var all = $rows.get(), n = 0;
    $table.toggleClass('flat', view === 'flat');
    if (view === 'flat') {
      $('.rv-grp').hide(); $flat.show().append(ordered(all));
      $rows.each(function () { $(this).toggle(pick === '' || $(this).data('c') === pick); });
    } else {
      $flat.hide();
      $('.rv-grp').each(function () {
        var tb = $(this), c = tb.data('c'), on = pick === '' || c === pick, closed = tb.hasClass('closed');
        tb.toggle(on); tb.find('.rv-group').toggle(pick === '');
        tb.append(ordered(all.filter(function (r) { return $(r).data('c') === c; })));
        tb.find('.rv-row').toggle(!closed);
      });
    }
    $('#rvFold').toggle(view === 'grouped' && pick === '');
    $table.find('tbody:visible .rv-row:visible').each(function () { $(this).find('.rv-n').text(++n); });
    // "collapsed" rows keep a number too, so counting follows what is filtered, not what is folded
    var total = $rows.filter(function () { return pick === '' || $(this).data('c') === pick; }).length;
    $('#rvListTitle').text(pick === '' ? 'All countries' : pick); $('#rvListCount').text(total + ' application(s)');
    var first = $table.find('.rv-row:visible').first().data('href'); if (first) $('#rvStart').attr('href', first);
  }

  // sorting: click a heading; again to reverse; a third time to go back to the order it came in
  $('th.rv-sortable').on('click', function () {
    var k = $(this).data('k'), num = $(this).data('num'), first = num ? -1 : 1;
    if (sortKey !== k) { sortKey = k; sortDir = first; } else if (sortDir === first) { sortDir = -first; } else { sortKey = ''; sortDir = 1; }
    $('th.rv-sortable').removeClass('on').find('i').attr('class', 'fas fa-sort');
    if (sortKey) $(this).addClass('on').find('i').attr('class', 'fas fa-sort-' + (num ? (sortDir === -1 ? 'amount-down' : 'amount-up') : (sortDir === 1 ? 'alpha-down' : 'alpha-up')));
    apply();
  });
  $('.rv-seg button').on('click', function () { view = $(this).data('view'); $('.rv-seg button').removeClass('on'); $(this).addClass('on'); apply(); });

  $('.rv-group').on('click', function () { var tb = $(this).closest('tbody'); tb.toggleClass('closed'); $(this).find('.rv-caret').toggleClass('fa-chevron-down fa-chevron-right'); apply(); });
  $('#rvExpand').on('click', function () { $('.rv-grp.closed').removeClass('closed').find('.rv-caret').attr('class', 'fas fa-chevron-down mr-2 rv-caret'); apply(); });
  $('#rvCollapse').on('click', function () { $('.rv-grp').addClass('closed').find('.rv-caret').attr('class', 'fas fa-chevron-right mr-2 rv-caret'); apply(); });

  // choose a country: only its applications are shown (the list is already here, nothing reloads)
  function choose(c) {
    pick = c;
    $('.rv-co').removeClass('active').filter(function () { return $(this).data('c') === c; }).addClass('active');
    $('#rvCoSelect').val(c);
    apply();
    try { history.replaceState(null, '', c ? '#' + encodeURIComponent(c) : location.pathname + location.search); } catch (e) {}
  }
  $('.rv-co').on('click', function () { choose($(this).data('c')); });
  $('#rvCoSelect').on('change', function () { choose($(this).val()); });
  $('#rvCoSearch').on('input', function () { var t = this.value.toLowerCase(); $('.rv-co[data-name]').each(function () { $(this).toggle($(this).data('name').indexOf(t) > -1); }); });
  if (location.hash.length > 1) { var h = decodeURIComponent(location.hash.slice(1)); if ($('.rv-co').filter(function () { return $(this).data('c') === h; }).length) pick = h; }
  $('.rv-co').removeClass('active').filter(function () { return $(this).data('c') === pick; }).addClass('active'); $('#rvCoSelect').val(pick);
  apply();

  // after a decision the application sends you back here: say what happened, and keep Undo within reach
  (function () {
    var t = sessionStorage.getItem('rvToast'); if (!t) return;
    sessionStorage.removeItem('rvToast'); t = JSON.parse(t);
    var box = document.getElementById('rvToast'), u = document.getElementById('rvToastUndo');
    document.getElementById('rvToastText').textContent = t.text; box.style.display = 'flex'; if (t.bad) box.style.background = '#991b1b';
    if (t.review && t.undoUrl) {
      u.onclick = function () {
        fetch(t.undoUrl + '/' + t.review, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': t.csrf, 'X-Requested-With': 'XMLHttpRequest' } })
          .then(function (r) { return r.json(); }).then(function (j) {
            sessionStorage.setItem('rvToast', JSON.stringify({ text: j.cancelled ? 'Taken back: ' + t.name : 'It has already reached Salesforce and cannot be taken back here.', bad: !j.cancelled }));
            location.href = t.back || location.href;
          });
      };
    } else { u.style.display = 'none'; }
    setTimeout(function () { box.style.display = 'none'; }, 12000);
  })();
})();
</script>

@if($staff)
@push('scripts')
<script>
(function () {
  var root = document.getElementById('rvRemind'); if (!root) return;
  var csrf = document.querySelector('meta[name="csrf-token"]'); csrf = csrf ? csrf.content : '{{ csrf_token() }}';
  var list = document.getElementById('rvRemindList'), msg = document.getElementById('rvRemindMsg'), loaded = false;
  var esc = function (t) { return String(t == null ? '' : t).replace(/[&<>"]/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]; }); };
  function say(t, bad) { msg.textContent = t || ''; msg.style.color = bad ? '#b42318' : ''; }
  function open() { root.hidden = false; if (!loaded) load(); }
  function close() { root.hidden = true; }
  document.getElementById('rvRemindBtn').addEventListener('click', open);
  root.addEventListener('click', function (e) { if (e.target === root || e.target.closest('[data-close]')) close(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !root.hidden) close(); });

  function load() {
    fetch('{{ url('admin/salesforce/review/reminders') }}', { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      loaded = true;
      document.getElementById('rvRemindSub').value = d.template.subject; document.getElementById('rvRemindBody').value = d.template.body;
      list.innerHTML = (d.groups || []).map(function (g) {
        var who = g.recipients.map(function (r) { return esc(r.name) + ' &lt;' + esc(r.to) + '&gt;'; }).join('; ');
        return '<label class="rv-rrow"><input type="checkbox" value="' + esc(g.key) + '"' + (g.recent ? '' : ' checked') + '><span><b>' + esc(g.country) + '</b> · ' + g.waiting + ' waiting' + (g.late ? ' (' + g.late + ' late)' : '') +
          ' · <em>' + (g.kind === 'country_rep' ? 'Country Representative' : 'Programme Director') + '</em><small>' + who + '</small><small>' + (g.last_reminded_at ? 'Last reminded ' + esc(g.last_reminded_at) : 'Not reminded yet') + (g.recent ? ' — within the last ' + d.quiet_hours + ' hours' : '') + '</small></span></label>';
      }).join('') || '<div class="rv-rrow">Nobody has applications waiting.</div>';
      var nb = document.getElementById('rvRemindNobody');
      if ((d.nobody || []).length) { nb.style.display = ''; nb.innerHTML = '<i class="fas fa-exclamation-triangle"></i> No one to remind (no Country Representative or Programme Director with a login): ' + d.nobody.map(function (n) { return esc(n.country) + ' (' + n.waiting + ')'; }).join(', '); }
    }).catch(function () { list.textContent = 'Could not load the countries.'; });
  }

  function post(test) {
    var keys = [].slice.call(list.querySelectorAll('input:checked')).map(function (i) { return i.value; });
    if (!keys.length) { say('Choose at least one country.', true); return; }
    if (!test && !confirm('Send the reminder to ' + keys.length + ' countr' + (keys.length === 1 ? 'y' : 'ies') + ' now?')) return;
    say(test ? 'Sending a test to you…' : 'Sending…');
    fetch('{{ url('admin/salesforce/review/reminders') }}', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
      body: JSON.stringify({ keys: keys, subject: document.getElementById('rvRemindSub').value, body: document.getElementById('rvRemindBody').value, test: test, again: document.getElementById('rvRemindAgain').checked }) })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (x) {
        if (!x.ok) { say(x.j.message || 'Could not send.', true); return; }
        var t = test ? 'A test e-mail was sent to you.' : x.j.sent + ' e-mail(s) queued to ' + x.j.groups + ' countr' + (x.j.groups === 1 ? 'y' : 'ies') + '.';
        if ((x.j.skipped || []).length) t += ' Skipped (reminded recently): ' + x.j.skipped.map(function (s) { return s.country; }).join(', ') + '.';
        say(t); if (!test) { loaded = false; setTimeout(load, 800); }
      }).catch(function () { say('Could not send.', true); });
  }
  document.getElementById('rvRemindTest').addEventListener('click', function () { post(true); });
  document.getElementById('rvRemindSend').addEventListener('click', function () { post(false); });
})();
</script>
@endpush
@endif
@include('review._tour', ['page' => 'queue', 'staff' => $staff])
@endpush
