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
                        @if($r->status === 'sent')
                          <a href="#" class="dp-open font-weight-bold" data-id="{{ $r->id }}" title="Preview this letter">{{ $r->name ?: '—' }}</a>
                        @else
                          {{ $r->name ?: '—' }}
                        @endif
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
                          <button type="button" class="btn btn-sm btn-cosecsa-outline dp-open" data-id="{{ $r->id }}"><i class="fas fa-eye mr-1"></i> Preview</button>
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

  {{-- The letter as it went out, and its e-mail, without leaving this page --}}
  <div class="modal fade" id="dpModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
      <div class="modal-content">
        <div class="modal-header py-2">
          <h5 class="modal-title"><i class="fas fa-eye mr-1"></i> <span id="dpWho"></span> <small class="text-muted ml-2" id="dpPos"></small></h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body p-0">
          <div class="px-3 pt-2 small" id="dpMeta" style="min-height:3.2em;"></div>
          <div id="dpError" class="alert alert-warning mx-3 mt-2 mb-0 d-none"></div>
          <ul class="nav nav-tabs px-3 pt-1">
            <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#dpLetterPane">Letter</a></li>
            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#dpEmailPane">E-mail</a></li>
          </ul>
          <div class="tab-content">
            <div class="tab-pane fade show active" id="dpLetterPane"><iframe id="dpLetter" title="Letter" sandbox="allow-scripts" style="width:100%;height:70vh;border:0;background:#e9ecef;"></iframe></div>
            <div class="tab-pane fade" id="dpEmailPane"><iframe id="dpEmail" title="E-mail" sandbox style="width:100%;height:70vh;border:0;background:#fff;"></iframe></div>
          </div>
        </div>
        <div class="modal-footer py-2 justify-content-between">
          <div>
            <button type="button" class="btn btn-light" id="dpPrev" title="Previous letter (left arrow)"><i class="fas fa-chevron-left"></i> Previous</button>
            <button type="button" class="btn btn-light" id="dpNext" title="Next letter (right arrow)">Next <i class="fas fa-chevron-right"></i></button>
          </div>
          <div>
            <a href="#" class="btn btn-cosecsa-outline" id="dpPdf"><i class="fas fa-file-pdf mr-1"></i> PDF as sent</a>
            <a href="#" class="btn btn-cosecsa-outline" id="dpFull" title="The full page, where this one letter can be edited or written on"><i class="fas fa-pen mr-1"></i> Edit / write on</a>
            <button type="button" class="btn btn-light" data-dismiss="modal">Close</button>
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
$(function () {
    var SITE = @json(url('/'));
    var ids = $('#dispatchTable .dp-open').filter('button').map(function () { return String($(this).data('id')); }).get();   // the letters that went out, in table order
    var pos = -1, token = 0;
    function esc(s) { return $('<div>').text(s == null ? '' : s).html(); }

    function show(i) {
        if (i < 0 || i >= ids.length) { return; }
        pos = i; var id = ids[i], mine = ++token;
        $('#dpWho').text('Loading…'); $('#dpPos').text(''); $('#dpMeta').empty(); $('#dpError').addClass('d-none');
        $('#dpPrev').prop('disabled', i === 0); $('#dpNext').prop('disabled', i === ids.length - 1);
        $('#dpPdf').attr('href', SITE + '/admin/letters/sent/' + id + '/download');
        $('#dpFull').attr('href', SITE + '/admin/letters/sent/' + id + '/view');
        fetch(SITE + '/admin/letters/sent/' + id + '/peek', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
          .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
          .then(function (res) {
              if (mine !== token) { return; }   // a newer one was asked for meanwhile
              var row = $('#dispatchTable .dp-open[data-id="' + id + '"]').first().closest('tr');
              var name = $.trim(row.find('a.dp-open').first().text());
              $('#dpWho').text(name || 'Letter'); $('#dpPos').text((i + 1) + ' of ' + ids.length);
              if (!res.ok) {
                  $('#dpError').text((res.d && res.d.message) || 'This letter cannot be shown.').removeClass('d-none');
                  document.getElementById('dpLetter').srcdoc = ''; document.getElementById('dpEmail').srcdoc = '';
                  return;
              }
              var d = res.d;
              $('#dpMeta').html('To: <strong>' + esc(d.sent_to || 'no e-mail address') + '</strong><br>Subject: <strong>' + esc(d.subject) + '</strong>'
                  + '<br>Letter dated <strong>' + esc(d.letter_date) + '</strong>, sent ' + esc(d.sent_at || '')
                  + (d.has_edits ? ' <span class="badge badge-light border">edited</span>' : '') + (d.has_annotation ? ' <span class="badge badge-light border">written on</span>' : ''));
              document.getElementById('dpLetter').srcdoc = d.letter_html;
              document.getElementById('dpEmail').srcdoc = d.email_html;
          })
          .catch(function () { if (mine === token) { $('#dpError').text('No connection. The letter could not be loaded.').removeClass('d-none'); } });
    }

    $('#dispatchTable').on('click', '.dp-open', function (e) {
        e.preventDefault();
        var i = ids.indexOf(String($(this).data('id')));
        if (i < 0) { return; }
        $('#dpModal a[href="#dpLetterPane"]').tab('show');
        $('#dpModal').modal('show');
        show(i);
    });
    $('#dpPrev').on('click', function () { show(pos - 1); });
    $('#dpNext').on('click', function () { show(pos + 1); });
    $(document).on('keydown', function (e) {
        if (!$('#dpModal').hasClass('show')) { return; }
        if (e.key === 'ArrowLeft') { show(pos - 1); } else if (e.key === 'ArrowRight') { show(pos + 1); }
    });
    $('#dpModal').on('hidden.bs.modal', function () { token++; document.getElementById('dpLetter').srcdoc = ''; document.getElementById('dpEmail').srcdoc = ''; });
});
</script>
@endpush
