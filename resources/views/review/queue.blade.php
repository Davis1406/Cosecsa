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
    // the Secretariat sees every country: grouped per country, largest group first
    $groups = $staff ? $rows->groupBy(fn ($r) => $r->country ?: 'No country')->sortByDesc(fn ($g) => $g->count()) : collect(['' => $rows]);
@endphp
<div class="content-wrapper" style="background:#f4f6f9;">
  <section class="content">
    <div class="container-fluid" style="padding-top:1rem;">
      @include('_message')
      @include('portal._style')
      @include('review._style')

      <div class="d-flex flex-wrap align-items-center mb-3" style="gap:.5rem;">
        <div>
          <h4 class="mb-0" style="color:#2d2d2d;"><i class="fas fa-clipboard-check mr-2" style="color:#a02626;"></i>Applications to review</h4>
          <div class="text-muted" style="font-size:.85rem;">
            @if($staff) All countries @else {{ implode(' · ', $q->countries ?? []) }} @endif
            @if($q->last_sync) &nbsp;·&nbsp; Salesforce last read {{ \Carbon\Carbon::parse($q->last_sync)->diffForHumans() }} @endif
          </div>
        </div>
        <div class="ml-auto d-flex" style="gap:.5rem;">
          @if($staff)<a href="{{ url('admin/salesforce') }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-list mr-1"></i>Salesforce list</a>@else<a href="{{ url('country-rep/dashboard') }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-home mr-1"></i>Dashboard</a>@endif
          @if($first && ($q->tile ?? 'todo') === 'todo')
            <a href="{{ url($base . '/' . $first->id) . '?' . http_build_query($ctx + ['tile' => 'todo']) }}" class="btn btn-sm font-weight-bold" style="background:#a02626;color:#fff;"><i class="fas fa-play mr-1"></i>Start reviewing</a>
          @endif
        </div>
      </div>

      @if($q->held > 0)
        <div class="alert {{ $q->writeback ? 'alert-warning' : 'alert-info' }} py-2">
          <i class="fas fa-info-circle mr-1"></i>
          @if($staff)
            {{ $q->held }} decision(s) made here {{ $q->writeback ? 'have not reached Salesforce yet (failed, or waiting for the next send).' : 'are saved but not yet written to Salesforce (writing to Salesforce is switched off).' }}
            @if($q->writeback)
              <form action="{{ url('admin/salesforce/review/push') }}" method="POST" class="d-inline ml-2">@csrf<button class="btn btn-sm btn-outline-dark">Send them now</button></form>
            @endif
          @else
            Your {{ $q->held }} decision(s) are saved and counted here. The Secretariat confirms them in Salesforce.
          @endif
        </div>
      @endif

      <div class="rv-tiles">
        @foreach($q->tiles as $t)
          <a class="rv-tile {{ $t->key === $q->tile ? 'active' : '' }}" href="{{ $tileUrl($t->key) }}"><div class="n">{{ number_format($t->count) }}</div><div class="l">{{ $t->label }}</div></a>
        @endforeach
      </div>

      @if($staff && $groups->count() > 1)
        <div class="d-flex flex-wrap align-items-center mb-3" style="gap:.4rem;" id="rvChips">
          <span class="small text-muted mr-1">Countries</span>
          <button type="button" class="rv-chip active" data-c="">All <b>{{ $rows->count() }}</b></button>
          @foreach($groups as $country => $g)<button type="button" class="rv-chip" data-c="{{ $country }}">{{ $country }} <b>{{ $g->count() }}</b></button>@endforeach
          <span class="ml-auto"><button type="button" class="btn btn-xs btn-outline-secondary" id="rvExpand">Open all</button> <button type="button" class="btn btn-xs btn-outline-secondary" id="rvCollapse">Close all</button></span>
        </div>
      @endif

      <form method="GET" action="{{ url($base) }}" class="portal-card">
        <div class="portal-card-body">
          <input type="hidden" name="tile" value="{{ $q->tile }}">
          <div class="form-row align-items-end">
            <div class="col-lg-3 col-md-6 mb-2"><label class="small text-muted mb-0">Search</label><input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm" placeholder="Name, e-mail, hospital…"></div>
            <div class="col-lg-2 col-md-6 mb-2"><label class="small text-muted mb-0">Programme</label>
              <select name="programme" class="form-control form-control-sm"><option value="">All</option>@foreach($q->options->programmes as $p)<option value="{{ $p }}" @selected(($filters['programme'] ?? '') === $p)>{{ $p }}</option>@endforeach</select></div>
            <div class="col-lg-2 col-md-6 mb-2"><label class="small text-muted mb-0">Hospital</label>
              <select name="hospital" class="form-control form-control-sm"><option value="">All</option>@foreach($q->options->hospitals as $h)<option value="{{ $h }}" @selected(($filters['hospital'] ?? '') === $h)>{{ $h }}</option>@endforeach</select></div>
            @if($staff)
            <div class="col-lg-2 col-md-6 mb-2"><label class="small text-muted mb-0">Country</label>
              <select name="country" class="form-control form-control-sm"><option value="">All</option>@foreach($q->options->countries as $c)<option value="{{ $c }}" @selected(($filters['country'] ?? '') === $c)>{{ $c }}</option>@endforeach</select></div>
            @endif
            <div class="col-lg-1 col-md-4 col-6 mb-2"><label class="small text-muted mb-0">Intake</label>
              <select name="year" class="form-control form-control-sm">@foreach(['2027' => '2027', '2026' => '2026', 'all' => 'All'] as $v => $l)<option value="{{ $v }}" @selected(($filters['year'] ?? '2027') === (string) $v)>{{ $l }}</option>@endforeach</select></div>
            <div class="col-lg-2 col-md-4 col-6 mb-2"><label class="small text-muted mb-0">Order</label>
              <select name="sort" class="form-control form-control-sm"><option value="">Waiting longest first</option><option value="newest" @selected(($filters['sort'] ?? '') === 'newest')>Newest first</option></select></div>
            <div class="col-auto mb-2"><div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="late" name="late" value="1" @checked(!empty($filters['late']))><label class="custom-control-label" for="late">Late (over {{ $q->late_after_days }} days)</label></div></div>
            <div class="col-auto mb-2 ml-auto"><button class="btn btn-sm btn-dark"><i class="fas fa-filter mr-1"></i>Apply</button> <a href="{{ url($base) }}" class="btn btn-sm btn-outline-secondary">Reset</a></div>
          </div>
        </div>
      </form>

      <div class="portal-card">
        <div class="table-responsive">
          <table class="table table-hover rv-table">
            <thead><tr><th>Applicant</th><th>Programme</th><th>Hospital</th><th>Waiting</th><th class="text-center">Documents</th><th>Stage</th><th></th></tr></thead>
            @forelse($groups as $country => $g)
              <tbody class="rv-grp" data-c="{{ $country }}">
                @if($staff)
                  <tr class="rv-group"><td colspan="7"><i class="fas fa-chevron-down mr-2 rv-caret"></i><strong>{{ $country }}</strong> <span class="text-muted">· {{ $g->count() }} application(s)@php($oldest = $g->max('waiting_days'))@if($oldest !== null), longest waiting {{ $oldest }} d @endif</span></td></tr>
                @endif
                @foreach($g as $r)
                  @php($href = url($base . '/' . $r->id) . '?' . http_build_query($ctx + ['tile' => $q->tile]))
                  <tr class="rv-row" onclick="if(!event.target.closest('a'))location='{{ $href }}'">
                    <td><strong>{{ $r->applicant_name ?: $r->name }}</strong><div class="small text-muted">{{ $r->applicant_email }}</div></td>
                    <td>{{ $r->programme_name }}<div class="small text-muted">{{ $r->application_level }}</div></td>
                    <td>{{ $r->hospital_name }}</td>
                    <td data-order="{{ $r->waiting_days }}"><span class="rv-wait {{ ($r->waiting_days ?? 0) > $q->late_after_days ? 'late' : (($r->waiting_days ?? 0) > 7 ? 'soon' : '') }}">{{ $r->waiting_days !== null ? $r->waiting_days . ' d' : '—' }}</span><div class="small text-muted">{{ $r->date_of_application ? \Carbon\Carbon::parse($r->date_of_application)->format('d M Y') : '' }}</div></td>
                    <td class="text-center">@if($r->file_count === null)<span class="text-muted">—</span>@elseif($r->file_count === 0)<span class="text-danger font-weight-bold" title="Nothing uploaded">0</span>@else<i class="far fa-file-alt text-muted"></i> {{ $r->file_count }}@endif</td>
                    <td><span class="rv-pill {{ $pill($r->effective_stage) }}">{{ $r->effective_stage }}</span>
                      @if($r->decision)<div><span class="rv-mine {{ $r->decision->status === 'failed' ? 'bad' : '' }}">{{ $r->decision->status === 'failed' ? 'Not sent: ' . \Illuminate\Support\Str::limit($r->decision->error, 60) : ($decisionLabel[$r->decision->decision] ?? $r->decision->decision) . ($q->writeback ? ' · sending' : ' · saved') }}</span></div>@endif</td>
                    <td class="text-right"><a href="{{ $href }}" class="btn btn-sm btn-outline-danger">Review <i class="fas fa-chevron-right ml-1"></i></a></td>
                  </tr>
                @endforeach
              </tbody>
            @empty
              <tbody><tr><td colspan="7"><div class="portal-empty"><i class="fas fa-check-circle"></i>Nothing here{{ ($q->tile ?? 'todo') === 'todo' ? ' — every application has been looked at.' : '.' }}</div></td></tr></tbody>
            @endforelse
          </table>
        </div>
      </div>
      <p class="text-muted small">{{ number_format($q->total) }} application(s). Open one to see its documents, notes and history side by side.</p>
    </div>
  </section>
</div>
@endsection

@push('scripts')
<script>
(function () {
  var $ = window.jQuery;
  $('.rv-group').on('click', function () { var tb = $(this).closest('tbody'); tb.toggleClass('closed'); tb.find('.rv-row').toggle(!tb.hasClass('closed')); $(this).find('.rv-caret').toggleClass('fa-chevron-down fa-chevron-right'); });
  $('#rvChips .rv-chip').on('click', function () { var c = $(this).data('c'); $('#rvChips .rv-chip').removeClass('active'); $(this).addClass('active'); $('.rv-grp').each(function () { $(this).toggle(c === '' || $(this).data('c') === c); }); });
  $('#rvExpand').on('click', function () { $('.rv-grp.closed .rv-group').trigger('click'); });
  $('#rvCollapse').on('click', function () { $('.rv-grp:not(.closed) .rv-group').trigger('click'); });
})();
</script>
@endpush
