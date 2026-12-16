@extends('layout.app')

@section('content')
  <div class="content-wrapper">
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2 align-items-center">
          <div class="col-sm-8">
            <h1 style="font-size:1.4rem;">{{ $dispatch->template ?? 'Letter' }} <span class="text-muted" style="font-size:1rem;">— dispatch #{{ $dispatch->id }}</span></h1>
            <p class="text-muted mb-0" style="font-size:.85rem;">
              Sent {{ $dispatch->sent_at?->format('d M Y, H:i') ?? '—' }}
              @if($dispatch->sender) by {{ $dispatch->sender }}@endif
            </p>
          </div>
          <div class="col-sm-4 text-right">
            <a href="{{ url('admin/letters') }}" class="btn btn-cosecsa-outline"><i class="fas fa-arrow-left mr-1"></i> Back</a>
          </div>
        </div>
      </div>
    </section>

    <section class="content">
      <div class="container-fluid">
        @include('_message')

        <div class="row mb-3">
          <div class="col-6 col-md-3">
            <div class="card mb-2"><div class="card-body py-2 text-center">
              <div style="font-size:1.6rem;font-weight:700;color:#155724;">{{ $counts['sent'] ?? 0 }}</div>
              <div class="text-muted" style="font-size:.8rem;">Sent</div>
            </div></div>
          </div>
          <div class="col-6 col-md-3">
            <div class="card mb-2"><div class="card-body py-2 text-center">
              <div style="font-size:1.6rem;font-weight:700;color:{{ ($counts['failed'] ?? 0) > 0 ? '#721c24' : '#6c757d' }};">{{ $counts['failed'] ?? 0 }}</div>
              <div class="text-muted" style="font-size:.8rem;">Failed</div>
            </div></div>
          </div>
          <div class="col-12 col-md-6">
            <div class="card mb-2"><div class="card-body py-2" style="font-size:.85rem;">
              <div><span class="text-muted">Template:</span> {{ $dispatch->template ?? '—' }}
                @if(!empty($dispatch->template_id))
                  <a href="{{ url('admin/letters/' . $dispatch->template_id . '/edit') }}" class="ml-1" title="Open the template"><i class="fas fa-external-link-alt" style="font-size:.7rem;"></i></a>
                @endif
              </div>
              <div><span class="text-muted">Extra attachments:</span>
                @if(count($dispatch->attachments ?? []))
                  {{ collect($dispatch->attachments)->implode(', ') }}
                @else
                  none
                @endif
              </div>
            </div></div>
          </div>
        </div>

        <div class="card">
          <div class="card-header d-flex align-items-center">
            <h3 class="card-title mb-0">Recipients</h3>
            <span class="text-muted ml-2" style="font-size:.85rem;">{{ $recipients->count() }} in this dispatch</span>
          </div>
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table table-striped table-sm mb-0" id="dispatchTable">
                <thead>
                  <tr><th>#</th><th>Recipient</th><th>Email</th><th>Letter date</th><th>Sent</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                  @foreach($recipients as $i => $r)
                    <tr>
                      <td>{{ $i + 1 }}</td>
                      <td>
                        {{ $r->name ?: '—' }}
                        @if($r->edited)<span class="badge badge-light border ml-1" title="The letter was edited after it was sent">edited</span>@endif
                        @if($r->written_on)<span class="badge badge-light border ml-1" title="Written on the PDF after it was sent">written on</span>@endif
                      </td>
                      <td>{{ $r->email ?: '—' }}</td>
                      <td data-order="{{ $r->letter_date?->format('Y-m-d') }}">{{ $r->letter_date?->format('d M Y') ?? '—' }}</td>
                      <td data-order="{{ $r->sent_at?->format('Y-m-d H:i:s') }}">{{ $r->sent_at?->format('d M Y, H:i') ?? '—' }}</td>
                      <td>
                        @if($r->status === 'sent')
                          <span class="badge badge-success">Sent</span>
                          @if(!$r->email)<span class="text-muted" style="font-size:.75rem;" title="No e-mail address: the letter was made but not e-mailed">no e-mail</span>@endif
                        @else
                          <span class="badge badge-danger">Failed</span>
                          @if($r->error)<div class="text-danger" style="font-size:.75rem;">{{ \Illuminate\Support\Str::limit($r->error, 140) }}</div>@endif
                        @endif
                      </td>
                      <td class="text-right text-nowrap">
                        @if($r->status === 'sent')
                          <a href="{{ url('admin/letters/sent/' . $r->id . '/view') }}" class="btn btn-sm btn-cosecsa-outline"><i class="fas fa-eye mr-1"></i> View</a>
                          @if($r->has_pdf)
                            <a href="{{ url('admin/letters/sent/' . $r->id . '/download') }}" class="btn btn-sm btn-cosecsa-outline"><i class="fas fa-file-pdf mr-1"></i> PDF</a>
                          @endif
                        @endif
                      </td>
                    </tr>
                  @endforeach
                  @if($recipients->isEmpty())
                    <tr><td colspan="7" class="text-center text-muted py-3">No recipients were recorded for this dispatch.</td></tr>
                  @endif
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
@endsection
