{{--
    One examiner's mark on a General Surgery / FCS station page: move it to the station it was really examined at (an FCS
    specialty: of Clinical or Viva), or delete it (staff who manage examiners; never on a simulation page).
    @param object     $result   needs result_id, s_id, examiner_id
    @param Collection $stations {number, name} of the exam (and of this page's format)
    @param array      $formatStations  FCS specialty: clinical => [{number, name}], viva => […]
    @param string     $format   this page's format (FCS specialty)
    @param string     $table    the results table
--}}
@if (empty($simulation) && !empty($result->result_id) && Auth::user()->hasPermission('examiners.manage'))
    @php
        $here = !empty($formatStations) ? ($format ?? 'clinical') : '';
        $lists = !empty($formatStations) ? collect($formatStations) : collect(['' => collect($stations ?? [])]);
        $lists = $lists->map(fn ($list, $f) => collect($list)->reject(fn ($s) => (int) $s->number === (int) $result->s_id && (string) $f === $here))->filter->isNotEmpty();
    @endphp
    <div class="d-flex flex-wrap align-items-center d-print-none mark-move mt-2 mb-2" style="gap:.4rem;"
         data-id="{{ $result->result_id }}" data-table="{{ $table }}" data-from="{{ $result->s_id }}" data-format="{{ $here }}" data-examiner="{{ $result->examiner_name }}">
        @if ($lists->isNotEmpty())
            <label class="small text-muted mb-0">Examined at a different station?</label>
            <select class="form-control form-control-sm mark-move-to" style="width:auto;" aria-label="Move to station">
                <option value="">Move to station…</option>
                @foreach ($lists as $f => $list)
                    @if ($f !== '')<optgroup label="{{ ucfirst($f) }}">@endif
                    @foreach ($list as $s)<option value="{{ $s->number }}" data-format="{{ $f }}">{{ $s->name }}</option>@endforeach
                    @if ($f !== '')</optgroup>@endif
                @endforeach
            </select>
            <button type="button" class="btn btn-primary btn-sm mark-move-go"><i class="fas fa-exchange-alt"></i> Move</button>
        @endif
        <button type="button" class="btn btn-sm btn-outline-danger mark-delete-go" title="Delete this score completely"><i class="fas fa-trash-alt"></i> Delete score</button>
    </div>
@endif
