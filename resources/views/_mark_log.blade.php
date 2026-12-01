{{--
    The review log of one saved mark: the first mark, the second one (and any later one) side by side, with what changed
    picked out. Closed to a "Reviewed …" line until it is opened. Nothing shows for a mark that was never reviewed.
    @param array|object $revisions  from App\Services\MarkRevisions::of()
    @param string|null  $submitted  when the first mark was submitted
--}}
@php
    $reviews = array_values(json_decode(json_encode($revisions ?? []), true) ?: []);
    if ($reviews) {
        $versions = array_merge([['mark' => $reviews[0]['before'], 'at' => $submitted ?? null]],
            array_map(fn ($r) => ['mark' => $r['after'], 'at' => $r['reviewed_at']], $reviews));
        $heading = fn ($i) => (['First', 'Second', 'Third', 'Fourth', 'Fifth'][$i] ?? ($i + 1) . 'th') . ' mark';
        $questions = max(array_map(fn ($v) => count($v['mark']['question_mark'] ?? []), $versions));
        $lines = [];
        for ($q = 0; $q < $questions; $q++) {
            $lines['Question ' . ($q + 1)] = array_map(fn ($v) => $v['mark']['question_mark'][$q] ?? '–', $versions);
        }
        $lines['Total'] = array_map(fn ($v) => $v['mark']['total'] ?? '–', $versions);
        foreach (['overall' => 'Overall grade', 'grade' => 'Grade', 'station_id' => 'Station number', 'remarks' => 'Remarks'] as $field => $label) {
            $values = array_map(fn ($v) => (string) ($v['mark'][$field] ?? ''), $versions);
            // grade and remarks are shown when there is something to show; the station only if the review moved it
            if ($field === 'station_id' ? count(array_unique($values)) > 1 : implode('', $values) !== '') {
                $lines[$label] = $values;
            }
        }
    }
@endphp
@if ($reviews)
    <details class="mark-log mt-2 mb-3">
        <summary class="mark-log-title"><i class="fas fa-history mr-1"></i> Reviewed {{ count($reviews) === 1 ? 'once' : count($reviews) . ' times' }}</summary>
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0">
                <thead>
                    <tr>
                        <th></th>
                        @foreach ($versions as $i => $version)
                            <th>{{ $heading($i) }}
                                @if ($version['at'])<small class="d-block text-muted font-weight-normal">{{ \Carbon\Carbon::parse($version['at'])->format('d M Y, H:i') }}</small>@endif
                                @if ($i && ! $reviews[$i - 1]['changed'])<small class="d-block text-muted font-weight-normal">no change</small>@endif
                                @if ($i && ($reviews[$i - 1]['source'] ?? null) === 'admin')<small class="d-block text-muted font-weight-normal">changed by the exams office</small>@endif
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lines as $label => $values)
                        <tr class="{{ $label === 'Total' ? 'font-weight-bold' : '' }}">
                            <th>{{ $label }}</th>
                            @foreach ($values as $i => $value)
                                <td class="{{ $i && (string) $value !== (string) $values[$i - 1] ? 'mark-log-changed' : '' }}" style="word-break:break-word;">{{ $value === '' ? '–' : $value }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
    @once
        <style>
            .mark-log-title { font-weight: 700; font-size: .9rem; color: #92400e; margin-bottom: .25rem; cursor: pointer; width: fit-content; }
            .mark-log-title::after { content: "Show"; margin-left: .5rem; font-weight: 400; text-decoration: underline; }
            .mark-log[open] > .mark-log-title::after { content: "Hide"; }
            .mark-log td.mark-log-changed { background: #fef3c7; color: #78350f; font-weight: 700; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            body.dark-mode .mark-log-title { color: #fde68a; }
            body.dark-mode .mark-log td.mark-log-changed { background: #4a3a0b; color: #fde68a; }
        </style>
    @endonce
@endif
