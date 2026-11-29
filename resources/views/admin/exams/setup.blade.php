@extends('layout.app')

@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-sm-8">
                    <h1 style="font-size:1.4rem;">Exams Settings</h1>
                    <p class="text-muted mb-0" style="font-size:.85rem;">
                        Pick an exam, then manage its groups (candidates and examiners for {{ $year }}), the stations and the wording of the examiner forms.
                    </p>
                </div>
                <div class="col-sm-4 text-right">
                    <a href="{{ url('admin/exams/examiners') }}" class="btn btn-cosecsa-dark"><i class="fas fa-arrow-left mr-1"></i> Examiners</a>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            @include('_message')
            <div id="esAlert"></div>

            <div class="card mb-3" style="border-left:4px solid #a02626;">
                <div class="card-body py-2">
                    @php $currentKeys = $current_exams ?? [$current_exam ?? 'mcs']; @endphp
                    <button type="button" class="es-toggle collapsed" data-toggle="collapse" data-target="#curBody" aria-expanded="false" aria-controls="curBody">
                        <strong><i class="fas fa-flag-checkered mr-1" style="color:#a02626;"></i> Current exams</strong>
                        <span class="es-summary text-muted" id="curSummary">{{ collect($types)->whereIn('key', $currentKeys)->pluck('label')->implode(', ') }}</span>
                        <i class="fas fa-chevron-down es-chevron" aria-hidden="true"></i>
                    </button>
                    <div class="collapse" id="curBody">
                        <div class="d-flex flex-wrap align-items-center mt-1" style="gap:.75rem;">
                            <div class="text-muted mr-auto" style="font-size:.8rem;">Tick every exam running now. Each examiner sees their own exam first; if theirs is not ticked and a ticked one is started (such as MCS), that one comes first.</div>
                            <button class="btn btn-sm btn-cosecsa" id="btnSaveCurrentExam"><i class="fas fa-save mr-1"></i> Save</button>
                        </div>
                        <div class="es-picks mt-2 mb-1" id="currentExams">
                            @foreach($types as $t)
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input es-current" id="cur_{{ $t['key'] }}" value="{{ $t['key'] }}" {{ in_array($t['key'], $currentKeys, true) ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="cur_{{ $t['key'] }}">{{ $t['label'] }}</label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3" style="border-left:4px solid #a02626;">
                <div class="card-body py-2 d-flex flex-wrap align-items-center" style="gap:.75rem;">
                    <div>
                        <strong><i class="fas fa-door-open mr-1" style="color:#a02626;"></i> Examiners' landing page</strong>
                        <div class="text-muted" style="font-size:.8rem;">The page examiners open first after they log in.</div>
                    </div>
                    <select id="examinerLanding" class="form-control form-control-sm ml-auto" style="width:auto;min-width:260px;">
                        @foreach(($landing_options ?? []) as $o)
                            <option value="{{ $o['key'] }}" {{ ($examiner_landing ?? 'dashboard') === $o['key'] ? 'selected' : '' }}>{{ $o['label'] }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-sm btn-cosecsa" id="btnSaveLanding"><i class="fas fa-save mr-1"></i> Save</button>
                </div>
            </div>

            <div class="card mb-3" style="border-left:4px solid #a02626;">
                <div class="card-body py-2 d-flex flex-wrap align-items-center" style="gap:.75rem;">
                    <div>
                        <strong><i class="fas fa-stethoscope mr-1" style="color:#a02626;"></i> Exam</strong>
                        <div class="text-muted" style="font-size:.8rem;">The groups, stations and form labels below are for this exam.</div>
                    </div>
                    <div id="vivaSwitch" class="custom-control custom-switch ml-auto d-none" title="Switch off for a specialty that has no Viva: examiners are then offered the Clinical form only. Marks already given are kept.">
                        <input type="checkbox" class="custom-control-input" id="vivaOn">
                        <label class="custom-control-label" for="vivaOn">Viva form <span class="text-muted" id="vivaState"></span></label>
                    </div>
                    <select id="examType" class="form-control form-control-sm" style="width:auto;min-width:260px;">
                        @foreach($types as $t)
                            <option value="{{ $t['key'] }}" {{ ($current_exam ?? 'mcs') === $t['key'] ? 'selected' : '' }}>{{ $t['label'] }}</option>
                        @endforeach
                    </select>
                    <div id="gsSession" class="d-none flex-wrap align-items-center w-100" style="gap:.5rem;" title="General Surgery is examined morning and afternoon. Marks are saved by the candidate's group whatever is chosen here.">
                        <span class="small font-weight-bold">Examiners are listed</span>
                        <div class="btn-group btn-group-sm" role="group" aria-label="Session">
                            <button type="button" class="btn btn-outline-secondary" data-session="morning">Morning <small>(Stations 1–4)</small></button>
                            <button type="button" class="btn btn-outline-secondary" data-session="afternoon">Afternoon <small>(Stations 5–8)</small></button>
                            <button type="button" class="btn btn-outline-secondary" data-session="both">Both</button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ───────── Start the exams: examiners cannot select an exam or save marks until it is started ───────── --}}
            <div class="card mb-3 d-none" id="ecCard" style="border-left:4px solid #f0ad4e;">
                <div class="card-body py-2">
                    <button type="button" class="es-toggle collapsed" data-toggle="collapse" data-target="#ecBody" aria-expanded="false" aria-controls="ecBody">
                        <strong><i class="fas fa-play-circle mr-1" style="color:#a02626;"></i> Start the exam — <span id="ecTitle"></span></strong>
                        <span class="es-summary" id="ecSummary"></span>
                        <i class="fas fa-chevron-down es-chevron" aria-hidden="true"></i>
                    </button>
                    <div class="collapse" id="ecBody">
                    <div class="d-flex flex-wrap align-items-center mt-1" style="gap:.75rem;">
                        <div class="text-muted mr-auto" style="font-size:.8rem;">Tick one or more exams, then start or lock them together.</div>
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="ecAll">
                            <label class="custom-control-label small" for="ecAll">Tick all</label>
                        </div>
                    </div>
                    <div class="es-exams mt-2" id="ecList"></div>
                    <div class="d-flex flex-wrap align-items-center mt-3" style="gap:.5rem;">
                        <button class="btn btn-cosecsa" id="btnExamStart"><i class="fas fa-play mr-1"></i> <span>Start selected</span></button>
                        <button class="btn btn-outline-secondary" id="btnExamLock"><i class="fas fa-lock mr-1"></i> <span>Lock selected</span></button>
                        <label class="mb-0 ml-md-3 mr-1" style="font-size:.85rem;" for="ecWhen">Exam starts at</label>
                        <input type="datetime-local" id="ecWhen" class="form-control form-control-sm" style="width:auto;">
                        <button class="btn btn-sm btn-outline-secondary" id="btnExamWhen">Save time for selected</button>
                    </div>
                    <div class="text-muted mt-2" style="font-size:.8rem;">
                        Until an exam is started, examiners see a waiting screen and cannot select it or save marks (practice on the TEST groups stays open).
                        Start it about <strong>5 minutes before</strong> it begins. If you lock it again, marks saved on a phone without a connection wait and are saved once it is started.
                        An empty start time clears the saved one.
                    </div>
                    </div>
                </div>
            </div>

            <ul class="nav nav-tabs mb-3" id="esTabs">
                <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#esGroups"><i class="fas fa-users mr-1"></i> Groups</a></li>
                <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#esStations"><i class="fas fa-clipboard-list mr-1"></i> Stations</a></li>
                <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#esForms"><i class="fas fa-edit mr-1"></i> Form labels</a></li>
            </ul>

            <div class="tab-content">
                {{-- ───────── Groups ───────── --}}
                <div class="tab-pane fade show active" id="esGroups">
                    <div class="card">
                        <div class="card-header d-flex align-items-center">
                            <h3 class="card-title mb-0">Groups <small class="text-muted ml-1">candidates and examiners for {{ $year }}</small> <span class="badge badge-light border ml-1" id="groupsExamLabel"></span></h3>
                            <div class="custom-control custom-switch ml-auto mr-3" title="Otherwise only the groups with candidates of this exam are listed">
                                <input type="checkbox" class="custom-control-input" id="showAllGroups">
                                <label class="custom-control-label small" for="showAllGroups">Show all groups</label>
                            </div>
                            <div class="custom-control custom-switch mr-3" title="Test groups (TEST-...) are sandboxes used to try the examiner forms">
                                <input type="checkbox" class="custom-control-input" id="showTestGroups">
                                <label class="custom-control-label small" for="showTestGroups">Show test groups <span class="text-muted" id="testGroupCount"></span></label>
                            </div>
                            <button class="btn btn-sm btn-cosecsa" id="btnAddGroup"><i class="fas fa-plus mr-1"></i> Add group</button>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive"><table class="table table-hover es-table mb-0" id="groupsTable">
                                <thead>
                                    <tr><th style="width:130px;">Group</th><th class="text-center" id="thExamCandidates" style="width:26%;">Candidates</th><th class="text-center" style="width:26%;">All exams</th><th class="text-center">Examiners</th><th class="text-right" style="width:220px;">Actions</th></tr>
                                </thead>
                                <tbody></tbody>
                            </table></div>
                        </div>
                        <div class="card-footer d-none" id="groupsReserves" style="font-size:.88rem;"></div>
                        <div class="card-footer text-muted d-none" id="groupsHidden" style="font-size:.8rem;"></div>
                    </div>
                </div>

                {{-- ───────── Stations ───────── --}}
                <div class="tab-pane fade" id="esStations">
                    <div class="card">
                        <div class="card-header d-flex flex-wrap align-items-center" style="gap:.5rem;">
                            <h3 class="card-title mb-0">Stations <span class="badge badge-light border ml-1" id="stationsExamLabel"></span></h3>
                            <select id="stationFormat" class="form-control form-control-sm ml-2 d-none" style="width:auto;" title="Each FCS exam has a station list for its Clinical form and one for its Viva form">
                                <option value="clinical">Clinical form</option>
                                <option value="viva">Viva form</option>
                            </select>
                            <button class="btn btn-sm btn-cosecsa ml-auto" id="btnAddStation"><i class="fas fa-plus mr-1"></i> Add station</button>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive"><table class="table table-hover es-table mb-0" id="stationsTable">
                                <thead>
                                    <tr><th class="text-center" style="width:80px;">No.</th><th>Name</th><th class="text-center" style="width:130px;">Max marks</th><th class="text-center" style="width:150px;">Questions</th><th class="text-center" style="width:180px;">Marks saved {{ $year }}</th><th class="text-center" style="width:120px;">On forms</th><th class="text-right" style="width:130px;">Actions</th></tr>
                                </thead>
                                <tbody></tbody>
                            </table></div>
                        </div>
                        <div class="card-footer text-muted" style="font-size:.8rem;">
                            Rename a station with the pencil: the new name is what examiners see in "Select Station". For the MCS and General Surgery forms the maximum marks and the questions are also set here
                            (questions are optional: leave them empty and the examiner enters the marks freely, up to the maximum). The FCS forms mark by cases, so their wording is under <strong>Form labels</strong>.
                            A station with saved marks cannot be deleted; switch it off instead. An FCS exam has one list for the Clinical form and one for the Viva form (Viva 1, Viva 2…): add or remove stations to match the exam.
                        </div>
                    </div>
                </div>

                {{-- ───────── Form labels (FCS Clinical / Viva) ───────── --}}
                <div class="tab-pane fade" id="esForms">
                    <div id="formsBody"><p class="text-muted p-3">Loading…</p></div>
                </div>
            </div>
        </div>
    </section>
