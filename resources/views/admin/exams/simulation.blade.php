@extends('layout.app')

@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <h1 style="font-size:1.4rem;">Exam Simulation</h1>
            <p class="text-muted mb-0" style="font-size:.9rem;">
                Rehearse the {{ $year }} exams with your real candidates and groups. Simulated marks are kept apart: they never appear
                in real results, and nothing here starts or locks an exam.
            </p>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            @include('_message')
            <div id="simMsg" role="status"></div>

            <div class="card">
                <div class="card-header"><h3 class="card-title mb-0"><i class="fas fa-pen mr-1"></i> Mark on the examiner form</h3></div>
                <div class="card-body">
                    <div class="form-row align-items-end">
                        <div class="form-group col-md-3"><label for="simExam">Exam</label><select id="simExam" class="form-control"></select></div>
                        <div class="form-group col-md-2 d-none" id="simFormatWrap"><label for="simFormat">Form</label>
                            <select id="simFormat" class="form-control"><option value="clinical">Clinical</option><option value="viva">Viva</option></select></div>
                        <div class="form-group col-md-2"><label for="simGroup">Group</label><select id="simGroup" class="form-control"></select></div>
                        <div class="form-group col-md-3"><label for="simExaminer">Mark as</label><select id="simExaminer" class="form-control"></select></div>
                        <div class="form-group col-md-2"><button type="button" id="simOpen" class="btn btn-primary btn-block"><i class="fas fa-external-link-alt mr-1"></i> Open the form</button></div>
                    </div>
                    <small class="text-muted">The same form the examiner sees. Pick the group, candidate and station there, and submit as usual.</small>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex align-items-center">
                    <h3 class="card-title mb-0"><i class="fas fa-magic mr-1"></i> Whole mock exam</h3>
                    <button type="button" id="simClearAll" class="btn btn-sm btn-outline-secondary ml-auto"><i class="fas fa-eraser mr-1"></i> Clear all simulated marks</button>
                </div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Exam</th><th class="text-center">Candidates placed</th><th class="text-center">Simulated marks</th><th class="text-right">Actions</th></tr></thead>
                        <tbody>
                        @foreach ($exams as $e)
                            <tr>
                                <td class="align-middle">{{ $e['label'] }}</td>
                                <td class="align-middle text-center">{{ $e['candidates'] ?: '—' }}</td>
                                <td class="align-middle text-center">
                                    @if (!$e['ready']) <span class="text-muted">not set up</span>
                                    @elseif ($e['marks']) <strong>{{ number_format($e['marks']) }}</strong> <small class="text-muted">for {{ $e['marked_candidates'] }} candidates</small>
                                    @else <span class="text-muted">none</span> @endif
                                </td>
                                <td class="align-middle text-right text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-primary sim-fill" data-exam="{{ $e['key'] }}" data-label="{{ $e['label'] }}" data-marks="{{ $e['marks'] }}" @disabled(!$e['ready'] || !$e['candidates'])><i class="fas fa-magic mr-1"></i> Fill sample marks</button>
                                    <a class="btn btn-sm btn-outline-secondary {{ $e['marks'] ? '' : 'disabled' }}" href="{{ url('admin/exams/simulation/results/' . $e['key']) }}"><i class="fas fa-chart-bar mr-1"></i> Results</a>
                                    <button type="button" class="btn btn-sm btn-outline-secondary sim-clear" data-exam="{{ $e['key'] }}" data-label="{{ $e['label'] }}" @disabled(!$e['marks'])><i class="fas fa-eraser mr-1"></i> Clear</button>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="card-footer text-muted" style="font-size:.82rem;">
                    <strong>Fill sample marks</strong> gives every placed candidate made-up marks at every station, from two examiners, and replaces that exam's simulated marks, including any you entered by hand.
                    For General Surgery, stations 1 to 4 come from the morning group and 5 to 8 from the afternoon group.
                    FCS candidates count when they are placed in a group, fee paid and promoted to Part II.
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    var EXAMS = @json($exams), EXAMINERS = @json($examiners), base = @json(url('admin/exams/simulation')), csrf = @json(csrf_token());
    var asUrl = base + '/as/';

    function option(value, text) { return $('<option>').val(value).text(text); }
    function exam() { return EXAMS.filter(function (e) { return e.key === $('#simExam').val(); })[0]; }

    EXAMS.forEach(function (e) { $('#simExam').append(option(e.key, e.label + (e.candidates ? '' : ' (no candidates placed)')).prop('disabled', !e.candidates)); });
    var first = EXAMS.filter(function (e) { return e.candidates; })[0];
    if (first) $('#simExam').val(first.key);

    function fillGroups() {
        var e = exam(), $g = $('#simGroup').empty();
        $('#simFormatWrap').toggleClass('d-none', !e || !e.formats.length);
        (e ? e.groups : []).forEach(function (g) { $g.append(option(g.id, 'Group ' + g.name + ' (' + g.candidates + ')')); });
        fillExaminers();
        $('#simOpen').prop('disabled', !e);
    }
    // those placed in the group first, then others of the same specialty, then everyone else
    function fillExaminers() {
        var e = exam(), group = parseInt($('#simGroup').val(), 10), $x = $('#simExaminer').empty();
        if (!e) return;
        var word = e.key === 'mcs' ? 'mcs' : e.label.replace(/^FCS |Surgery|\(ENT\)/g, '').trim().toLowerCase();
        var same = function (x) { return String(x.specialty || '').toLowerCase().indexOf(word) > -1; };
        var inGroup = EXAMINERS.filter(function (x) { return x.groups.indexOf(group) > -1; }).sort(function (a, b) { return same(b) - same(a); });
        var rest = EXAMINERS.filter(function (x) { return x.groups.indexOf(group) === -1; });
        [['Placed in this group', inGroup], ['Other examiners of this specialty', rest.filter(same)], ['All others', rest.filter(function (x) { return !same(x); })]].forEach(function (part) {
            if (!part[1].length) return;
            var $o = $('<optgroup>').attr('label', part[0]).appendTo($x);
            part[1].forEach(function (x) { $o.append(option(x.id, x.name + ' (' + x.code + ')')); });
        });
    }
    $('#simExam').on('change', fillGroups);
    $('#simGroup').on('change', fillExaminers);
    fillGroups();

    $('#simOpen').on('click', function () {
        var e = exam(), who = $('#simExaminer').val();
        if (!e || !who) return;
        window.location.href = asUrl + who + '/form/' + e.key + (e.formats.length ? '/' + $('#simFormat').val() : '') + '?group=' + $('#simGroup').val();
    });

    function say(text, bad) { $('#simMsg').empty().append($('<div class="alert">').addClass(bad ? 'alert-danger' : 'alert-success').text(text)); window.scrollTo({ top: 0, behavior: 'smooth' }); }
    function act(path, data, $button) {
        var html = $button.html();
        $('.sim-fill, .sim-clear, #simClearAll').prop('disabled', true);
        $button.html('<i class="fas fa-spinner fa-spin mr-1"></i> Working…');
        fetch(base + '/' + path, { method: 'POST', credentials: 'same-origin', body: JSON.stringify(data),
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
            .then(function (res) {
                if (!res.ok) throw new Error(res.d.message || 'That did not work.');
                try { sessionStorage.setItem('simMsg', res.d.message); } catch (e) {}
                window.location.reload();
            })
            .catch(function (e) { say(e.message, true); $button.html(html); $('.sim-fill, .sim-clear, #simClearAll').prop('disabled', false); });
    }
    $('.sim-fill').on('click', function () {
        var $b = $(this);
        if ($b.data('marks') && !confirm('Replace the simulated marks of ' + $b.data('label') + ' with new sample marks?')) return;
        act('fill', { exam_type: $b.data('exam') }, $b);
    });
    $('.sim-clear').on('click', function () {
        if (confirm('Clear the simulated marks of ' + $(this).data('label') + '? Real marks are not touched.')) act('clear', { exam_type: $(this).data('exam') }, $(this));
    });
    $('#simClearAll').on('click', function () {
        if (confirm('Clear the simulated marks of every exam? Real marks are not touched.')) act('clear', {}, $(this));
    });
    try { var kept = sessionStorage.getItem('simMsg'); if (kept) { say(kept); sessionStorage.removeItem('simMsg'); } } catch (e) {}
});
</script>
@endpush
