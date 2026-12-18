@extends('layout.app')

@section('content')
  <div class="content-wrapper">
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2 align-items-center">
          <div class="col-sm-6"><h1 style="font-size:1.4rem;">Sent Letters Report</h1></div>
          <div class="col-sm-6 text-right">
            <a href="{{ url('admin/letters') }}" class="btn btn-cosecsa-outline"><i class="fas fa-arrow-left mr-1"></i> Back</a>
          </div>
        </div>
      </div>
    </section>

    <section class="content">
      <div class="container-fluid">
        @include('_message')

        <div class="card">
          <div class="card-body">
            <form method="GET" action="{{ url('admin/letters/report') }}" class="form-row align-items-end">
              <div class="form-group col-md-3">
                <label>Template</label>
                <select name="template_id" class="form-control">
                  <option value="">All</option>
                  @foreach($templates as $t)
                    <option value="{{ $t->id }}" {{ ($filters['template_id'] ?? '') == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="form-group col-md-2">
                <label>Status</label>
                <select name="status" class="form-control">
                  <option value="">All</option>
                  <option value="sent" {{ ($filters['status'] ?? '') == 'sent' ? 'selected' : '' }}>Sent</option>
                  <option value="failed" {{ ($filters['status'] ?? '') == 'failed' ? 'selected' : '' }}>Failed</option>
                </select>
              </div>
              <div class="form-group col-md-3">
                <label>Search</label>
                <input type="text" name="search" class="form-control" value="{{ $filters['search'] ?? '' }}" placeholder="Name or email">
              </div>
              <div class="form-group col-md-2">
                <div class="custom-control custom-checkbox mb-2">
                  <input type="checkbox" class="custom-control-input" id="chkChanged" name="changed" value="1" {{ !empty($filters['changed']) ? 'checked' : '' }}>
                  <label class="custom-control-label" for="chkChanged" title="Only letters whose person now has different details (changed in Salesforce, or updated since the letter was sent)">Details changed</label>
                </div>
              </div>
              <div class="form-group col-md-2">
                <button type="submit" class="btn btn-cosecsa-outline">Filter</button>
              </div>
            </form>
          </div>
        </div>

        @php($canManage = Auth::user()->hasPermission('letters.manage'))
        @if(($peopleToUpdate ?? 0) > 0)
          <div class="alert alert-warning d-flex flex-wrap align-items-center py-2" style="gap:.6rem; font-size:.88rem;">
            <span><i class="fas fa-cloud-download-alt mr-1"></i> <strong>{{ $peopleToUpdate }}</strong> {{ $peopleToUpdate === 1 ? 'person has' : 'people have' }} newer details in Salesforce than the letter they were sent (name, hospital, programme…). Update them, then send their letters again.</span>
            <a href="{{ url('admin/letters/report?changed=1') }}" class="btn btn-sm btn-outline-secondary ml-auto">Show them</a>
            @if($canManage)<button type="button" class="btn btn-sm btn-cosecsa" id="btnSyncAll"><i class="fas fa-sync-alt mr-1"></i> Update all from Salesforce</button>@endif
          </div>
        @endif

        <div class="card">
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table table-striped table-sm">
                <thead>
                  <tr><th>Recipient</th><th>Email</th><th>Template</th><th>Sent By</th><th>When</th><th>Status</th><th>Details</th><th></th></tr>
                </thead>
                <tbody>
                  @foreach($rows as $r)
                    <tr>
                      <td>{{ $r->recipient_name }}</td>
                      <td>{{ $r->recipient_email ?: '—' }}</td>
                      <td>{{ $r->template->name ?? '—' }}</td>
                      <td>{{ $r->dispatch->sender->name ?? '—' }}</td>
                      <td>{{ $r->sent_at?->format('d M Y, H:i') }}</td>
                      <td>
                        <span class="badge {{ $r->status === 'sent' ? 'badge-success' : 'badge-danger' }}">{{ ucfirst($r->status) }}</span>
                      </td>
                      <td style="min-width:15rem;">@if(!empty($r->details))@include('letters._details', ['d' => $r->details, 'compact' => true])@else<span class="text-muted">—</span>@endif</td>
                      <td class="text-nowrap">
                        @if($canManage && !empty($r->details))
                          @if(collect($r->details->pending ?? [])->contains(fn ($c) => !empty($c->can_apply)))
                            <button type="button" class="btn btn-sm btn-cosecsa btn-sync" data-id="{{ $r->id }}" title="Bring the new details from Salesforce onto the profile"><i class="fas fa-sync-alt mr-1"></i> Update</button>
                          @endif
                          <button type="button" class="btn btn-sm btn-outline-secondary btn-resend" data-id="{{ $r->id }}" data-email="{{ $r->recipient_email }}" title="Send this letter again with the details on the profile today"><i class="fas fa-paper-plane mr-1"></i> Send again</button>
                        @endif
                        @if($r->pdf_path)
                          <a href="{{ url('admin/letters/sent/'.$r->id.'/view') }}" class="btn btn-sm btn-cosecsa-outline" title="Open the letter"><i class="fas fa-eye"></i></a>
                          <a href="{{ url('admin/letters/sent/'.$r->id.'/download') }}" class="btn btn-sm btn-cosecsa-outline">
                            <i class="fas fa-file-pdf mr-1"></i> PDF
                          </a>
                        @endif
                      </td>
                    </tr>
                  @endforeach
                  @if($rows->isEmpty())
                    <tr><td colspan="8" class="text-center text-muted py-3">No letters found.</td></tr>
                  @endif
                </tbody>
              </table>
            </div>
          </div>
          <div class="card-footer">{{ $rows->links() }}</div>
        </div>
      </div>
    </section>
  </div>
  @include('letters._resend_modal')
@endsection

@push('scripts')
<script>
  (function () {
    function post(url, btn, done) {
      if (btn) btn.disabled = true;
      fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': @json(csrf_token()), 'Accept': 'application/json' } })
        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
        .then(function (x) { alert((x.j && x.j.message) || (x.ok ? 'Done.' : 'That did not work.')); if (x.ok) done(); else if (btn) btn.disabled = false; })
        .catch(function () { alert('No answer from the server.'); if (btn) btn.disabled = false; });
    }
    document.querySelectorAll('.btn-sync').forEach(function (b) {
      b.addEventListener('click', function () { post(@json(url('admin/letters/sent')) + '/' + b.dataset.id + '/sync-details', b, function () { location.reload(); }); });
    });
    var all = document.getElementById('btnSyncAll');
    if (all) all.addEventListener('click', function () {
      if (!confirm('Bring the newer Salesforce details (name, hospital, programme, …) onto every profile that differs?\n\nNothing is e-mailed: you send the letters again yourself afterwards.')) return;
      post(@json(url('admin/letters/sync-details')), all, function () { location.reload(); });
    });
    document.querySelectorAll('.btn-resend').forEach(function (b) {
      b.addEventListener('click', function () { openLetterResend(parseInt(b.dataset.id, 10), b.dataset.email || '', function () { location.reload(); }); });
    });
  })();
</script>
@endpush