</div>

{{-- Group modal: add / rename --}}
<div class="modal fade" id="groupModal" tabindex="-1">
    <div class="modal-dialog modal-sm"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title" id="groupModalTitle">Add group</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
        <div class="modal-body">
            <label for="groupName">Group name</label>
            <input type="text" id="groupName" class="form-control" maxlength="40" placeholder="e.g. Q">
            <small class="text-muted">Names starting with TEST- are reserved for sandbox groups.</small>
        </div>
        <div class="modal-footer"><button class="btn btn-light" data-dismiss="modal">Cancel</button><button class="btn btn-cosecsa" id="btnSaveGroup">Save</button></div>
    </div></div>
</div>

{{-- Manage group modal --}}
<div class="modal fade" id="manageModal" tabindex="-1">
    <div class="modal-dialog modal-xl"><div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title">Group <span id="mgName"></span> <small class="text-muted" id="mgYear"></small></h5>
            <button type="button" class="close" data-dismiss="modal">&times;</button>
        </div>
        <div class="modal-body">
            <ul class="nav nav-pills mb-3">
                <li class="nav-item"><a class="nav-link active" data-toggle="pill" href="#mgExaminers">Examiners <span class="badge badge-light" id="mgExCount">0</span></a></li>
                <li class="nav-item"><a class="nav-link" data-toggle="pill" href="#mgCandidates">Candidates <span class="badge badge-light" id="mgCandCount">0</span></a></li>
            </ul>
            <div class="tab-content">
                <div class="tab-pane fade show active" id="mgExaminers">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>In this group</h6>
                            <table class="table table-sm" id="mgExTable"><tbody></tbody></table>
                        </div>
                        <div class="col-md-6">
                            <h6>Add examiners</h6>
                            <input type="text" id="mgExSearch" class="form-control form-control-sm mb-1" placeholder="Search name or Examiner ID…">
                            <select id="mgExAvail" class="form-control" multiple size="10"></select>
                            <button class="btn btn-sm btn-cosecsa mt-2" id="btnAddExaminers"><i class="fas fa-user-plus mr-1"></i> Add selected</button>
                            <small class="text-muted d-block mt-1">Hold Ctrl or Cmd to pick several. Only active examiners are listed.</small>
                        </div>
                    </div>
                </div>
                <div class="tab-pane fade" id="mgCandidates">
                    <div class="d-flex flex-wrap align-items-center mb-2" style="gap:.5rem;">
                        <span class="text-muted small">Candidates of {{ $year }} in this group. Tick some to move them to another group.</span>
                        <div class="custom-control custom-switch"><input type="checkbox" class="custom-control-input" id="mgAllExams"><label class="custom-control-label small" for="mgAllExams">Show every exam</label></div>
                        <select id="mgMoveTo" class="form-control form-control-sm ml-auto" style="width:auto;"></select>
                        <button class="btn btn-sm btn-cosecsa" id="btnMove"><i class="fas fa-exchange-alt mr-1"></i> Move selected</button>
                    </div>
                    <div style="max-height:50vh;overflow:auto;">
                        <table class="table table-sm table-hover" id="mgCandTable">
                            <thead><tr><th style="width:30px;"><input type="checkbox" id="mgCandAll"></th><th>Candidate no.</th><th>PEN</th><th>Programme</th><th>Session</th></tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div></div>
</div>

{{-- Station modal --}}
<div class="modal fade" id="stationModal" tabindex="-1">
    <div class="modal-dialog modal-lg"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title" id="stationModalTitle">Add station</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
        <div class="modal-body">
            <div class="form-row">
                <div class="form-group col-md-3"><label>Station no.</label><input type="number" id="stNumber" class="form-control" min="1" max="99"></div>
                <div class="form-group col-md-6"><label>Name</label><input type="text" id="stName" class="form-control" maxlength="150" placeholder="e.g. Station 9 - Resuscitation"></div>
                <div class="form-group col-md-3 st-marks-only"><label>Max marks</label><input type="number" id="stMax" class="form-control" min="0" step="0.5" placeholder="no limit"></div>
            </div>
            <div class="custom-control custom-switch mb-3">
                <input type="checkbox" class="custom-control-input" id="stActive" checked>
                <label class="custom-control-label" for="stActive">Show on the examiner forms</label>
            </div>
            <div class="st-marks-only">
            <div class="d-flex align-items-center mb-1">
                <strong>Questions</strong> <span class="text-muted small ml-2">(optional: leave empty for free entry)</span>
                <button type="button" class="btn btn-sm btn-outline-secondary ml-auto" id="btnAddQuestion"><i class="fas fa-plus mr-1"></i> Add question</button>
            </div>
            <div id="stQuestions"></div>
            <small class="text-muted" id="stSum"></small>
            </div>
            <small class="text-muted st-fcs-only d-none">An FCS station is a name and a number: the marks are given on the Clinical and Viva forms (see Form labels).</small>
        </div>
        <div class="modal-footer"><button class="btn btn-light" data-dismiss="modal">Cancel</button><button class="btn btn-cosecsa" id="btnSaveStation">Save station</button></div>
    </div></div>
</div>
@endsection


