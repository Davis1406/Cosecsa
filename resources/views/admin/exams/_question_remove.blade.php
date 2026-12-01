{{--
    "Remove this question" beside one question of an examiner's mark on a General Surgery / FCS station page (staff who
    manage examiners; never on a simulation page, and never the only question).
    @param object $result  needs result_id, total, examiner_name
    @param string $table   the results table
    @param array  $marks   the mark's questions
    @param int    $index   this question, from 0
    @param bool   $secondEntry  the question is of the second entry of that mark (_mark_second_entry passes it)
--}}
@if (empty($simulation) && !empty($result->result_id) && !empty($table) && count($marks) > 1 && Auth::user()->hasPermission('examiners.manage'))
    <button type="button" class="btn btn-xs btn-outline-danger float-right d-print-none question-remove" title="Remove question {{ $index + 1 }} from this score" aria-label="Remove question {{ $index + 1 }}"
            data-id="{{ $result->result_id }}" data-table="{{ $table }}" data-question="{{ $index + 1 }}" data-marks="{{ json_encode(array_values($marks)) }}"
            data-total="{{ $result->total }}" data-examiner="{{ $result->examiner_name }}" @if (!empty($secondEntry)) data-second="1" @endif><i class="fas fa-trash-alt"></i></button>
@endif
