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
        <div class="ml-auto d-flex" style="gap:.5rem;">
          @if($staff)<a href="{{ url('admin/salesforce') }}" class="rv-btn neutral sm"><i class="fas fa-list"></i>Salesforce list</a>@else<a href="{{ url('country-rep/dashboard') }}" class="rv-btn neutral sm"><i class="fas fa-home"></i>Dashboard</a>@endif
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

      <div class="rv-tiles">
        @foreach($q->tiles as $t)
          <a class="rv-tile t-{{ $t->key }} {{ $t->key === $q->tile ? 'active' : '' }}" href="{{ $tileUrl($t->key) }}"><div class="d-flex align-items-center"><div><div class="n">{{ number_format($t->count) }}</div><div class="l">{{ $t->label }}</div></div><i class="fas {{ $tileIcons[$t->key] ?? 'fa-circle' }} ml-auto" style="font-size:1.5rem;opacity:.25;"></i></div></a>
        @endforeach
      </div>

      <form method="GET" action="{{ url($base) }}" class="rv-card">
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
          <aside class="rv-card rv-rail">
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

        <div class="rv-card" style="margin:0;">
          <div class="rv-listhead">
            <span id="rvListTitle">{{ $grouped ? 'All countries' : ($staff ? 'All countries' : implode(' · ', $q->countries ?? [])) }}</span><small id="rvListCount">{{ number_format($q->total) }} application(s)</small>
            @if($grouped)<span class="ml-auto d-flex" style="gap:.3rem;"><button type="button" class="rv-btn neutral xs" id="rvExpand">Open all</button><button type="button" class="rv-btn neutral xs" id="rvCollapse">Close all</button></span>@endif
          </div>
          <div class="table-responsive">
            <table class="rv-table">
              <thead><tr><th>Applicant</th><th>Programme</th><th>Hospital</th><th>Waiting</th><th class="text-center" title="Documents">Docs</th><th>Stage</th><th></th></tr></thead>
              @forelse($groups as $country => $g)
                <tbody class="rv-grp" data-c="{{ $country }}">
                  @if($grouped)
                    <tr class="rv-group"><td colspan="7"><i class="fas fa-chevron-down mr-2 rv-caret" style="color:var(--rv-muted);"></i>{{ $country }} <span class="text-muted font-weight-normal">· {{ $g->count() }} application(s)@php($oldest = $g->max('waiting_days'))@if($oldest !== null), longest waiting {{ $oldest }} d @endif</span></td></tr>
                  @endif
                  @foreach($g as $r)
                    @php($href = url($base . '/' . $r->id) . '?' . http_build_query($ctx + ['tile' => $q->tile]))
                    <tr class="rv-row" data-href="{{ $href }}">
                      <td><strong>{{ $r->applicant_name ?: $r->name }}</strong><div class="small text-muted">{{ $r->applicant_email }}</div></td>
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
                <tbody><tr><td colspan="7"><div class="rv-empty"><i class="fas fa-check-circle"></i>Nothing here{{ ($q->tile ?? 'todo') === 'todo' ? ' — every application has been looked at.' : '.' }}</div></td></tr></tbody>
              @endforelse
            </table>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>
@endsection

@push('scripts')
<script>
(function () {
  var $ = window.jQuery, pick = '';
  $(document).on('click', 'tr.rv-row', function (e) { if (!$(e.target).closest('a').length) location = $(this).data('href'); });
  $('.rv-group').on('click', function () { var tb = $(this).closest('tbody'); tb.toggleClass('closed'); tb.find('.rv-row').toggle(!tb.hasClass('closed')); $(this).find('.rv-caret').toggleClass('fa-chevron-down fa-chevron-right'); });
  $('#rvExpand').on('click', function () { $('.rv-grp.closed .rv-group').trigger('click'); });
  $('#rvCollapse').on('click', function () { $('.rv-grp:not(.closed) .rv-group').trigger('click'); });

  // choose a country: only its applications are shown (the list is already here, nothing reloads)
  function choose(c) {
    pick = c;
    $('.rv-co').removeClass('active').filter(function () { return $(this).data('c') === c; }).addClass('active');
    $('#rvCoSelect').val(c);
    var n = 0;
    $('.rv-grp').each(function () {
      var on = c === '' || $(this).data('c') === c; $(this).toggle(on);
      if (on) n += $(this).find('.rv-row').length;
      $(this).find('.rv-group').toggle(c === '');            // a single country needs no heading row
    });
    $('#rvListTitle').text(c === '' ? 'All countries' : c); $('#rvListCount').text(n + ' application(s)');
    var first = $('.rv-grp:visible .rv-row:visible').first().data('href'); if (first) $('#rvStart').attr('href', first);
    try { history.replaceState(null, '', c ? '#' + encodeURIComponent(c) : location.pathname + location.search); } catch (e) {}
  }
  $('.rv-co').on('click', function () { choose($(this).data('c')); });
  $('#rvCoSelect').on('change', function () { choose($(this).val()); });
  $('#rvCoSearch').on('input', function () { var t = this.value.toLowerCase(); $('.rv-co[data-name]').each(function () { $(this).toggle($(this).data('name').indexOf(t) > -1); }); });
  if (location.hash.length > 1) { var h = decodeURIComponent(location.hash.slice(1)); if ($('.rv-co').filter(function () { return $(this).data('c') === h; }).length) choose(h); }
})();
</script>
@endpush
