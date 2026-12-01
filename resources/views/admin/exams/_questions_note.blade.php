{{--
    Shown where marks are counted as X questions (FCS Reports > Questions per mark).
    @param array|object $questions  {clinical: ?int, viva: ?int}
--}}
@php
    $counted = collect((array) ($questions ?? []))->filter()->map(fn ($x, $format) => ($format === 'viva' ? 'viva' : 'clinical') . " mark as $x questions");
@endphp
@if ($counted->isNotEmpty())
    <div class="alert alert-info py-2 small mb-2 questions-note"><i class="fas fa-calculator mr-1"></i> Scores count each {{ $counted->implode(' and each ') }} (the average of the questions answered &times; that number, to the nearest whole mark). The saved marks are as the examiners entered them.</div>
@endif
