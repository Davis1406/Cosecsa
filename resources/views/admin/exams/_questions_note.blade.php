{{--
    Where marks are counted as X questions (see cosecsa-api App\Services\QuestionCount): an "i" at the top right of the
    table, which shows how the scores are counted when pressed. Nothing where marks count as entered.
    @param array|object $questions  {clinical: ?int, viva: ?int}
--}}
@php
    $counted = collect((array) ($questions ?? []))->filter()->map(fn ($x, $format) => ($format === 'viva' ? 'viva' : 'clinical') . " mark as $x questions");
@endphp
@if ($counted->isNotEmpty())
    <details class="questions-note d-print-none">
        <summary class="btn btn-sm btn-outline-info" title="How the scores are counted" aria-label="How the scores are counted"><i class="fas fa-info" aria-hidden="true"></i></summary>
        <div class="questions-note-text alert alert-info small mb-0 shadow" role="note">Scores count each {{ $counted->implode(' and each ') }} (the average of the questions answered &times; that number, to the nearest whole mark). The saved marks are as the examiners entered them.</div>
    </details>
    @once
        <style>
            .questions-note { position: relative; flex-shrink: 0; }
            .questions-note > summary { list-style: none; cursor: pointer; width: 1.9rem; height: 1.9rem; padding: 0; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; }
            .questions-note > summary::-webkit-details-marker { display: none; }
            .questions-note-text { position: absolute; right: 0; top: calc(100% + 4px); width: 22rem; max-width: 80vw; z-index: 1030; text-align: left; white-space: normal; font-weight: normal; }
        </style>
        <script>
            // pressing elsewhere, or Escape, closes it again
            (function () {
                function close(except) { Array.prototype.forEach.call(document.querySelectorAll('.questions-note[open]'), function (d) { if (d !== except) d.removeAttribute('open'); }); }
                document.addEventListener('click', function (e) { close(e.target.closest('.questions-note')); });
                document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(null); });
            })();
        </script>
    @endonce
@endif
