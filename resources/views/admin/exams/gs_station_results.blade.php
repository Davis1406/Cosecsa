@extends('layout.app')

@section('content')

<div class="content-wrapper">
    @includeWhen(!empty($simulation), 'admin.exams._sim_banner', ['note' => $simulation['note'] ?? ''])
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6" style="text-align: left">
                    @php $reportPage = empty($simulation) && request('from') === 'report' ? url('admin/exams/fcs_report/gs') . '?year_id=' . (int) request('year_id') . '#back' : null; @endphp
                    <a href="{{ $reportPage ?? $simulation['results'] ?? url('admin/exams/gs_results') }}" class="btn btn-outline-secondary">
                        <span class="fas fa-arrow-left"></span> {{ $reportPage ? 'Back to Report' : 'Back to Results List' }}
                    </a>
                </div>
                <div class="col-sm-6" style="text-align: right">
                    @if ($allResults && count($allResults) > 0)@include('admin.exams._station_print_button')@endif
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="d-flex flex-wrap justify-content-between">
            <!-- Cards for Other Examiners' Results -->
            @if ($allResults && count($allResults) > 0)
                @foreach ($allResults as $result)
                    <div class="card" style="width: 48%; margin-bottom: 20px;">
                        <div class="card-header">
                            <h3 class="card-title">Examiner: @include('admin.exams._examiner_login_name', ['result' => $result])</h3>
                        </div>
                        <div class="card-body">
                            @include('admin.exams._mark_duplicate', ['result' => $result, 'table' => $table ?? '', 'secondExaminers' => $secondExaminers ?? []])
                            @include('admin.exams._mark_move', ['result' => $result, 'stations' => $stations ?? [], 'table' => $table ?? ''])
                            @include('admin.exams._mark_candidate', ['resultId' => $result->result_id ?? null, 'table' => $table ?? '', 'station' => $result->s_id ?? 0, 'examiner' => $result->examiner_name, 'candidates' => $candidates ?? []])
                            <table class="table table-bordered">
                                <tr>
                                    <th>Examiner ID</th>
                                    <td>{{ $result->examiner_id }}</td>
                                </tr>
                                <tr>
                                    <th>Submitted</th>
                                    <td>@include('_submitted_at', ['created' => $result->created_at ?? null, 'updated' => $result->updated_at ?? null])</td>
                                </tr>
                                <tr>
                                    <th>Group ID</th>
                                    <td> Group {{ $result->g_name }}</td>
                                </tr>
                                <tr>
                                    <th>Station ID</th>
                                    <td> Station {{ $result->s_id }}</td>
                                </tr>
                                <tr>
                                    <th>Total Marks</th>
                                    <td>{{ $result->counted_total ?? $result->total }}@if (!empty($result->counted_as)) <small class="text-muted counted-note">counted as {{ $result->counted_as }} questions; entered total {{ $result->total }}</small>@endif</td>
                                </tr>
                                @php
                                    $marks = json_decode($result->question_mark, true);
                                @endphp
                                @if(is_array($marks))
                                    @foreach($marks as $index => $mark)
                                        <tr>
                                            <th>Question {{ $index + 1 }}</th>
                                            <td class="mark-editable"><span class="mark-shown">{{ $mark }}</span> @include('admin.exams._mark_edit', ['result' => $result, 'table' => $table ?? '', 'marks' => $marks, 'editQuestion' => $index, 'markOptions' => $markOptions ?? []]) @include('admin.exams._question_remove', ['result' => $result, 'table' => $table ?? '', 'marks' => $marks, 'index' => $index])</td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="2">No question marks available</td>
                                    </tr>
                                @endif
                                <tr>
                                    <th>Remarks</th>
                                    <td class="mark-editable"><span class="mark-shown">{{ $result->remarks }}</span> @include('admin.exams._mark_edit', ['result' => $result, 'table' => $table ?? '', 'editQuestion' => null])</td>
                                </tr>
                            </table>
                            @include('_mark_log', ['revisions' => $result->revisions ?? [], 'submitted' => $result->created_at ?? null])
                        </div>
                    </div>
                    @include('admin.exams._mark_second_entry', ['result' => $result, 'table' => $table ?? '', 'markOptions' => $markOptions ?? [], 'secondExaminers' => $secondExaminers ?? [], 'style' => 'width: 48%; margin-bottom: 20px;'])
                @endforeach
            @else
                <p>No results available for other examiners on this station.</p>
            @endif
        </div>
    </section>
    @if ($allResults && count($allResults) > 0)
        @include('admin.exams._station_print', ['results' => $allResults, 'exam' => 'FCS General Surgery', 'candidateName' => null, 'grades' => false,
            'facts' => ['Candidate number' => $candidateResult->candidate_name ?? '', 'Group' => $candidateResult->g_name ?? '', 'Station' => 'Station ' . ($candidateResult->s_id ?? ''), 'Examiners' => count($allResults)]])
    @endif
</div>
@includeWhen(empty($simulation) && !empty($candidateRef), 'admin.exams._mark_move_script', ['stationUrl' => url('admin/exams/gs_station_results/' . ($candidateRef ?? '') . '/__TO__')])
@includeWhen(empty($simulation), 'admin.exams._mark_duplicate_script')
@includeWhen(empty($simulation), 'admin.exams._question_remove_script')
@includeWhen(empty($simulation), 'admin.exams._mark_edit_script')
@includeWhen(empty($simulation), 'admin.exams._mark_candidate_script', ['stationUrl' => url('admin/exams/gs_station_results/__CAND__/__STATION__')])

@endsection
