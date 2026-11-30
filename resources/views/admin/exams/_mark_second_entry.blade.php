{{--
    The examiner's second entry: the duplicate of their score at a station nobody else marked, as it counts on the results.
    It is shown from the one saved mark, so it always matches it. Everyone who sees the page sees it.
    @param object $result  needs result_id, total, question_mark, examiner_name, duplicated
    @param string $table   the results table
    @param string $class   classes and
    @param string $style   style of the card, to sit like the examiner cards of the page
--}}
@if (empty($simulation) && !empty($result->duplicated))
    @php $secondMarks = json_decode($result->question_mark, true); @endphp
    <div class="card second-entry mark-duplicate {{ $class ?? '' }}" style="border:2px dashed #17a2b8; {{ $style ?? '' }}"
         data-id="{{ $result->result_id }}" data-table="{{ $table }}" data-total="{{ $result->counted_total ?? $result->total }}" data-examiner="{{ $result->examiner_name }}">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-clone mr-1"></i> {{ $result->examiner_name }}: Second Entry</h3>
        </div>
        <div class="card-body">
            <p class="text-muted mb-2">Only one examiner marked this station, so their score is entered a second time. The station is <b>{{ ($result->counted_total ?? $result->total) * 2 }}</b> on the results.</p>
            @if (Auth::user()->hasPermission('examiners.manage'))
                <button type="button" class="btn btn-outline-secondary btn-sm d-print-none mark-duplicate-go mb-3" data-undo="1"><i class="fas fa-undo"></i> Remove second entry</button>
            @endif
            <table class="table table-sm table-bordered mb-0">
                <tr><th>Total Marks</th><td><b>{{ $result->counted_total ?? $result->total }}</b>@if (!empty($result->counted_as)) <small class="text-muted">entered {{ $result->total }}</small>@endif</td></tr>
                @foreach (is_array($secondMarks) ? $secondMarks : [] as $i => $mark)
                    <tr><th>Question {{ $i + 1 }}</th><td>{{ $mark }}</td></tr>
                @endforeach
            </table>
        </div>
    </div>
@endif
