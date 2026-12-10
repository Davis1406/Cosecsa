{{-- Certify a document: upload a certificate (PDF, JPG or PNG), then place the Certified True Copy stamp on it. --}}
@extends('layout.app')

@section('content')
<div class="content-wrapper">
  <section class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-8">
          <h1 class="mb-0" style="font-size:1.35rem;">Certify a Document</h1>
          <p class="text-muted mb-0" style="font-size:.85rem;">Upload a certificate or any document, place the Certified True Copy stamp and date on it, then download it or share it with the Country Co-ordinators.</p>
        </div>
        <div class="col-sm-4 text-right"><a href="{{ url('admin/transcripts') }}" class="btn btn-sm btn-cosecsa-dark"><i class="fas fa-arrow-left mr-1"></i> Transcripts</a></div>
      </div>
    </div>
  </section>

  <div class="col-md-12">@include('_message')</div>

  <section class="content">
    <div class="container-fluid">
      @if($canManage)
      <div class="card">
        <div class="card-header"><h3 class="card-title mb-0">Upload a document</h3></div>
        <form method="post" action="{{ url('admin/transcripts/documents') }}" enctype="multipart/form-data" id="docForm">
          @csrf
          <div class="card-body">
            @if($errors->any())<div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>@endif
            <div class="form-row">
              <div class="form-group col-lg-4">
                <label class="small mb-1" for="docFile">File <span class="text-muted">(PDF, JPG or PNG, 15 MB at most)</span></label>
                <input type="file" name="file" id="docFile" class="form-control-file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
              </div>
              <div class="form-group col-lg-4">
                <label class="small mb-1" for="docTitle">What it is <span class="text-muted">(optional)</span></label>
                <input type="text" name="title" id="docTitle" class="form-control form-control-sm" maxlength="150" value="{{ old('title') }}" placeholder="For example: MCS Certificate">
              </div>
              <div class="form-group col-lg-4">
                <label class="small mb-1" for="docHolder">Whose it is <span class="text-muted">(optional)</span></label>
                <input type="text" name="holder_name" id="docHolder" class="form-control form-control-sm" maxlength="150" value="{{ old('holder_name') }}" placeholder="Name on the document">
              </div>
            </div>
          </div>
          <div class="card-footer">
            <button type="submit" class="btn btn-cosecsa" id="docGo"><i class="fas fa-upload mr-1"></i> Upload and place the stamp</button>
            <span class="small text-muted ml-2">Your upload is kept as it is; the certified copy is a new file.</span>
          </div>
        </form>
      </div>
      @endif

      <div class="card">
        <div class="card-header"><h3 class="card-title mb-0">Uploaded documents</h3></div>
        <div class="card-body p-0 table-responsive">
          <table class="table table-hover mb-0">
            <thead class="thead-light"><tr><th>Document</th><th>Pages</th><th>Uploaded</th><th>Certified copies</th><th class="text-right"></th></tr></thead>
            <tbody>
              @forelse($documents as $d)
                <tr>
                  <td><strong>{{ $d['title'] ?: $d['original_name'] }}</strong>@if($d['holder_name']) <span class="text-muted">— {{ $d['holder_name'] }}</span>@endif<div class="small text-muted">{{ $d['original_name'] }}</div></td>
                  <td>{{ $d['pages'] }}</td>
                  <td class="text-nowrap">{{ \Illuminate\Support\Carbon::parse($d['created_at'])->format('d M Y') }}<div class="small text-muted">{{ $d['by'] ?? '' }}</div></td>
                  <td>@if($d['copies']) <span class="badge badge-success">{{ $d['copies'] }}</span> <span class="small text-muted">last {{ \Illuminate\Support\Carbon::parse($d['last_certified'])->format('d M Y') }}</span>@else <span class="text-muted">none yet</span>@endif</td>
                  <td class="text-right"><a href="{{ url('admin/transcripts/documents/'.$d['id']) }}" class="btn btn-sm btn-outline-secondary">Open</a></td>
                </tr>
              @empty
                <tr><td colspan="5" class="text-muted p-3">No document has been uploaded yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </section>
</div>
@endsection

@push('scripts')
<script>
  document.getElementById('docForm')?.addEventListener('submit', function () {
    var b = document.getElementById('docGo'); b.disabled = true; b.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Uploading…';
  });
</script>
@endpush
