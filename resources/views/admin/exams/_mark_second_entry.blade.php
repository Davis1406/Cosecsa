{{--
    A second entry: the duplicate of an examiner's score at a station only one examiner submitted, as it counts on the
    results. It repeats the saved mark until it is given an examiner, marks or remarks of its own, which staff who manage
    examiners change here (the first mark stays as it is). Everyone who sees the page sees it.
    @param object     $result  needs result_id, total, question_mark, examiner_name, examiner_id, duplicated, second
    @param string     $table   the results table
    @param array      $markOptions      the marks the form offers
    @param Collection $secondExaminers  who can be responsible for it
    @param string     $class   classes and
    @param string     $style   style of the card, to sit like the examiner cards of the page
--}}
@if (empty($simulation) && !empty($result->duplicated))
    @php
        $second = $result->second ?? null;
        $entry = (object) ['result_id' => $result->result_id, 'examiner_name' => $second->examiner_name ?? $result->examiner_name,
            'question_mark' => $second->question_mark ?? $result->question_mark, 'total' => $second ? $second->total : $result->total, 'remarks' => $second->remarks ?? null];
        $secondMarks = json_decode($entry->question_mark, true);
        $secondMarks = is_array($secondMarks) ? $secondMarks : [];
        $counts = $second ? ($second->counted_total ?? $second->total) : ($result->counted_total ?? $result->total);
        $first = $result->counted_total ?? $result->total;
        $manage = Auth::user()->hasPermission('examiners.manage');
        $editable = $manage && !empty($second->editable);
    @endphp
    <div class="card second-entry mark-duplicate {{ $class ?? '' }}" style="border:2px dashed #17a2b8; {{ $style ?? '' }}"
         data-id="{{ $result->result_id }}" data-table="{{ $table }}" data-total="{{ $first }}" data-examiner="{{ $result->examiner_name }}" data-own="{{ !empty($second->own) ? 1 : '' }}">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-clone mr-1"></i> {{ $entry->examiner_name }}: Second Entry</h3>
        </div>
        <div class="card-body">
            <p class="text-muted mb-2">
                @if (!empty($second->own)) These marks were changed on the second entry; {{ $result->examiner_name }}'s own mark is as saved.
                @else Only one examiner submitted this station, so {{ $result->examiner_name }}'s score is entered a second time. @endif
                The station is <b>{{ $first + $counts }}</b> on the results.
            </p>
            @if ($editable && collect($secondExaminers ?? [])->isNotEmpty())
                <div class="d-flex flex-wrap align-items-center d-print-none mb-2" style="gap:.4rem;">
                    <label class="small text-muted mb-0">Responsible examiner</label>
                    @include('admin.exams._second_examiner_select', ['secondExaminers' => $secondExaminers, 'own' => $result->examiner_name, 'ownCode' => $result->examiner_id ?? null, 'chosen' => $second->responsible_id ?? null])
                    <button type="button" class="btn btn-primary btn-sm second-examiner-save"><i class="fas fa-user-check"></i> Change</button>
                </div>
            @endif
            @if ($manage)
                <button type="button" class="btn btn-outline-secondary btn-sm d-print-none mark-duplicate-go mb-3" data-undo="1"><i class="fas fa-undo"></i> Remove second entry</button>
            @endif
            <table class="table table-sm table-bordered mb-0">
                <tr><th>Total Marks</th><td><b>{{ $counts }}</b>@if (!empty($second->counted_as ?? $result->counted_as)) <small class="text-muted">entered {{ $entry->total }}</small>@endif</td></tr>
                @foreach ($secondMarks as $i => $mark)
                    {{-- the pencil and the bin where each page's own marks have them --}}
                    <tr>
                        <th>Question {{ $i + 1 }} @if ($editable && $table !== 'gs_results')@include('admin.exams._question_remove', ['result' => $entry, 'table' => $table, 'marks' => $secondMarks, 'index' => $i, 'secondEntry' => true])@endif</th>
                        <td class="mark-editable"><span class="mark-shown">{{ $mark }}</span> @if ($editable)@include('admin.exams._mark_edit', ['result' => $entry, 'table' => $table, 'marks' => $secondMarks, 'editQuestion' => $i, 'markOptions' => $markOptions ?? [], 'secondEntry' => true])@if ($table === 'gs_results') @include('admin.exams._question_remove', ['result' => $entry, 'table' => $table, 'marks' => $secondMarks, 'index' => $i, 'secondEntry' => true])@endif
                        @endif</td>
                    </tr>
                @endforeach
                @if ($editable || !empty($entry->remarks))
                    <tr>
                        <th>Remarks</th>
                        <td class="mark-editable"><span class="mark-shown">{{ $entry->remarks ?: 'No remarks' }}</span> @if ($editable)@include('admin.exams._mark_edit', ['result' => $entry, 'table' => $table, 'editQuestion' => null, 'secondEntry' => true])@endif</td>
                    </tr>
                @endif
            </table>
        </div>
    </div>
@endif
