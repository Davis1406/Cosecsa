@extends('layout.app')

@section('content')
  <div class="content-wrapper">
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2 align-items-center">
          <div class="col-sm-8">
            <h1 style="font-size:1.4rem;">Office-bearers</h1>
            <p class="text-muted mb-0" style="font-size:.85rem;">
              The names printed at the bottom of every college letter and transcript. Change one here and it changes everywhere, with no template to edit.
            </p>
          </div>
          <div class="col-sm-4 text-right">
            <a href="{{ url('admin/letters/letterhead/preview') }}" class="btn btn-cosecsa-outline" target="_blank"><i class="fas fa-eye mr-1"></i> Preview letterhead</a>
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
            <form method="POST" action="{{ url('admin/letters/officers') }}">
              @csrf
              <div class="table-responsive">
                <table class="table table-sm mb-3" style="max-width:900px;">
                  <thead>
                    <tr><th style="width:170px;">Post</th><th style="width:130px;">Title</th><th>Name</th><th style="width:200px;">Country</th><th>Shown as</th></tr>
                  </thead>
                  <tbody>
                    @foreach($posts as $key => $label)
                      @php $o = $officers[$key] ?? ['title' => '', 'name' => '', 'country' => '']; @endphp
                      <tr class="officer-row">
                        <td class="align-middle font-weight-bold">{{ $label }}</td>
                        <td><input type="text" name="officers[{{ $key }}][title]" class="form-control form-control-sm of-title" value="{{ old("officers.$key.title", $o['title']) }}" placeholder="Professor" maxlength="40"></td>
                        <td><input type="text" name="officers[{{ $key }}][name]" class="form-control form-control-sm of-name" value="{{ old("officers.$key.name", $o['name']) }}" required maxlength="120"></td>
                        <td><input type="text" name="officers[{{ $key }}][country]" class="form-control form-control-sm of-country" value="{{ old("officers.$key.country", $o['country']) }}" maxlength="80"></td>
                        <td class="align-middle text-muted of-shown" style="font-size:.85rem;"></td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
              <button type="submit" class="btn btn-cosecsa"><i class="fas fa-save mr-1"></i> Save office-bearers</button>
            </form>
          </div>
        </div>

        <div class="card">
          <div class="card-body" style="font-size:.85rem;">
            <p class="mb-1"><b>Where these names appear</b></p>
            <ul class="mb-2">
              <li>The footer of every <a href="{{ url('admin/letters/letterhead') }}">College Letterhead</a> letter (admission letters, invitation letters, anything on the letterhead).</li>
              <li>The footer of transcripts and certified transcripts (the default transcript template).</li>
            </ul>
            <p class="text-muted mb-0">
              Letters already sent are not rewritten in your mailbox, but opening or re-sending one shows the names as they are now, because a letter is always built from today's settings.
              The name that signs a letter (for example the Registrar on the transcript, or you on an admission letter) is set on that letter template or transcript template, not here.
              A footer you have typed by hand on the letterhead or on a transcript template keeps what you typed; to use these names there, write
              <code>@{{president}}</code>, <code>@{{treasurer}}</code>, <code>@{{secretary_general}}</code> and <code>@{{registrar}}</code> in it.
            </p>
          </div>
        </div>
      </div>
    </section>
  </div>
@endsection

@push('scripts')
<script>
$(function () {
    // "Shown as" follows what is typed, the way the letter will print it
    function show() {
        $('.officer-row').each(function () {
            var t = $.trim($(this).find('.of-title').val()), n = $.trim($(this).find('.of-name').val()), c = $.trim($(this).find('.of-country').val());
            var who = $.trim(t + ' ' + n);
            $(this).find('.of-shown').text(who && c ? who + ', ' + c : who);
        });
    }
    $('.officer-row input').on('input', show);
    show();
});
</script>
@endpush