<style>
    /* Groups and Stations: rows on one line, numbers centred under their headings */
    .table.es-table th, .table.es-table td { vertical-align: middle; padding: .4rem 1rem; }
    .table.es-table thead th { border-top: 0; border-bottom-width: 1px; font-size: .72rem; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; white-space: nowrap; }
    .table.es-table td { font-size: .92rem; font-variant-numeric: tabular-nums; }
    /* cards that open on their title row */
    .es-toggle { display: flex; align-items: center; flex-wrap: wrap; gap: .75rem; width: 100%; padding: .3rem 0; border: 0; background: transparent; color: inherit; text-align: left; }
    .es-toggle:focus { outline: 0; }
    .es-toggle:focus-visible { outline: 2px solid #a02626; outline-offset: 2px; }
    .es-summary { flex: 1 1 200px; font-size: .85rem; }
    .es-chevron { margin-left: auto; color: #8a8a8a; transition: transform .2s ease; }
    .es-toggle:not(.collapsed) .es-chevron { transform: rotate(180deg); }
    /* ticking exams */
    .es-picks { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: .35rem .9rem; font-size: .9rem; }
    .es-exams { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: .5rem; }
    .es-exam { display: flex; gap: .6rem; align-items: flex-start; margin: 0; padding: .45rem .65rem; border: 1px solid #dee2e6; border-radius: 8px; cursor: pointer; font-weight: 400; }
    .es-exam input { margin-top: .3rem; accent-color: #a02626; }
    .es-exam.picked { border-color: #a02626; box-shadow: 0 0 0 1px #a02626; }
    .es-exam.open { background: rgba(40, 167, 69, .08); }
    .es-exam-text { display: flex; flex-direction: column; }
    .es-exam-name { font-weight: 600; font-size: .9rem; }
    body.dark-mode .es-exam { border-color: #4a5568; }
    body.dark-mode .es-exam.picked { border-color: #f48a8a; box-shadow: 0 0 0 1px #f48a8a; }
    /* who is in a group */
    .es-who { display: inline-block; min-width: 2.2rem; font-weight: 700; cursor: help; border-bottom: 1px dashed currentColor; }
    body .popover.es-pop { width: 320px; max-width: 90vw; }
    .es-pop .popover-body { max-height: 70vh; overflow: auto; padding: .4rem .75rem; }
    .es-pop-row { display: flex; flex-direction: column; padding: .15rem 0; line-height: 1.25; }
    .es-pop-row small { opacity: .75; }
    .es-pop-head { margin: .35rem 0 .1rem; font-size: .68rem; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: #a02626; }
    .es-pop-head:first-child { margin-top: 0; }
    .es-pop-cand { display: flex; gap: .6rem; padding: .08rem 0; line-height: 1.3; }
    .es-pop-cand strong { flex: 0 0 4.9rem; font-variant-numeric: tabular-nums; }
    body.dark-mode .es-pop-head { color: #f48a8a; }
    body.dark-mode .popover.es-pop { background: #2d3748; border-color: #4a5568; }
    body.dark-mode .popover.es-pop .popover-header { background: #364154; border-color: #4a5568; color: #f1f5f9; }
    body.dark-mode .popover.es-pop .popover-body { color: #e2e8f0; }
    body.dark-mode .popover.es-pop.bs-popover-left > .arrow::after { border-left-color: #2d3748; }
    .es-table .es-name { font-weight: 700; font-size: 1rem; }
    .es-table .es-actions { text-align: right; white-space: nowrap; }
    .es-table .es-actions .btn + .btn { margin-left: .15rem; }
    #mgExTable td { vertical-align: middle; }
    .fm-handle { cursor: grab; color: #8a8a8a; }
    .fm-handle:active { cursor: grabbing; }
    .fm-handle:hover { color: #a02626; }
    .fm-placeholder { border: 2px dashed #a02626; border-radius: 5px; background: rgba(160,38,38,.05); margin-bottom: .5rem; }
    .fm-case.ui-sortable-helper, .fm-q.ui-sortable-helper { background: #fff; box-shadow: 0 4px 14px rgba(0,0,0,.18); }
    /* the form as examiners see it */
    .fm-canvas { background: #fff; border: 1px solid #e3e3e3; border-radius: 8px; padding: 18px 20px 14px; }
    .fm-tip { background: #fff8e1; border: 1px solid #f3dd8c; border-radius: 5px; padding: 6px 10px; font-size: .82rem; margin-bottom: 14px; }
    .fm-formtitle { text-align: center; font-size: 1.35rem; font-weight: 700; margin-bottom: 14px; }
    .fm-canvas .form-group label { font-weight: bold; }
    .fm-box { border: 1px solid #a02626; border-radius: 5px; padding: 15px 8px 10px; }
    .fm-case { padding: 0 14px; margin-bottom: 8px; }
    .fm-casebar { display: flex; align-items: center; justify-content: space-between; font-size: .75rem; margin-bottom: 2px; }
    .fm-cn { text-transform: uppercase; letter-spacing: .04em; }
    .fm-canvas input.fm-inline { border: 0; border-bottom: 1px dashed transparent; background: transparent; box-shadow: none; padding: 1px 2px; min-width: 0; }
    .fm-canvas input.fm-inline:hover { border-bottom-color: #bbb; }
    .fm-canvas input.fm-inline:focus { outline: none; border-bottom: 1px solid #a02626; background: rgba(254,197,3,.14); }
    .fm-canvas .fm-h5 { display: block; width: 100%; text-align: center; font-weight: bold; font-size: 1.25rem; color: #a02626; margin-bottom: 14px; }
    .fm-qline { display: flex; align-items: center; gap: .35rem; }
    .fm-lbl { flex: 1 1 auto; width: 100%; font-weight: bold; }
    .fm-colon { font-weight: bold; }
    .fm-x { border: 0; background: transparent; color: #c0392b; opacity: .35; padding: 0 4px; cursor: pointer; }
    .fm-q:hover .fm-x, .fm-casebar:hover .fm-x { opacity: 1; }
    .fm-x:disabled { opacity: .12; cursor: not-allowed; }
    .fm-mark-preview { pointer-events: none; background: #fafafa; }
    .fm-qadd { color: #000; background-color: #FEC503; border-color: #FEC503; margin-bottom: 1rem; }
    .fm-submit { display: inline-block; background: #a02626; color: #fff; padding: 8px 34px; border-radius: 4px; font-weight: 600; opacity: .55; }
    .fm-settings { background: #f8f9fa; border: 1px solid #e3e3e3; border-radius: 6px; padding: 12px 14px 4px; }
</style>
@push('scripts')
<script>
$(function () {
    var base = @json(url('admin/exams/setup'));
    var csrf = $('meta[name="csrf-token"]').attr('content') || @json(csrf_token());
    var yearName = @json($year);
    var reserves = @json((object) ($reserves ?? []));
    var pools = @json((object) ($pools ?? []));
    var groups = @json($groups);
    var examTypes = @json($types);
    function examType() { return $('#examType').val() || 'mcs'; }
    function examLabel() { var t = examTypes.filter(function (x) { return x.key === examType(); })[0]; return t ? t.label : ''; }
    // Viva stations are named Viva A (1), Viva B (2), Viva C (3)…
    function vivaName(n) { return 'Viva ' + String.fromCharCode(64 + Math.min(26, Math.max(1, n))) + ' (' + n + ')'; }
    function stationFormat() { return isFcsExam() ? ($('#stationFormat').val() || 'clinical') : ''; }
    function isFcsExam() { return ['mcs', 'gs'].indexOf(examType()) === -1; }   // the FCS specialties mark by cases (Clinical / Viva)
    var manageId = null, manageData = null, groupEditId = null, stationEditId = null, showTest = false, showAll = false, showOthers = false;

    function esc(v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
    function say(msg, ok) {
        var el = $('<div class="alert alert-' + (ok === false ? 'danger' : 'success') + ' alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>' + esc(msg) + '</div>');
        $('#esAlert').empty().append(el); setTimeout(function () { el.fadeOut(300, function () { el.remove(); }); }, 6000);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
    function api(method, url, data) {
        return $.ajax({ url: base + url, method: method, data: data ? JSON.stringify(data) : undefined, contentType: 'application/json', dataType: 'json',
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
    }
    function fail(x) { say((x.responseJSON && x.responseJSON.message) || 'Something went wrong. Nothing was changed.', false); }

    // ───── Start the exams (one or several) ─────
    var examControl = null, ecPicked = {}, ecTouched = false;
    ecPicked[examType()] = true;   // the exam picked above, until the officer ticks others
    function fmtTime(t) { return t ? t.replace('T', ' ').slice(0, 16) : ''; }
    function countdown(e) {
        if (e.open || !e.scheduled_for) return '';
        var mins = Math.round((new Date(e.scheduled_for.replace(' ', 'T')) - new Date()) / 60000);
        return 'Starts ' + fmtTime(e.scheduled_for) + (mins > 0 ? ' (in ' + (mins >= 60 ? Math.floor(mins / 60) + ' h ' + (mins % 60) + ' min' : mins + ' min') + (mins <= 5 ? ', start it now' : '') + ')' : ' (time passed, start it)');
    }
    function picked() { return (examControl ? examControl.exams : []).filter(function (e) { return ecPicked[e.key]; }); }
    function renderExamControl() {
        var exams = examControl ? examControl.exams.filter(function (e) { return e.guarded; }) : [];
        if (!exams.length) { $('#ecCard').addClass('d-none'); return; }
        $('#ecCard').removeClass('d-none').css('border-left-color', exams.some(function (e) { return e.open; }) ? '#28a745' : '#f0ad4e');
        $('#ecTitle').text(examControl.year);
        var on = exams.filter(function (e) { return e.open; });
        $('#ecSummary').html(on.length ? '<span class="badge badge-success mr-1">Started</span>' + esc(names(on)) : '<span class="text-muted">No exam is started</span>');
        $('#ecList').html(exams.map(function (e) {
            var detail = e.open ? esc(fmtTime(e.started_at)) + (e.started_by_name ? ' by ' + esc(e.started_by_name) : '') : esc(countdown(e));
            return '<label class="es-exam' + (e.open ? ' open' : '') + (ecPicked[e.key] ? ' picked' : '') + '"><input type="checkbox" class="ec-pick" value="' + esc(e.key) + '"' + (ecPicked[e.key] ? ' checked' : '') + '>' +
                   '<span class="es-exam-text"><span class="es-exam-name">' + esc(e.label) + '</span><span><span class="badge ' + (e.open ? 'badge-success">Started' : 'badge-warning">Not started') + '</span> <small class="text-muted">' + detail + '</small></span></span></label>';
        }).join(''));
        var chosen = picked(), toStart = chosen.filter(function (e) { return !e.open; }), toLock = chosen.filter(function (e) { return e.open; });
        $('#btnExamStart').prop('disabled', !toStart.length).find('span').text('Start selected' + (toStart.length ? ' (' + toStart.length + ')' : ''));
        $('#btnExamLock').prop('disabled', !toLock.length).find('span').text('Lock selected' + (toLock.length ? ' (' + toLock.length + ')' : ''));
        $('#btnExamWhen').prop('disabled', !chosen.length);
        $('#ecAll').prop('checked', chosen.length === exams.length);
    }
    // the saved start time of the ticked exams, when they share one
    function showSharedTime() {
        var times = picked().map(function (e) { return e.scheduled_for || ''; });
        var one = times.length && times.every(function (t) { return t === times[0]; }) ? times[0] : '';
        $('#ecWhen').val(one ? String(one).replace(' ', 'T') : '');
    }
    function loadExamControl() {
        api('GET', '/exam-control?all=1').done(function (r) { examControl = r; renderExamControl(); }).fail(function () { examControl = null; renderExamControl(); });
    }
    function examAction(action, exams, confirmMsg, extra) {
        if (!exams.length) return say('Tick one or more exams.', false);
        var body = $.extend({ action: action, exam_types: exams.map(function (e) { return e.key; }) }, extra || {});
        var go = function () { api('POST', '/exam-control', body).done(function (r) { examControl.exams = r.exams; renderExamControl(); say(r.message); }).fail(fail); };
        if (confirmMsg && window.CosecsaAlert && CosecsaAlert.confirm) { CosecsaAlert.confirm(confirmMsg).then(function (ok) { if (ok) go(); }); } else if (!confirmMsg || window.confirm(confirmMsg)) { go(); }
    }
    function names(exams) { return exams.map(function (e) { return e.label; }).join(', '); }
    $('#ecList').on('change', '.ec-pick', function () { ecTouched = true; ecPicked[this.value] = this.checked; renderExamControl(); showSharedTime(); });
    $('#ecAll').on('change', function () { var on = this.checked; ecTouched = true; (examControl ? examControl.exams : []).forEach(function (e) { ecPicked[e.key] = on; }); renderExamControl(); showSharedTime(); });
    $('#btnExamStart').on('click', function () { var x = picked().filter(function (e) { return !e.open; }); examAction('start', x, 'Start ' + names(x) + ' now? Examiners will be able to select groups and enter marks right away.'); });
    $('#btnExamLock').on('click', function () { var x = picked().filter(function (e) { return e.open; }); examAction('lock', x, 'Lock ' + names(x) + ' again? Examiners will see the waiting screen and cannot save new marks until it is started.'); });
    $('#btnExamWhen').on('click', function () { examAction('schedule', picked(), null, { scheduled_for: $('#ecWhen').val() || '' }); });
    examControl = @json($exam_control ?? null);
    renderExamControl(); showSharedTime(); setInterval(function () { loadExamControl(); }, 30000);

    // ───── Current exams ─────
    $('#btnSaveCurrentExam').on('click', function () {
        var keys = $('.es-current:checked').map(function () { return this.value; }).get();
        if (!keys.length) return say('Tick one or more exams.', false);
        api('POST', '/current-exam', { exam_types: keys }).done(function (r) {
            $('#curSummary').text($('.es-current:checked').map(function () { return $(this).next('label').text(); }).get().join(', '));
            say(r.message);
        }).fail(fail);
    });

    // ───── Where examiners land after login ─────
    $('#btnSaveLanding').on('click', function () {
        api('POST', '/examiner-landing', { landing: $('#examinerLanding').val() }).done(function (r) { say(r.message); }).fail(fail);
    });

    // ───── Groups ─────
    // a zero stands out less than a number
    function count(n) { return n ? '<strong>' + n + '</strong>' : '<span class="text-muted">0</span>'; }
    function renderGroups() {
        var tests = groups.filter(function (g) { return g.is_test; }).length, et = examType();
        $('#groupsExamLabel').text(examLabel()); $('#thExamCandidates').text('Candidates: ' + examLabel());
        $('#testGroupCount').text(tests ? '(' + tests + ')' : '');
        $('.popover').remove();
        // only the groups with candidates of this exam, unless all are asked for; test groups follow their own switch
        var sits = function (g) { return ((g.exam_counts || {})[et] || 0) > 0; };
        var shown = groups.filter(function (g) { return g.is_test ? showTest : (showAll || sits(g)); });
        var left = groups.filter(function (g) { return !g.is_test; }).length - shown.filter(function (g) { return !g.is_test; }).length;
        $('#groupsHidden').toggleClass('d-none', !left).text(left + ' group' + (left === 1 ? '' : 's') + ' without ' + examLabel() + ' candidates ' + (left === 1 ? 'is' : 'are') + ' not listed. Turn on "Show all groups" to see ' + (left === 1 ? 'it' : 'them') + '.');
        var rows = shown.map(function (g) {
            var test = g.is_test ? ' <span class="badge badge-secondary">test</span>' : '';
            var actions = '<button class="btn btn-sm btn-light btn-manage" data-id="' + g.id + '"><i class="fas fa-users-cog mr-1"></i>Manage</button> ' +
                (g.is_test ? '' : '<button class="btn btn-sm btn-light btn-rename" data-id="' + g.id + '" title="Rename"><i class="fas fa-pen"></i></button> ' +
                '<button class="btn btn-sm btn-light btn-delgroup" data-id="' + g.id + '" title="Delete"><i class="fas fa-trash text-danger"></i></button>');
            return '<tr><td><span class="es-name">' + esc(g.name) + '</span>' + test + '</td><td class="text-center">' + candidateCount(g, et) + '</td><td class="text-center text-muted">' + (g.candidates_mcs + g.candidates_fcs) +
                   '</td><td class="text-center">' + examinerCount(g) + '</td><td class="es-actions">' + actions + '</td></tr>';
        });
        $('#groupsTable tbody').html(rows.join('') || '<tr><td colspan="5" class="text-muted p-3">' + (groups.length ? 'No group has ' + esc(examLabel()) + ' candidates yet.' : 'No groups yet.') + '</td></tr>');
        // this exam's examiners who have no group
        var spare = (reserves || {})[et] || [];
        $('#groupsReserves').toggleClass('d-none', !spare.length).html(spare.length ? '<strong class="mr-1">Reserves</strong> ' + who('es-res', 0, spare.length, spare.length + ' reserves: ' + spare.map(function (x) { return x.name; }).join(', ')) +
            ' <span class="text-muted">' + esc(examLabel()) + ' examiner' + (spare.length === 1 ? '' : 's') + ' with no group. Add one to a group under Manage.</span>' : '');
        // pointing at (or tabbing to) a number names the people: the candidates of this exam, the examiners, or the reserves
        $('#groupsTable .es-who, #groupsReserves .es-who').each(function () {
            if ($(this).hasClass('es-res')) return whoPopover($(this), 'Reserves · ' + spare.length, reserveNames(spare), 'right');
            var cands = $(this).hasClass('es-cands'), id = $(this).data('id'), g = groups.filter(function (x) { return x.id == id; })[0];
            var list = cands ? (g.exam_candidates || {})[et] || [] : (g.examiner_list || []).filter(examines);
            whoPopover($(this), 'Group ' + esc(g.name) + ' · ' + list.length + ' ' + (cands ? esc(examLabel()) + ' candidate' : (et === 'mcs' ? '' : esc(shortLabel()) + ' ') + 'examiner') + (list.length === 1 ? '' : 's'),
                       cands ? candidateNames(list) : examinerNames(list), cands ? 'right' : 'left');
        });
    }
    function who(kind, id, n, label) { return '<span class="es-who ' + kind + '" tabindex="0" data-id="' + id + '" aria-label="' + esc(label) + '">' + n + '</span>'; }
    function candidateCount(g, et) {
        var n = (g.exam_counts || {})[et] || 0, list = (g.exam_candidates || {})[et] || [];
        return list.length ? who('es-cands', g.id, n, n + ' candidates: ' + list.map(function (c) { return c.number || c.name; }).join(', ')) : count(n);
    }
    // A group's examiners are shared by every exam that sits in it, so each exam lists its own. Those saved as an exam's
    // examiners (with the placement, from the examiner list) are listed under that exam, whatever their record says;
    // anyone not saved, under their recorded specialty. MCS, examined by every specialty, lists all.
    function examines(x) {
        var et = examType(); if (et === 'mcs') return true;
        var saved = Object.keys(pools || {}).filter(function (k) { return pools[k].indexOf(+x.id) !== -1; });
        return saved.length ? saved.indexOf(et) !== -1 : x.exam === et;
    }
    function shortLabel() { return examLabel().replace(/^FCS /, ''); }
    function examinerCount(g) {
        var list = (g.examiner_list || []).filter(examines);
        return list.length ? who('es-exm', g.id, list.length, list.length + ' examiners: ' + list.map(function (x) { return x.name; }).join(', ')) : count(0);
    }
    // the list stays open while the pointer is on the number or on the list itself, so a long one can be scrolled
    function whoPopover(el, title, content, side) {
        el.popover({ container: 'body', trigger: 'manual', placement: side, html: true, sanitize: false, boundary: 'viewport', title: title, content: content,
            template: '<div class="popover es-pop" role="tooltip"><div class="arrow"></div><h3 class="popover-header"></h3><div class="popover-body"></div></div>' });
        var timer, hide = function () { timer = setTimeout(function () { el.popover('hide'); }, 250); }, keep = function () { clearTimeout(timer); };
        el.on('mouseenter focus', function () {
            keep();
            $('.es-who').not(el).popover('hide');
            if (!$('#' + el.attr('aria-describedby')).length) el.popover('show');
            $('#' + el.attr('aria-describedby')).off('.who').on('mouseenter.who', keep).on('mouseleave.who', hide);
        }).on('mouseleave blur', hide).on('keydown', function (ev) { if (ev.key === 'Escape') el.popover('hide'); });
    }
    function popRow(main, small) { return '<div class="es-pop-row"><span>' + esc(main) + '</span>' + (small ? '<small>' + esc(small) + '</small>' : '') + '</div>'; }
    function popPart(heading, rows) { return (heading ? '<div class="es-pop-head">' + esc(heading) + '</div>' : '') + rows.join(''); }
    // reserves, by the part they come for (those only invited so far say so)
    function reserveNames(list) {
        var roles = list.map(function (x) { return x.role || 'Examiner'; }).filter(function (r, i, all) { return all.indexOf(r) === i; }).sort();
        return roles.map(function (role) {
            return popPart(role, list.filter(function (x) { return (x.role || 'Examiner') === role; }).map(function (x) { return popRow(x.name, x.code); }));
        }).join('');
    }
    // General Surgery is examined twice: the morning and the afternoon candidates of the group are listed apart
    function candidateNames(list) {
        return ['Morning', 'Afternoon', null].map(function (session) {
            var rows = list.filter(function (c) { return (c.session || null) === session; });
            return rows.length ? popPart(session, rows.map(function (c) { return '<div class="es-pop-cand"><strong>' + esc(c.number || '—') + '</strong><span>' + esc(c.name) + '</span></div>'; })) : '';
        }).join('');
    }
    // General Surgery examiners are shown at the station they are placed at, as in the exam timetable
    function examinerNames(list) {
        var row = function (x) { return popRow(x.name, [x.code, x.specialty].filter(Boolean).join(' · ')); };
        if (examType() !== 'gs' || !list.some(function (x) { return x.station; })) return list.map(row).join('');
        var stations = list.map(function (x) { return +x.station || 99; }).filter(function (n, i, all) { return all.indexOf(n) === i; }).sort(function (a, b) { return a - b; });
        return stations.map(function (n) { return popPart(n === 99 ? 'No station' : 'Station ' + n, list.filter(function (x) { return (+x.station || 99) === n; }).map(row)); }).join('');
    }
    function reloadGroups() { return api('GET', '/overview').done(function (r) { groups = r.groups; reserves = r.reserves; pools = r.pools; renderGroups(); }); }
    renderGroups();
    $('#showTestGroups').on('change', function () { showTest = this.checked; renderGroups(); });
    $('#showAllGroups').on('change', function () { showAll = this.checked; renderGroups(); });

    $('#btnAddGroup').on('click', function () { groupEditId = null; $('#groupModalTitle').text('Add group'); $('#groupName').val(''); $('#groupModal').modal('show'); });
    $('#groupsTable').on('click', '.btn-rename', function () {
        groupEditId = $(this).data('id'); var g = groups.filter(function (x) { return x.id == groupEditId; })[0];
        $('#groupModalTitle').text('Rename group ' + g.name); $('#groupName').val(g.name); $('#groupModal').modal('show');
    });
    $('#btnSaveGroup').on('click', function () {
        var name = $('#groupName').val();
        (groupEditId ? api('POST', '/groups/' + groupEditId, { group_name: name }) : api('POST', '/groups', { group_name: name }))
            // a new group has no candidates yet: show all, so it is there to manage
            .done(function (r) { $('#groupModal').modal('hide'); say(r.message); if (!groupEditId) { showAll = true; $('#showAllGroups').prop('checked', true); } reloadGroups(); }).fail(fail);
    });
    $('#groupsTable').on('click', '.btn-delgroup', function () {
        var id = $(this).data('id'), g = groups.filter(function (x) { return x.id == id; })[0];
        if (!confirm('Delete group ' + g.name + '?')) return;
        api('POST', '/groups/' + id + '/delete').done(function (r) { say(r.message); reloadGroups(); }).fail(fail);
    });

    // ───── Manage group ─────
    function loadManage() {
        var q = $('#mgAllExams').is(':checked') ? '' : '?exam_type=' + encodeURIComponent(examType());
        return api('GET', '/groups/' + manageId + q).done(function (r) {
            manageData = r;
            $('#mgName').text(r.group.name); $('#mgYear').text(r.year);
            var mine = r.examiners.filter(examines), others = r.examiners.filter(function (e) { return !examines(e); });
            $('#mgExCount').text(mine.length); $('#mgCandCount').text(r.candidates.length);
            var row = function (e) {
                if (examType() !== 'mcs') {   // placing an examiner at a station is an MCS feature
                    return '<tr' + (examines(e) ? '' : ' class="mg-other' + (showOthers ? '' : ' d-none') + '"') + '><td>' + esc(e.name) + '<small class="text-muted d-block">' + esc(e.examiner_id || '') + (e.specialty ? ' · ' + esc(e.specialty) : '') + '</small></td><td></td>' +
                           '<td class="text-right"><button class="btn btn-sm btn-light btn-rmex" data-id="' + e.id + '" title="Remove"><i class="fas fa-times text-danger"></i></button></td></tr>';
                }
                var stOpts = '<option value="">Any station</option>' + (r.stations || []).map(function (s) { return '<option value="' + s.number + '"' + (String(e.station) === String(s.number) ? ' selected' : '') + '>' + esc(s.name || 'Station ' + s.number) + '</option>'; }).join('');
                return '<tr><td>' + esc(e.name) + '<small class="text-muted d-block">' + esc(e.examiner_id || '') + (e.specialty ? ' · ' + esc(e.specialty) : '') + '</small></td>' +
                       '<td style="width:150px;"><select class="form-control form-control-sm mg-station" data-id="' + e.id + '" title="MCS station for this examiner in this group">' + stOpts + '</select></td>' +
                       '<td class="text-right"><button class="btn btn-sm btn-light btn-rmex" data-id="' + e.id + '" title="Remove"><i class="fas fa-times text-danger"></i></button></td></tr>';
            };
            var none = '<tr><td class="text-muted" colspan="3">' + (others.length ? 'No ' + esc(shortLabel()) + ' examiner in this group yet.' : 'No examiners yet.') + '</td></tr>';
            var fold = others.length ? '<tr><td colspan="3"><button type="button" class="btn btn-sm btn-link p-0" id="mgOthers" data-count="' + others.length + '">' + othersLabel(others.length) + '</button></td></tr>' : '';
            $('#mgExTable tbody').html((mine.map(row).join('') || none) + fold + others.map(row).join(''));
            renderAvail();
            $('#mgCandTable tbody').html(r.candidates.map(function (c) {
                return '<tr><td><input type="checkbox" class="mg-cand" value="' + c.id + '"></td><td><strong>' + esc(c.number || '—') + '</strong></td><td>' + esc(c.entry_number || '') +
                       '</td><td>' + esc(c.programme || '') + '</td><td>' + esc(c.session || '—') + '</td></tr>';
            }).join('') || '<tr><td colspan="5" class="text-muted">No ' + ($('#mgAllExams').is(':checked') ? '' : esc(examLabel()) + ' ') + 'candidates in this group for ' + esc(r.year) + '.</td></tr>');
            $('#mgCandAll').prop('checked', false);
            $('#mgMoveTo').html('<option value="">Move to group…</option>' + r.other_groups.map(function (g) { return '<option value="' + g.id + '">Group ' + esc(g.name) + '</option>'; }).join(''));
        }).fail(fail);
    }
    function othersLabel(n) { return (showOthers ? 'Hide' : 'Show') + ' ' + n + ' examiner' + (n === 1 ? '' : 's') + ' of other specialties in this group'; }
    $('#mgExTable').on('click', '#mgOthers', function () { showOthers = !showOthers; $('#mgExTable .mg-other').toggleClass('d-none', !showOthers); $(this).text(othersLabel($(this).data('count'))); });
    function renderAvail() {
        var q = ($('#mgExSearch').val() || '').toLowerCase();
        $('#mgExAvail').html(manageData.available_examiners.filter(function (e) {
            return !q || (e.name || '').toLowerCase().indexOf(q) !== -1 || (e.examiner_id || '').toLowerCase().indexOf(q) !== -1;
        }).slice(0, 400).map(function (e) { return '<option value="' + e.id + '">' + esc(e.name) + ' (' + esc(e.examiner_id || '') + ')</option>'; }).join(''));
    }
    $('#groupsTable').on('click', '.btn-manage', function () { manageId = $(this).data('id'); showOthers = false; loadManage().done(function () { $('#manageModal').modal('show'); }); });
    $('#mgAllExams').on('change', function () { if (manageId) loadManage(); });
    $('#mgExSearch').on('input', function () { if (manageData) renderAvail(); });
    $('#btnAddExaminers').on('click', function () {
        var ids = $('#mgExAvail').val() || [];
        if (!ids.length) return say('Pick one or more examiners first.', false);
        api('POST', '/groups/' + manageId + '/examiners', { examiner_ids: ids }).done(function (r) {
            say(r.message);
            // someone of another specialty was added: unfold that part, so they are seen in the list
            loadManage().done(function (g) { if ((g.examiners || []).some(function (e) { return !examines(e) && ids.indexOf(String(e.id)) !== -1; }) && !showOthers) $('#mgOthers').trigger('click'); });
            reloadGroups();
        }).fail(fail);
    });
    $('#mgExTable').on('change', '.mg-station', function () {
        api('POST', '/groups/' + manageId + '/examiners/' + $(this).data('id') + '/station', { station_number: $(this).val() }).done(function (r) { say(r.message); }).fail(fail);
    });
    $('#mgExTable').on('click', '.btn-rmex', function () {
        if (!confirm('Remove this examiner from the group? Marks already saved are kept.')) return;
        api('POST', '/groups/' + manageId + '/examiners/' + $(this).data('id') + '/remove').done(function (r) { say(r.message); loadManage(); reloadGroups(); }).fail(fail);
    });
    $('#mgCandAll').on('change', function () { $('.mg-cand').prop('checked', this.checked); });
    $('#btnMove').on('click', function () {
        var ids = $('.mg-cand:checked').map(function () { return this.value; }).get(), to = $('#mgMoveTo').val();
        if (!ids.length) return say('Tick the candidates to move.', false);
        if (!to) return say('Choose the group to move them to.', false);
        if (!confirm('Move ' + ids.length + ' candidate(s) to the chosen group?')) return;
        api('POST', '/groups/' + manageId + '/move-candidates', { candidate_ids: ids, to_group_id: to }).done(function (r) { say(r.message); loadManage(); reloadGroups(); }).fail(fail);
    });

    // ───── Stations ─────
    function loadStations() {
        var type = examType(), format = stationFormat();
        $('#stationsExamLabel').text(examLabel()); addStationLabel();
        $('#stationsTable tbody').html('<tr><td colspan="7" class="text-muted p-3">Loading…</td></tr>');
        api('GET', '/stations?exam_type=' + encodeURIComponent(type) + '&format=' + format).done(function (r) {
            if (type !== examType() || format !== stationFormat()) return;   // the exam was changed while this was loading
            window.__stations = r.stations;
            $('#stationsTable tbody').html(r.stations.map(function (s) {
                var qs = s.questions.length ? s.questions.length + ' fixed' : '<span class="text-muted">free entry</span>';
                return '<tr class="' + (s.is_active ? '' : 'text-muted') + '"><td class="text-center"><strong>' + s.number + '</strong></td><td>' + esc(s.name) + '</td><td class="text-center">' + (s.max_total == null ? '—' : s.max_total) +
                       '</td><td class="text-center">' + qs + '</td><td class="text-center">' + count(s.marks_this_year) + '</td><td class="text-center">' + (s.is_active ? '<span class="badge badge-success">On</span>' : '<span class="badge badge-secondary">Off</span>') +
                       '</td><td class="es-actions"><button class="btn btn-sm btn-light btn-editst" data-id="' + s.id + '" title="Edit"><i class="fas fa-pen"></i></button> ' +
                       '<button class="btn btn-sm btn-light btn-delst" data-id="' + s.id + '" title="Delete"><i class="fas fa-trash text-danger"></i></button></td></tr>';
            }).join('') || '<tr><td colspan="7" class="text-muted p-3">No stations for this exam type yet.</td></tr>');
        }).fail(fail);
    }
    function addStationLabel() {
        var viva = stationFormat() === 'viva';
        $('#btnAddStation').html('<i class="fas fa-plus mr-1"></i> ' + (viva ? 'Add Viva station' : 'Add station'));
    }
    function stationModalFor() { var fcs = isFcsExam(); $('.st-marks-only').toggleClass('d-none', fcs); $('.st-fcs-only').toggleClass('d-none', !fcs); }
    $('a[href="#esStations"]').on('shown.bs.tab', loadStations);
    $('a[href="#esForms"]').on('shown.bs.tab', loadForms);
    $('#stationFormat').on('change', loadStations);
    $('#stationFormat').toggleClass('d-none', !isFcsExam());
    // the Viva form of the chosen FCS exam can be switched off and on
    var vivaOff = @json($viva_off ?? []);
    function showViva() {
        var on = vivaOff.indexOf(examType()) === -1;
        $('#vivaSwitch').toggleClass('d-none', !isFcsExam());
        $('#vivaOn').prop('checked', on);
        $('#vivaState').text(on ? 'on' : 'off');
    }
    $('#vivaOn').on('change', function () {
        var type = examType(), on = this.checked, box = $(this).prop('disabled', true);
        api('POST', '/viva', { exam_type: type, enabled: on ? 1 : 0 })
            .done(function (r) { vivaOff = r.viva_off || []; say(r.message); })
            .fail(fail)
            .always(function () { box.prop('disabled', false); showViva(); });
    });
    showViva();
    // General Surgery sat twice: which session's candidates its examiners are listed
    var gsSession = @json($gs_session ?? 'both'), gsTwice = @json($gs_twice ?? false);
    function showSession() {
        var show = gsTwice && examType() === 'gs';
        $('#gsSession').toggleClass('d-none', !show).toggleClass('d-flex', show);
        $('#gsSession [data-session]').each(function () { $(this).toggleClass('active', $(this).data('session') === gsSession); });
    }
    $('#gsSession').on('click', '[data-session]', function () {
        var to = $(this).data('session');
        if (to === gsSession) return;
        var what = { morning: 'only the MORNING candidates', afternoon: 'only the AFTERNOON candidates', both: 'both morning and afternoon candidates' }[to];
        if (!confirm('List General Surgery examiners ' + what + '?\nExaminers see the change the next time their candidate list loads.')) return;
        var buttons = $('#gsSession [data-session]').prop('disabled', true);
        api('POST', '/gs-session', { session: to })
            .done(function (r) { gsSession = r.gs_session; say(r.message); })
            .fail(fail)
            .always(function () { buttons.prop('disabled', false); showSession(); });
    });
    showSession();
    $('#examType').on('change', function () {
        showViva();
        showSession();
        if (!ecTouched) { ecPicked = {}; ecPicked[examType()] = true; renderExamControl(); showSharedTime(); }
        renderGroups();
        $('#stationFormat').toggleClass('d-none', !isFcsExam());
        loadExamControl();
        $('#stationsExamLabel').text(examLabel());
        if ($('#esStations').hasClass('active')) loadStations(); else window.__stations = null;
        if ($('#esForms').hasClass('active')) loadForms();
    });

    function questionRow(q) {
        return '<div class="form-row mb-1 st-q"><div class="col-8"><input class="form-control form-control-sm st-q-label" placeholder="Question / task" value="' + esc(q ? q.label : '') + '"></div>' +
               '<div class="col-3"><input type="number" min="0" step="0.5" class="form-control form-control-sm st-q-max" placeholder="Max" value="' + (q ? q.max : '') + '"></div>' +
               '<div class="col-1"><button type="button" class="btn btn-sm btn-light st-q-del" title="Remove"><i class="fas fa-times text-danger"></i></button></div></div>';
    }
    function updateSum() {
        var n = 0, t = 0; $('.st-q').each(function () { var v = parseFloat($(this).find('.st-q-max').val()); if (!isNaN(v)) { n++; t += v; } });
        $('#stSum').text(n ? n + ' question' + (n === 1 ? '' : 's') + ', ' + t + ' marks in total' + ($('#stMax').val() === '' ? ' (used as the maximum)' : '') : '');
    }
    $('#btnAddStation').on('click', function () {
        stationEditId = null; $('#stationModalTitle').text('Add station');
        var used = (window.__stations || []).map(function (s) { return s.number; }), next = 1; while (used.indexOf(next) !== -1) next++;
        stationModalFor(); $('#stNumber').val(next); $('#stName').val(stationFormat() === 'viva' ? vivaName(next) : 'Station ' + next); $('#stMax').val(''); $('#stActive').prop('checked', true); $('#stQuestions').empty(); updateSum(); $('#stationModal').modal('show');
    });
    $('#stationsTable').on('click', '.btn-editst', function () {
        var s = window.__stations.filter(function (x) { return x.id == $(this).data('id'); }.bind(this))[0]; stationEditId = s.id;
        stationModalFor(); $('#stationModalTitle').text('Edit ' + s.name); $('#stNumber').val(s.number); $('#stName').val(s.name); $('#stMax').val(s.max_total == null ? '' : s.max_total);
        $('#stActive').prop('checked', s.is_active); $('#stQuestions').html(s.questions.map(questionRow).join('')); updateSum(); $('#stationModal').modal('show');
    });
    $('#btnAddQuestion').on('click', function () { $('#stQuestions').append(questionRow()); updateSum(); });
    $('#stQuestions').on('click', '.st-q-del', function () { $(this).closest('.st-q').remove(); updateSum(); }).on('input', '.st-q-max', updateSum);
    $('#stMax').on('input', updateSum);
    $('#btnSaveStation').on('click', function () {
        var qs = $('.st-q').map(function () { return { label: $(this).find('.st-q-label').val(), max: $(this).find('.st-q-max').val() }; }).get();
        var data = { exam_type: examType(), format: stationFormat(), station_number: $('#stNumber').val(), name: $('#stName').val(), max_total: $('#stMax').val(), is_active: $('#stActive').is(':checked'), questions: qs };
        (stationEditId ? api('POST', '/stations/' + stationEditId, data) : api('POST', '/stations', data))
            .done(function (r) { $('#stationModal').modal('hide'); say(r.message); loadStations(); }).fail(fail);
    });
    $('#stationsTable').on('click', '.btn-delst', function () {
        var id = $(this).data('id'); if (!confirm('Delete this station?')) return;
        api('POST', '/stations/' + id + '/delete').done(function (r) { say(r.message); loadStations(); }).fail(fail);
    });

    // ───── Form labels (FCS Clinical / Viva): the form as the examiner sees it, edited in place ─────
    var formLimits = { cases: 8, questions: 10 }, formExamLabel = '';
    function marksList(text) {
        var seen = {}, out = [];
        String(text || '').split(/[\s,;]+/).forEach(function (v) { if (v !== '' && !isNaN(v) && !seen[+v]) { seen[+v] = 1; out.push(+v); } });
        return out.sort(function (x, y) { return x - y; });
    }
    function questionRow(label, n) {
        return '<div class="form-group question-block fm-q"><div class="fm-qline"><span class="fm-handle fm-qhandle" title="Drag to reorder, or into another case"><i class="fas fa-grip-vertical"></i></span>' +
               '<input class="fm-inline fm-lbl fm-label" maxlength="120" value="' + esc(label) + '" placeholder="Question ' + n + '"><span class="fm-colon">:</span>' +
               '<button type="button" class="fm-x fm-qdel" title="Remove this question"><i class="fas fa-times"></i></button></div>' +
               '<select class="form-control fm-mark-preview" disabled tabindex="-1"><option>Select Mark</option></select></div>';
    }
    function caseBlock(c, n) {
        return '<div class="fm-case col-md-6"><div class="fm-case-in"><div class="fm-casebar"><span class="fm-handle fm-chandle" title="Drag to reorder the cases"><i class="fas fa-grip-horizontal"></i> <span class="fm-cn">Case ' + n + '</span></span>' +
               '<button type="button" class="fm-x fm-cdel" title="Remove this case"><i class="fas fa-trash"></i></button></div>' +
               '<input class="fm-inline fm-h5 fm-title" maxlength="80" value="' + esc(c.title) + '" placeholder="Case ' + n + '">' +
               '<div class="fm-qs">' + c.questions.map(function (q, i) { return questionRow(q, i + 1); }).join('') + '</div>' +
               '<button type="button" class="btn btn-sm fm-qadd"><i class="fas fa-plus mr-1"></i> Add question to this case</button></div></div>';
    }
    // keeps numbering, column widths, limits and the mark dropdowns of the preview in step with the editor
    function renumberForm(card) {
        var cases = card.find('.fm-case'), n = cases.length, w = n === 1 ? 12 : (n === 2 ? 6 : (n === 4 ? 3 : 4));
        cases.removeClass('col-md-12 col-md-6 col-md-4 col-md-3').addClass('col-md-' + w);
        cases.each(function (ci) {
            var k = ci + 1;
            $(this).find('.fm-cn').text('Case ' + k); $(this).find('.fm-title').attr('placeholder', 'Case ' + k);
            $(this).find('.fm-q').each(function (qi) { $(this).find('.fm-label').attr('placeholder', 'Question ' + (qi + 1)); });
            $(this).find('.fm-qdel').prop('disabled', $(this).find('.fm-q').length <= 1);
            $(this).find('.fm-qadd').prop('disabled', $(this).find('.fm-q').length >= formLimits.questions);
        });
        card.find('.fm-cadd').prop('disabled', n >= formLimits.cases);
        card.find('.fm-cdel').prop('disabled', n <= 1);
        var opts = '<option>Select Mark</option>' + marksList(card.find('.fm-marks').val()).map(function (m) { return '<option>' + m + '</option>'; }).join('');
        card.find('.fm-mark-preview').html(opts);
        card.find('.fm-extra-preview').toggle(card.find('.fm-extra').is(':checked'));
    }
    // Drag and drop: cases by their grip, questions by theirs (also from one case into another of the same form)
    function enableDragging(card) {
        var f = card.data('format');
        card.find('.fm-cases').not('.ui-sortable').sortable({
            items: '> .fm-case', handle: '.fm-chandle', tolerance: 'pointer', placeholder: 'fm-placeholder col-md-6', forcePlaceholderSize: true,
            stop: function () { renumberForm(card); }
        });
        card.find('.fm-qs').addClass('fm-qs-' + f).not('.ui-sortable').sortable({
            items: '> .fm-q', handle: '.fm-qhandle', connectWith: '.fm-qs-' + f, tolerance: 'pointer', placeholder: 'fm-placeholder', forcePlaceholderSize: true,
            stop: function () {
                card.find('.fm-qs').each(function () { if (!$(this).children('.fm-q').length) $(this).append(questionRow('', 1)); });   // a case keeps at least one question
                renumberForm(card);
            }
        });
    }
    function formCard(f, c) {
        var title = f === 'clinical' ? 'Clinical' : 'Viva';
        var h = '<div class="card mb-4 fm-card" data-format="' + f + '"><div class="card-header d-flex align-items-center"><h3 class="card-title mb-0">' + title + ' form</h3><span class="ml-auto">' +
                (c.customised ? '<span class="badge badge-warning">Changed</span>' : '<span class="badge badge-light border">Standard layout</span>') + '</span></div><div class="card-body">';
        // the form as the examiner sees it; headings and labels are typed in place
        h += '<div class="fm-canvas"><div class="fm-tip"><i class="fas fa-pen mr-1"></i> This is the form as examiners see it. Click a heading or a question to rename it, drag the grips to reorder, and use the buttons to add or remove.</div>' +
             '<div class="fm-formtitle">FCS ' + esc(formExamLabel.replace(/^FCS\s*/, '')) + ' - ' + title + ' Evaluation Form</div>' +
             '<div class="form-row fm-top"><div class="form-group col-md-4"><label>Select Group</label><select class="form-control" disabled><option>Select Group...</option></select></div>' +
             '<div class="form-group col-md-4"><label>Select Candidate</label><select class="form-control" disabled><option>Choose a Candidate...</option></select></div>' +
             '<div class="form-group col-md-4"><label>Select Station</label><select class="form-control fm-station-preview" disabled><option>Choose a Station...</option></select>' +
             '<a href="#" class="fm-go-stations small" data-format="' + f + '"><i class="fas fa-plus-circle mr-1"></i>Add or rename ' + (f === 'viva' ? 'Viva ' : '') + 'stations</a></div></div>';
        h += '<div class="fm-box"><div class="fm-cases row mx-0">' + c.cases.map(function (cs, i) { return caseBlock(cs, i + 1); }).join('') + '</div>' +
             '<div class="text-center mt-1"><button type="button" class="btn btn-sm btn-outline-secondary fm-cadd"><i class="fas fa-plus mr-1"></i> Add case</button></div></div>';
        h += '<div class="form-row fm-bottom mt-3"><div class="form-group col-md-6"><label>Overall Marks</label><input class="form-control" disabled placeholder="Total marks will be calculated automatically"></div>' +
             '<div class="form-group col-md-6"><label>Examiner Remarks</label><textarea class="form-control" rows="2" disabled placeholder="Enter remarks"></textarea></div></div>' +
             '<div class="text-center"><span class="fm-submit">Submit</span></div></div>';
        h += '<div class="fm-settings mt-3"><div class="d-flex flex-wrap align-items-end" style="gap:1.25rem;"><div><label class="mb-1">Marks an examiner can give</label>' +
             '<input class="form-control form-control-sm fm-marks" style="min-width:260px;" value="' + esc(c.marks.join(', ')) + '"><small class="text-muted">Separated by commas, e.g. 2, 4, 6, 8, 10. They fill the drop-downs above.</small></div>' +
             '<div class="custom-control custom-switch mb-4"><input type="checkbox" class="custom-control-input fm-extra" id="fmExtra_' + f + '"' + (c.allow_extra ? ' checked' : '') + '><label class="custom-control-label" for="fmExtra_' + f +
             '">Examiners can add an extra question to a case while marking</label></div></div></div>';
        h += '</div><div class="card-footer d-flex" style="gap:.5rem;"><button class="btn btn-sm btn-cosecsa fm-save"><i class="fas fa-save mr-1"></i> Save ' + title + ' form</button>' +
             '<button class="btn btn-sm btn-outline-secondary fm-reset"' + (c.customised ? '' : ' disabled') + '>Back to standard layout</button></div></div>';
        return h;
    }
    function loadForms() {
        var t = examType();
        $('#formsBody').html('<p class="text-muted p-3">Loading…</p>');
        api('GET', '/forms?exam_type=' + encodeURIComponent(t)).done(function (r) {
            if (t !== examType()) return;
            if (!r.supported) {
                $('#formsBody').html('<div class="alert alert-light border"><i class="fas fa-info-circle mr-1"></i> The ' + esc(r.label) + ' form has its own fixed layout, so there is nothing to change here. Rename its stations under <strong>Stations</strong>. Pick an FCS specialty above to change its Clinical and Viva forms.</div>');
                return;
            }
            formLimits = r.limits || formLimits; formExamLabel = r.label;
            $('#formsBody').html('<div class="text-muted small mb-2">The ' + esc(r.label) + ' marking forms, shown as examiners see them: edit them right here. ' +
                'Labels are read by position, so reordering or renaming also changes how marks already saved are labelled; the marks themselves are never changed. Changes show the next time an examiner opens the form. The names of the stations (Station 1… or Viva 1…) are under <strong>Stations</strong>.</div>' +
                ['clinical', 'viva'].map(function (f) { return formCard(f, r.formats[f]); }).join(''));
            $('#formsBody .fm-card').each(function () {
                var card = $(this), f = card.data('format');
                renumberForm(card); enableDragging(card);
                // the station drop-down shows the stations the examiners really get on this form
                api('GET', '/stations?exam_type=' + encodeURIComponent(t) + '&format=' + f).done(function (sr) {
                    var on = sr.stations.filter(function (x) { return x.is_active; });
                    card.find('.fm-station-preview').html('<option>Choose a Station...</option>' + on.map(function (x) { return '<option>' + esc(x.name) + '</option>'; }).join(''));
                });
            });
        }).fail(fail);
    }
    $('#formsBody').on('click', '.fm-go-stations', function (e) {
        e.preventDefault(); $('#stationFormat').val($(this).data('format')); $('a[href="#esStations"]').tab('show');   // opens the Stations tab on that form's list
    });
    $('#formsBody').on('input', '.fm-marks', function () { renumberForm($(this).closest('.fm-card')); })
    .on('change', '.fm-extra', function () { renumberForm($(this).closest('.fm-card')); })
    .on('click', '.fm-cadd', function () {
        var card = $(this).closest('.fm-card'), last = card.find('.fm-case').last();   // a new case starts with the questions of the one before it
        var qs = last.find('.fm-label').map(function () { return $(this).val(); }).get();
        card.find('.fm-cases').append(caseBlock({ title: '', questions: qs.length ? qs : [''] }, card.find('.fm-case').length + 1)); renumberForm(card); enableDragging(card);
    }).on('click', '.fm-cdel', function () {
        var card = $(this).closest('.fm-card'); $(this).closest('.fm-case').remove(); renumberForm(card);
    }).on('click', '.fm-qadd', function () {
        var card = $(this).closest('.fm-card'), box = $(this).siblings('.fm-qs'); box.append(questionRow('', box.children().length + 1)); renumberForm(card);
    }).on('click', '.fm-qdel', function () {
        var card = $(this).closest('.fm-card'); $(this).closest('.fm-q').remove(); renumberForm(card);
    }).on('click', '.fm-save', function () {
        var card = $(this).closest('.fm-card');
        api('POST', '/forms', {
            exam_type: examType(), format: card.data('format'), marks: card.find('.fm-marks').val(), allow_extra: card.find('.fm-extra').is(':checked'),
            cases: card.find('.fm-case').map(function () {
                return { title: $(this).find('.fm-title').val(), questions: $(this).find('.fm-label').map(function () { return $(this).val(); }).get() };
            }).get()
        }).done(function (r) { say(r.message); loadForms(); }).fail(fail);
    }).on('click', '.fm-reset', function () {
        var f = $(this).closest('.fm-card').data('format');
        if (!confirm('Put the ' + f + ' form back to the standard layout?')) return;
        api('POST', '/forms/reset', { exam_type: examType(), format: f }).done(function (r) { say(r.message); loadForms(); }).fail(fail);
    });
});
</script>
@endpush
