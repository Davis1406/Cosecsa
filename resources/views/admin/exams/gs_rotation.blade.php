{{-- Examinations > GS Rotation: the exams officer's General Surgery rotation, with the examiners now at each station. --}}
@extends('layout.app')

@section('content')
@php $groups = (array) ($groups ?? []); $sessions = ['morning' => 'Morning', 'afternoon' => 'Afternoon']; @endphp
<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <h1 style="font-size:1.4rem;">General Surgery rotation {{ $year }}</h1>
            <p class="text-muted mb-0" style="font-size:.9rem;">
                Which candidate is at which station, and when. The same examiners work at Stations 1&ndash;4 in both sessions; results show the afternoon marks as Stations 5&ndash;8.
            </p>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            @include('_message')
            @if (!$groups)
                <div class="alert alert-info">No rotation is saved for {{ $year }} yet.</div>
            @else
            <div class="card">
                <div class="card-body d-flex flex-wrap align-items-center rot-tools" style="gap:.6rem;">
                    <div class="btn-group" role="group" aria-label="Session">
                        @foreach ($sessions as $key => $label)
                            <button type="button" class="btn btn-sm {{ $loop->first ? 'btn-primary' : 'btn-outline-primary' }} rot-pick-session" data-session="{{ $key }}">{{ $label }}</button>
                        @endforeach
                    </div>
                    <select id="rotGroup" class="form-control form-control-sm" style="max-width:170px;" aria-label="Group">
                        <option value="">All groups</option>
                        @foreach (array_keys($groups) as $g)<option value="{{ $g }}">Group {{ $g }}</option>@endforeach
                    </select>
                    <input type="search" id="rotFind" class="form-control form-control-sm" style="max-width:260px;" placeholder="Find a candidate, e.g. GS-012">
                    <span class="ml-auto"></span>
                    @include('admin.exams._names_toggle')
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()"><i class="fas fa-print mr-1"></i> Print</button>
                    <div id="rotFound" class="w-100 small" role="status"></div>
                </div>
            </div>

            <div class="row">
                @foreach ($sessions as $key => $label)
                    @foreach ($groups as $g => $times)
                        @continue(empty($times[$key]))
                        <div class="col-xl-6 rot-card" data-session="{{ $key }}" data-group="{{ $g }}">
                            <div class="card">
                                <div class="card-header py-2"><h3 class="card-title mb-0">Group {{ $g }} <small class="text-muted">{{ $label }}</small></h3></div>
                                <div class="card-body p-0 table-responsive">
                                    <table class="table table-sm table-bordered mb-0 rot">
                                        <thead>
                                            <tr>
                                                <th>Time</th>
                                                @foreach ($times[$key]['columns'] as $column)
                                                    @php $station = preg_match('/^Station\s*(\d+)/i', $column, $m) ? (int) $m[1] : null; @endphp
                                                    @if ($station)
                                                        <th>{{ $column }}
                                                            @foreach ($examiners[$g][$station] ?? [] as $name)<div class="rot-exm">{{ $name }}</div>@endforeach
                                                            @if (empty($examiners[$g][$station]))<div class="rot-exm text-danger">No examiner</div>@endif
                                                        </th>
                                                    @else
                                                        <th class="rot-rest">Rest</th>
                                                    @endif
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($times[$key]['rows'] as $row)
                                                <tr>
                                                    <th class="text-nowrap">{{ $row['time'] }}</th>
                                                    @foreach ($row['cells'] as $i => $code)
                                                        <td class="text-nowrap {{ str_starts_with(strtolower($times[$key]['columns'][$i] ?? ''), 'station') ? '' : 'rot-rest' }}"
                                                            data-code="{{ $code }}" data-time="{{ $row['time'] }}" data-place="{{ $times[$key]['columns'][$i] ?? '' }}"
                                                            data-cand-title="{{ $candidates[$code] ?? '' }}" title="{{ $candidates[$code] ?? '' }}">{{ $code }}</td>
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endforeach
            </div>
            @endif
        </div>
    </section>
</div>
@endsection

@push('styles')
<style>
    .rot th, .rot td { text-align: center !important; vertical-align: top; font-size: .8rem; }
    .rot thead th { background: #f8f9fa; }
    .rot .rot-exm { font-weight: 400; font-size: .7rem; line-height: 1.25; margin-top: 2px; }
    .rot .rot-rest { background: #eef0f3; }
    .rot td.rot-hit,
    /* the dark theme colours table cells with !important, so this has to be more exact than it */
    html body.dark-mode .content-wrapper .card .table.rot tbody tr td.rot-hit { background: #FEC503 !important; color: #000 !important; font-weight: 700; }
    body.dark-mode .rot thead th { background: #2d3748; }
    body.dark-mode .rot .rot-rest { background: #3a4458; }
    @media print { .rot-tools, .main-sidebar, .main-header { display: none !important; } .rot-card { flex: 0 0 100%; max-width: 100%; page-break-inside: avoid; } }
</style>
@endpush

@push('scripts')
<script>
$(function () {
    var session = 'morning', names = @json((object) ($candidates ?? []));
    // "12", "gs12" and "GS-012" are the same candidate
    function code(text) { var m = String(text).trim().match(/^(?:gs)?[\s-]*0*(\d{1,3})$/i); return m ? 'GS-' + ('00' + m[1]).slice(-3) : null; }
    function show() {
        var group = $('#rotGroup').val(), typed = $('#rotFind').val().trim(), wanted = code(typed);
        $('.rot td').removeClass('rot-hit');
        if (wanted) {
            // a candidate is shown wherever they are: both sessions, only the groups they visit
            var hits = $('.rot td[data-code="' + wanted + '"]').addClass('rot-hit');
            $('.rot-card').each(function () { $(this).toggle($(this).find('td.rot-hit').length > 0); });
            var seen = [];
            hits.closest('.rot-card').each(function () { seen.push((this.getAttribute('data-session') === 'morning' ? 'Morning' : 'Afternoon') + ', Group ' + this.getAttribute('data-group')); });
            $('#rotFound').text(hits.length ? wanted + (names[wanted] && !window.candidateNamesHidden() ? ' ' + names[wanted] : '') + ': ' + seen.join(' · ') : wanted + ' is not in the rotation.');
        } else {
            $('.rot-card').each(function () {
                $(this).toggle(this.getAttribute('data-session') === session && (!group || this.getAttribute('data-group') === group));
            });
            $('#rotFound').text(typed ? 'Type a candidate number, for example GS-012.' : '');
        }
    }
    $('.rot-pick-session').on('click', function () {
        session = $(this).data('session'); $('#rotFind').val('');
        $('.rot-pick-session').removeClass('btn-primary').addClass('btn-outline-primary'); $(this).removeClass('btn-outline-primary').addClass('btn-primary');
        show();
    });
    $('#rotGroup').on('change', function () { $('#rotFind').val(''); show(); });
    $('#rotFind').on('input', show);
    $(document).on('candidate-names-changed', show);
    show();
});
</script>
@endpush
