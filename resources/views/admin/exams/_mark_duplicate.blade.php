{{--
    A station only one examiner marked (General Surgery / FCS): "Duplicate score" gives that examiner a second entry, which
    counts on the results (_mark_second_entry shows it, with the way back). Staff who manage examiners; never on a
    simulation page.
    @param object $result  needs result_id, total, examiner_name, duplicated, can_duplicate
    @param string $table   the results table
    @param Collection $secondExaminers  {id, code, name, marked}: who else can be responsible for the second entry
--}}
@if (empty($simulation) && !empty($result->result_id) && !empty($result->can_duplicate) && empty($result->duplicated) && Auth::user()->hasPermission('examiners.manage'))
    <div class="d-flex flex-wrap align-items-center d-print-none mark-duplicate mt-2 mb-2" style="gap:.4rem;"
         data-id="{{ $result->result_id }}" data-table="{{ $table }}" data-total="{{ $result->counted_total ?? $result->total }}" data-examiner="{{ $result->examiner_name }}">
        <label class="small text-muted mb-0">Only one examiner marked this station?</label>
        @include('admin.exams._second_examiner_select', ['secondExaminers' => $secondExaminers ?? [], 'own' => $result->examiner_name, 'ownCode' => $result->examiner_id ?? null, 'chosen' => null])
        <button type="button" class="btn btn-success btn-sm mark-duplicate-go"><i class="fas fa-clone"></i> Duplicate score</button>
    </div>
@endif
