@extends('layout.app')

@section('content')
    <div class="content-wrapper">
    @includeWhen(!empty($simulation), 'admin.exams._sim_banner', ['note' => $simulation['note'] ?? ''])
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6" style="text-align: left">
                        {{-- the results page loaded afresh (going "back" could show it as it was before a move) --}}
                        @php $resultsPage = !empty($simulation) ? $simulation['results'] : (!empty($table) ? url('admin/exams/fcs_' . (['orthopaedic_results' => 'orthopaedics_results', 'paediatric_orthopaedics_results' => 'paediatric_ortho_results'][$table] ?? $table)) : null); @endphp
                        @php $reportPage = empty($simulation) && request('from') === 'report' && !empty($table) ? url('admin/exams/fcs_report/' . preg_replace('/_results$/', '', $table)) . '?year_id=' . (int) request('year_id') . '#back' : null; @endphp
                        <a href="{{ $reportPage ?? $resultsPage ?? 'javascript:history.back()' }}" class="btn btn-outline-secondary">
                            <span class="fas fa-arrow-left"></span> {{ $reportPage ? 'Back to Report' : 'Back to Results' }}
                        </a>
                        @include('admin.exams._names_toggle')
                    </div>
                    @if ($candidateResult)
                        <div class="col-sm-6" style="text-align: right">@include('admin.exams._station_print_button')</div>
                    @endif
                </div>
            </div>
        </section>

        <section class="content">
            @if (!$candidateResult)
                <div class="alert alert-warning mx-3"><i class="fas fa-exclamation-triangle mr-2"></i>There are no marks at this station.</div>
            @else
            <div class="card">
                <div class="card-header" style="background-color: {{ $candidateResult->exam_format == 'clinical' ? '#a02626' : '#FEC503' }}; color: {{ $candidateResult->exam_format == 'clinical' ? 'white' : '#a02626' }};">
                    <h3 class="card-title">
                        <i class="fas fa-{{ $candidateResult->exam_format == 'clinical' ? 'stethoscope' : 'comments' }} mr-2"></i>
                        {{ ucfirst($candidateResult->exam_format) }} Station Results - Station {{ $candidateResult->s_id }}
                    </h3>
                </div>
                <div class="card-body">
                    @if ($candidateResult)
                        <!-- Candidate Information -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr>
                                        <th style="width: 40%">Candidate ID</th>
                                        <td>{{ $candidateResult->candidate_name }}</td>
                                    </tr>
                                    <tr class="cand-name-row">
                                        <th>Candidate Name</th>
                                        <td class="cand-name">{{ $candidateResult->fullname }}</td>
                                    </tr>
                                    <tr>
                                        <th>Group Name</th>
                                        <td>{{ $candidateResult->g_name }}</td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr>
                                        <th style="width: 40%">Station ID</th>
                                        <td>Station {{ $candidateResult->s_id }}</td>
                                    </tr>
                                    <tr>
                                        <th>Exam Format</th>
                                        <td>
                                        <span class="badge badge-{{ $candidateResult->exam_format == 'clinical' ? 'danger' : 'warning' }}">
                                            {{ ucfirst($candidateResult->exam_format) }}
                                        </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Number of Examiners</th>
                                        <td><b>{{ $allResults->count() }}</b>@if ($allResults->contains(fn ($r) => !empty($r->duplicated))) <span class="badge badge-info ml-1">+ second entry</span>@endif</td>
                                    </tr>
                                </table>
                            </div>
                        </div>

                        <!-- Results from All Examiners -->
                        <h4 class="mb-3">Results from All Examiners</h4>

                        @foreach($allResults as $index => $result)
                            <div class="card mb-3" style="border-left: 4px solid {{ $candidateResult->exam_format == 'clinical' ? '#a02626' : '#FEC503' }};">
                                <div class="card-header" style="background-color: #f8f9fa;">
                                    <h5 class="mb-0">
                                        <i class="fas fa-user-md mr-2"></i>
                                        Examiner {{ $index + 1 }}: @include('admin.exams._examiner_login_name', ['result' => $result]) (ID: {{ $result->examiner_id }})
                                        <small class="text-muted font-weight-normal ml-2"><i class="far fa-clock mr-1"></i>Submitted @include('_submitted_at', ['created' => $result->created_at ?? null, 'updated' => $result->updated_at ?? null])</small>
                                    </h5>
                                </div>
                                <div class="card-body">
                                    @include('admin.exams._mark_duplicate', ['result' => $result, 'table' => $table ?? '', 'secondExaminers' => $secondExaminers ?? []])
                                    @include('admin.exams._mark_move', ['result' => $result, 'stations' => $stations ?? [], 'formatStations' => $formatStations ?? [], 'format' => $format ?? 'clinical', 'table' => $table ?? ''])
                                    @include('admin.exams._mark_candidate', ['resultId' => $result->result_id ?? null, 'table' => $table ?? '', 'station' => $result->s_id ?? 0, 'examiner' => $result->examiner_name, 'candidates' => $candidates ?? []])
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h6 class="font-weight-bold">Group: {{ $result->g_name }}</h6>

                                            @php
                                                $marks = json_decode($result->question_mark, true) ?? [];
                                            @endphp

                                            <h6 class="mt-3 mb-2">Question Breakdown:</h6>
                                            <table class="table table-sm table-bordered">
                                                <thead class="thead-light">
                                                <tr>
                                                    <th>Question</th>
                                                    <th>Marks</th>
                                                </tr>
                                                </thead>
                                                <tbody>
                                                @foreach ($marks as $qIndex => $mark)
                                                    <tr>
                                                        <td>Question {{ $qIndex + 1 }} @include('admin.exams._question_remove', ['result' => $result, 'table' => $table ?? '', 'marks' => $marks, 'index' => $qIndex])</td>
                                                        <td class="mark-editable"><b class="mark-shown">{{ $mark }}</b> @include('admin.exams._mark_edit', ['result' => $result, 'table' => $table ?? '', 'marks' => $marks, 'editQuestion' => $qIndex, 'markOptions' => $markOptions ?? []])</td>
                                                    </tr>
                                                @endforeach
                                                <tr class="table-{{ $candidateResult->exam_format == 'clinical' ? 'danger' : 'warning' }}">
                                                    <th>Subtotal</th>
                                                    <th>{{ array_sum($marks) }}</th>
                                                </tr>
                                                </tbody>
                                            </table>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="info-box" style="background-color: {{ $candidateResult->exam_format == 'clinical' ? '#ffe6e6' : '#fff9e6' }};">
                                                <div class="info-box-content">
                                                    <span class="info-box-text">Total Marks</span>
                                                    <span class="info-box-number" style="font-size: 2rem; color: {{ $candidateResult->exam_format == 'clinical' ? '#a02626' : '#FEC503' }};">
                                                    {{ $result->counted_total ?? $result->total }}
                                                </span>
                                                    @if (!empty($result->counted_as))<span class="small text-muted counted-note">Counted as {{ $result->counted_as }} questions: the average of {{ count($marks) }} &times; {{ $result->counted_as }}. Entered total {{ $result->total }}.</span>@endif
                                                </div>
                                            </div>

                                            <h6 class="font-weight-bold mt-3">Examiner Remarks:</h6>
                                            <div class="alert alert-light mark-editable" style="word-wrap: break-word; white-space: normal;">
                                                <span class="mark-shown">{{ $result->remarks ?? 'No remarks provided' }}</span> @include('admin.exams._mark_edit', ['result' => $result, 'table' => $table ?? '', 'editQuestion' => null])
                                            </div>
                                        </div>
                                    </div>
                                    @include('_mark_log', ['revisions' => $result->revisions ?? [], 'submitted' => $result->created_at ?? null])
                                </div>
                            </div>
                            @include('admin.exams._mark_second_entry', ['result' => $result, 'table' => $table ?? '', 'markOptions' => $markOptions ?? [], 'secondExaminers' => $secondExaminers ?? [], 'class' => 'mb-3'])
                        @endforeach
                    @else
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle mr-2"></i>
                            No result data found for this station.
                        </div>
                    @endif
                </div>
            </div>
            @endif
        </section>
        @if ($candidateResult)
            @php $examName = ['cardiothoracic' => 'Cardiothoracic Surgery', 'neurosurgery' => 'Neurosurgery', 'orthopaedic' => 'Orthopaedic Surgery', 'ent' => 'Otorhinolaryngology (ENT)',
                'paediatric_orthopaedics' => 'Paediatric Orthopaedic Surgery', 'paediatric' => 'Paediatric Surgery', 'plastic_surgery' => 'Plastic Surgery', 'urology' => 'Urologic Surgery'][preg_replace('/_results$/', '', $table ?? '')] ?? null; @endphp
            @include('admin.exams._station_print', ['results' => $allResults, 'exam' => trim('FCS ' . $examName), 'candidateName' => $candidateResult->fullname ?? null, 'grades' => false,
                'facts' => ['Candidate number' => $candidateResult->candidate_name, 'Group' => $candidateResult->g_name,
                    'Station' => ucfirst($candidateResult->exam_format) . ' station ' . $candidateResult->s_id, 'Examiners' => $allResults->count()]])
        @endif
    </div>
    @includeWhen(empty($simulation), 'admin.exams._mark_duplicate_script')
    @includeWhen(empty($simulation), 'admin.exams._question_remove_script')
    @includeWhen(empty($simulation), 'admin.exams._mark_edit_script')
    @includeWhen(empty($simulation) && !empty($candidateRef), 'admin.exams._mark_candidate_script', ['stationUrl' => url('admin/exams/fcs-station-results/__CAND__/__STATION__/' . ($format ?? 'clinical') . '/' . ($table ?? ''))])
    @includeWhen(empty($simulation) && !empty($candidateRef), 'admin.exams._mark_move_script', ['stationUrl' => url('admin/exams/fcs-station-results/' . ($candidateRef ?? '') . '/__TO__/__FORMAT__/' . ($table ?? ''))])
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            // Add smooth animations
            $('.card').hide().fadeIn(600);
        });
    </script>
@endsection
