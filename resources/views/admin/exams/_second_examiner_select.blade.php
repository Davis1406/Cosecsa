{{--
    "Responsible examiner" of a second entry: the same examiner as the first mark, or another of this exam.
    @param Collection  $secondExaminers  {id, code, name, marked}
    @param string      $own      the first mark's examiner
    @param string|null $ownCode  and their examiner number, left out of the list
    @param int|null    $chosen   the examiner named now (null = the first mark's)
--}}
@php $choices = collect($secondExaminers ?? [])->reject(fn ($e) => !empty($ownCode) && ($e->code ?? null) === $ownCode); @endphp
@if ($choices->isNotEmpty())
    <select class="form-control form-control-sm second-examiner" style="width:auto;max-width:100%;" aria-label="Responsible examiner" data-chosen="{{ $chosen }}">
        <option value="">Same examiner ({{ $own }})</option>
        @foreach (['Marked this exam' => true, 'Other examiners of the specialty' => false] as $label => $marked)
            @php $group = $choices->filter(fn ($e) => (bool) $e->marked === $marked); @endphp
            @if ($group->isNotEmpty())
                <optgroup label="{{ $label }}">
                    @foreach ($group as $e)<option value="{{ $e->id }}" @selected((int) $chosen === (int) $e->id)>{{ $e->name }}@if (!empty($e->code)) ({{ $e->code }})@endif</option>@endforeach
                </optgroup>
            @endif
        @endforeach
    </select>
@endif
