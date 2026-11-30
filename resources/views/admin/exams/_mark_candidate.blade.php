{{--
    "Marked the wrong candidate?": move one examiner's mark to another candidate of the exam (staff who manage examiners;
    never on a simulation page). Candidate numbers only.
    @param int|null   $resultId
    @param string     $table       the results table
    @param int        $station     the station the mark is at
    @param string     $examiner
    @param Collection $candidates  {id, number}
--}}
@if (empty($simulation) && !empty($resultId) && collect($candidates ?? [])->isNotEmpty() && Auth::user()->hasPermission('examiners.manage'))
    <div class="d-flex flex-wrap align-items-center d-print-none mark-candidate mt-2 mb-2" style="gap:.4rem;"
         data-id="{{ $resultId }}" data-table="{{ $table }}" data-from="{{ $station }}" data-examiner="{{ $examiner }}">
        <label class="small text-muted mb-0">Marked the wrong candidate?</label>
        <select class="form-control form-control-sm mark-candidate-to" style="width:auto;min-width:200px;" aria-label="Move to candidate">
            <option value="">Move to candidate…</option>
            @foreach ($candidates as $c)<option value="{{ $c->id }}">{{ $c->number }}</option>@endforeach
        </select>
        <button type="button" class="btn btn-primary btn-sm mark-candidate-go"><i class="fas fa-user-friends"></i> Move</button>
    </div>
@endif
