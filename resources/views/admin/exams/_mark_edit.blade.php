{{--
    The pencil beside one question's mark, or beside the remarks, of an examiner's mark on a General Surgery / FCS station
    page (staff who manage examiners; never on a simulation page). The element it changes is the one around it that has
    class="mark-editable"; the shown text is its class="mark-shown".
    @param object $result       needs result_id, remarks, examiner_name
    @param string $table        the results table
    @param int|null $editQuestion this question, from 0, or null for the remarks. Always pass it: an include sees the
                                  page's own variables.
    @param array  $marks        the mark's questions (for a question)
    @param array  $markOptions  the marks the form offers (for a question)
    @param bool   $secondEntry  the change is to the second entry of that mark (_mark_second_entry passes it)
--}}
@if (empty($simulation) && !empty($result->result_id) && !empty($table) && ($editQuestion === null || !empty($markOptions)) && Auth::user()->hasPermission('examiners.manage'))
    @if ($editQuestion !== null)
        <button type="button" class="btn btn-xs btn-link d-print-none mark-edit" title="Change the mark of question {{ $editQuestion + 1 }}" aria-label="Change the mark of question {{ $editQuestion + 1 }}"
                data-id="{{ $result->result_id }}" data-table="{{ $table }}" data-question="{{ $editQuestion + 1 }}" data-marks="{{ json_encode(array_values($marks)) }}"
                data-options="{{ json_encode(array_values($markOptions)) }}" data-examiner="{{ $result->examiner_name }}" @if (!empty($secondEntry)) data-second="1" @endif><i class="fas fa-pencil-alt"></i></button>
    @else
        <button type="button" class="btn btn-xs btn-link d-print-none mark-edit" title="Edit the remarks" aria-label="Edit the remarks"
                data-id="{{ $result->result_id }}" data-table="{{ $table }}" data-remarks="{{ json_encode((string) $result->remarks) }}"
                data-examiner="{{ $result->examiner_name }}" @if (!empty($secondEntry)) data-second="1" @endif><i class="fas fa-pencil-alt"></i></button>
    @endif
@endif
