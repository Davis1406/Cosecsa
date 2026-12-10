{{-- Certified Documents: the certified transcripts that were shared with the signed-in staff member (a Country Co-ordinator, for example). --}}
@extends('layout.app')

@section('content')
<div class="content-wrapper">
  <section class="content-header">
    <div class="container-fluid">
      <h1 class="mb-0" style="font-size:1.35rem;">Certified Documents</h1>
      <p class="text-muted mb-0" style="font-size:.85rem;">Certified true copies of transcripts that were shared with you.</p>
    </div>
  </section>
  <div class="col-md-12">@include('_message')</div>
  <section class="content">
    <div class="container-fluid">
      <div class="card">
        <div class="card-body p-0 table-responsive">
          <table class="table table-hover mb-0">
            <thead class="thead-light"><tr><th>Transcript of</th><th>Certified</th><th>Shared by</th><th>Note</th><th class="text-right"></th></tr></thead>
            <tbody>
              @forelse($documents as $d)
                <tr>
                  <td><strong>{{ $d->full_name }}</strong> @unless($d->opened_at)<span class="badge badge-info">New</span>@endunless</td>
                  <td class="text-nowrap">{{ $d->date_text }}</td>
                  <td>{{ $d->shared_by ?: 'COSECSA' }}<div class="small text-muted">{{ \Carbon\Carbon::parse($d->shared_at)->format('d M Y') }}</div></td>
                  <td class="small">{{ $d->note ?: '–' }}</td>
                  <td class="text-right text-nowrap">
                    <a href="{{ url('admin/certified-documents/'.$d->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="fas fa-eye mr-1"></i> View</a>
                    <a href="{{ url('admin/certified-documents/'.$d->id) }}" download class="btn btn-sm btn-primary"><i class="fas fa-download mr-1"></i> Download</a>
                  </td>
                </tr>
              @empty
                <tr><td colspan="5" class="text-muted p-3">Nothing has been shared with you yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </section>
</div>
@endsection
