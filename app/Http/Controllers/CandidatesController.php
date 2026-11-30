<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FetchesAssociateNotes;
use App\Services\ApiClient;
use App\Models\User;
use App\Models\Trainee;
use App\Models\Candidates;
use App\Models\CandidatesFormModel;
use App\Models\GeneralSurgery;
use App\Models\HospitalModel;
use App\Models\Programme;
use App\Models\Country;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CandidatesController extends Controller
{
    use FetchesAssociateNotes;

    public function __construct(private ApiClient $api) {}

    // ── Admin CRUD (proxied via API) ──────────────────────────────────────────

    public function reports()
    {
        $response = $this->api->get('candidates/reports/filters');
        $data = $response->object();

        return view('admin.associates.candidates.reports', [
            'header_title'    => 'Candidates Analytics',
            'filterCountries' => collect($data->filterCountries ?? []),
            'filterProgrammes'=> collect($data->filterProgrammes ?? []),
            'filterYears'     => collect($data->filterYears ?? []),
        ]);
    }

    public function reportsData()
    {
        $response = $this->api->get('candidates/reports/data', request()->all());
        return response()->json($response->json());
    }

    // Page renders with filters only; rows load from listRows() after.
    public function list()
    {
        $response = $this->api->get('candidates/list-data', ['rows' => 0]);
        $data = $response->object();

        return view('admin.associates.candidates.list', [
            'header_title'    => 'Candidates List',
            'showInactive'    => request('inactive') === '1',
            'filterCountries' => collect($data->filterCountries ?? []),
            'filterProgrammes'=> collect($data->filterProgrammes ?? []),
            'filterYears'     => collect($data->filterYears ?? []),
            'filterTags'      => collect($data->filterTags ?? []),
        ]);
    }

    // JSON rows for the Candidates table (rendered client-side, see custom.js).
    public function listRows()
    {
        $keys = ['candidates_id', 'c_id', 'name', 'entry_number', 'candidate_id', 'programme_id', 'programme_name',
                 'hospital_id', 'hospital_name', 'country_id', 'country_name', 'gender', 'fee_paid',
                 'personal_email', 'repeat_paper_one', 'repeat_paper_two', 'mmed', 'sponsor', 'exam_year',
                 'mode_of_payment', 'part1_overall', 'part1_result', 'part_two_promoted_at', 'tags'];

        $query = request('inactive') === '1' ? ['inactive' => 1] : [];
        $keys[] = 'status';
        $keys[] = 'inactive_reason';
        $keys[] = 'inactivated_at';

        $rows = collect($this->api->get('candidates/list-data', $query)->object()->candidates ?? [])
            ->map(fn ($c) => array_intersect_key((array) $c, array_flip($keys)))
            ->values();

        return response()->json(['rows' => $rows]);
    }

    public function view($id)
    {
        $response = $this->api->get("candidates/{$id}/detail");
        if ($response->status() === 404) {
            return redirect('admin/associates/candidates/list')->with('error', 'Candidate not found');
        }
        $data = $response->object();

        return view('admin.associates.candidates.view_candidate', [
            'candidate'     => $data->candidate,
            'header_title'  => 'View Candidate',
            'linkedTrainee' => $data->linkedTrainee ?? null,
            'hospitals'     => HospitalModel::getHospital(),
            'countries'     => Country::getCountry(),
            'programmes'    => Programme::getProgramme(),
            'notes'         => $this->associateNotes('candidate', $id),
        ]);
    }

    public function quickUpdate(Request $request, $id)
    {
        $response = $this->api->post("candidates/{$id}/quick-update", [
            'field' => $request->input('field'),
            'value' => $request->input('value'),
        ]);

        return response()->json($response->json(), $response->status());
    }

    // Set a candidate Inactive (off the Candidates list, trainee status Inactive too) or Active again.
    public function setStatus(Request $request, $id)
    {
        $user = Auth::user();
        abort_unless($user && ($user->isSuperAdmin() || $user->hasPermission('candidates.manage')), 403);

        $request->validate(['status' => 'required|in:Active,Inactive', 'reason' => 'nullable|string|max:1000']);

        $response = $this->api->post("candidates/{$id}/status", [
            'status' => $request->input('status'),
            'reason' => (string) $request->input('reason', ''),
        ]);

        if ($response->failed()) {
            return back()->with('error', $response->json('message') ?: 'Could not change the candidate status.');
        }

        // Going Inactive removes them from the list, so go to the list; Active again goes back to the profile.
        return $request->input('status') === 'Inactive'
            ? redirect('admin/associates/candidates/list?inactive=1')->with('success', $response->json('message'))
            : redirect("admin/associates/candidates/view/{$id}")->with('success', $response->json('message'));
    }

    public function add()
    {
        return view('admin.associates.candidates.add', [
            'getHospital'  => HospitalModel::getHospital(),
            'getProgramme' => Programme::getProgramme(),
            'getCountry'   => Country::getCountry(),
            'header_title' => 'Add New Candidate',
        ]);
    }

    public function import()
    {
        return view('admin.associates.candidates.import', [
            'header_title' => 'Import Candidates',
        ]);
    }

    private const GROUP_DIR = 'candidate-group-uploads';

    public function importData(Request $request)
    {
        set_time_limit(300);

        $request->validate(['file' => 'required|mimes:csv,xlsx,xls|max:10240']);
        $file = $request->file('file');

        // The examination officer's "MCS Part II" sheet (PEN, group, candidate_id, Session) gets a
        // preview of what will change before anything is saved. Any other file is imported as before.
        if (in_array(strtolower($file->getClientOriginalExtension()), ['xlsx', 'xls'], true)) {
            $probe = $this->api->postWithFile('candidates/part-two-groups/preview', [], ['file' => $file]);
            if ($probe->successful() && $probe->json('format') === 'part_two_groups') {
                $token = Str::random(32);
                Storage::disk('local')->putFileAs(self::GROUP_DIR, $file, "{$token}.xlsx");
                session(["part_two_groups_upload.{$token}" => $file->getClientOriginalName()]);

                return view('admin.associates.candidates.part_two_groups_preview', [
                    'header_title' => 'Review MCS Part II groups',
                    'token'        => $token,
                    'fileName'     => $file->getClientOriginalName(),
                    'sheet'        => $probe->json('sheet'),
                    'year'         => $probe->json('year'),
                    'rows'         => $probe->json('rows'),
                    'summary'      => $probe->json('summary'),
                    'groups'       => $probe->json('groups'),
                ]);
            }
        }

        $this->api->postWithFile('candidates/import', [], ['file' => $file]);

        return redirect('admin/associates/candidates/list')->with('success', 'Candidates imported successfully');
    }

    public function importGroupSheet(Request $request)
    {
        $request->validate(['token' => 'required|alpha_num|size:32', 'exam_year' => 'nullable|integer']);
        $token = $request->input('token');
        $name  = session("part_two_groups_upload.{$token}");
        $path  = Storage::disk('local')->path(self::GROUP_DIR . "/{$token}.xlsx");

        if (! $name || ! is_file($path)) {
            return redirect('admin/associates/candidates/import')
                ->with('error', 'That upload has expired. Please upload the spreadsheet again.');
        }

        $response = $this->api->postWithFile('candidates/part-two-groups/import',
            ['exam_year' => $request->input('exam_year'), 'promote' => $request->boolean('promote') ? '1' : null],
            ['file' => new UploadedFile($path, $name, null, null, true)]
        );
        @unlink($path);
        session()->forget("part_two_groups_upload.{$token}");

        if ($response->failed()) {
            return redirect('admin/associates/candidates/import')
                ->with('error', $response->json('message') ?? 'The import failed. Nothing was saved.');
        }

        return redirect('admin/associates/candidates/list')->with('success', $response->json('message'));
    }

    public function insert(Request $request)
    {
        $fields = $request->only([
            'firstname', 'middlename', 'lastname', 'email', 'password', 'personal_email',
            'gender', 'programme_id', 'hospital_id', 'country_id', 'entry_number',
            'exam_number', 'repeat_paper_one', 'repeat_paper_two', 'mmed',
            'admission_year', 'exam_year', 'sponsor', 'remarks',
            'invoice_number', 'invoice_date', 'invoice_amount', 'invoice_status',
            'fee_paid', 'amount_paid', 'payment_date', 'mode_of_payment',
        ]);

        $this->api->post('candidates/', $fields);

        return redirect('admin/associates/candidates/list')->with('success', 'Candidate added successfully.');
    }

    public function edit($id)
    {
        $response = $this->api->get("candidates/{$id}/detail");
        if ($response->status() === 404) {
            return redirect('admin/associates/candidates/list')->with('error', 'Candidate not found');
        }
        $data = $response->object();

        return view('admin.associates.candidates.edit_candidate', [
            'candidate'    => $data->candidate,
            'getHospital'  => HospitalModel::getHospital(),
            'getProgramme' => Programme::getProgramme(),
            'getCountry'   => Country::getCountry(),
            'header_title' => 'Edit Candidate',
        ]);
    }

    public function update(Request $request, $id)
    {
        $fields = $request->only([
            'firstname', 'middlename', 'lastname', 'email', 'password', 'personal_email',
            'gender', 'programme_id', 'hospital_id', 'country_id', 'entry_number',
            'candidate_id', 'exam_number', 'repeat_paper_one', 'repeat_paper_two',
            'admission_year', 'exam_year', 'mmed', 'invoice_number', 'invoice_date',
            'invoice_status', 'invoice_amount', 'sponsor', 'fee_paid',
            'amount_paid', 'payment_date', 'mode_of_payment', 'remarks',
        ]);

        $this->api->post("candidates/{$id}", $fields);

        return redirect('admin/associates/candidates/list')->with('success', 'Candidate updated successfully');
    }

    public function delete($id)
    {
        $this->api->delete("candidates/{$id}");

        return redirect('admin/associates/candidates/list')->with('success', 'Candidate deleted successfully');
    }

    // ── Examiner-facing exam-marking methods (direct DB — excluded from proxy) ─

    // Whose marks these are: the signed-in examiner. The admin's Exam Simulation marks as a chosen examiner instead.
    protected function actingExaminer(): ?object
    {
        return DB::table('examiners')->where('user_id', Auth::id())->first();
    }

    protected function examMarksAllowed(string $exam, $groupId): bool
    {
        return \App\Services\ExamControl::marksAllowed($exam, $groupId);
    }

    public function examinerList()
    {
        $data['getRecord'] = User::getexaminerCandidates();
        $data['header_title'] = "Candidates List";
        return view('examiner.candidates_list', $data);
    }

    // GET examiner/exam-status — the waiting screen polls this and opens the form once the exam is started.
    public function examStatus(Request $request)
    {
        $exam = in_array($request->query('exam'), \App\Services\ExamControl::GUARDED, true) ? $request->query('exam') : 'mcs';

        return response()->json(\App\Services\ExamControl::state($exam))->header('Cache-Control', 'no-store');
    }

    /**
     * The waiting screen for an exam that has not been started (423, not 200: the offline page cache only keeps
     * successful pages, so it never stores it). Null when the exam is open or the examiner asked to practise.
     */
    private function waitingScreen(string $exam, string $title, string $practiceUrl)
    {
        $state = \App\Services\ExamControl::state($exam);
        if ($state['open'] || request()->boolean('practice')) {
            return null;
        }

        return response()->view('examiner.exam_waiting', ['header_title' => $title, 'examState' => $state, 'exam' => $exam, 'formUrl' => request()->url(), 'practiceUrl' => $practiceUrl], 423);
    }

    public function mcsexaminerform()
    {
        // Not before the exams officer has started the exam: a waiting screen (with practice on the TEST groups).
        if ($waiting = $this->waitingScreen('mcs', 'MCS Form', url('examiner/examiner_form?practice=1'))) {
            return $waiting;
        }
        $practice = ! \App\Services\ExamControl::isOpen('mcs') && request()->boolean('practice');

        $examinerId = DB::table('examiners')->where('user_id', Auth::id())->value('id');
        $currentYearId = User::getCurrentYearId();
        $examinerGroupIds = DB::table('exams_groups')
            ->where('exm_id', $examinerId)->where('year_id', $currentYearId)
            ->pluck('group_id')->toArray();
        $groups = DB::table('examiners_groups')->where('group_name', 'not like', 'TEST-FCS-%')->get();   // the FCS sample groups belong on the FCS forms

        if ($practice) {
            $groups = $groups->filter(fn ($g) => strncasecmp((string) $g->group_name, 'TEST-', 5) === 0)->values();
        }
        $data['practiceOnly'] = $practice;
        $data['header_title'] = 'MCS Form';
        $data['stations'] = $this->stationsFor('mcs');
        $data['getRecord'] = User::getExaminerCandidates(null, $currentYearId);
        $data['groups'] = $groups;
        $data['examinerGroupIds'] = $examinerGroupIds;
        // the station the exams office placed this examiner at, per group (empty: the examiner chooses)
        $data['stationForGroup'] = \Illuminate\Support\Facades\Schema::hasColumn('exams_groups', 'station_number')
            ? DB::table('exams_groups')->where('exm_id', $examinerId)->where('year_id', $currentYearId)->whereNotNull('station_number')->pluck('station_number', 'group_id')->all()
            : [];
        return view('examiner.examiner_form', $data);
    }

    public function gsexaminerform()
    {
        if ($waiting = $this->waitingScreen('gs', 'GS Form', url('examiner/general_surgery?practice=1'))) {
            return $waiting;
        }
        $practice = ! \App\Services\ExamControl::isOpen('gs') && request()->boolean('practice');
        $examinerId = DB::table('examiners')->where('user_id', Auth::id())->value('id');
        $currentYearId = User::getCurrentYearId();
        $examinerGroupIds = DB::table('exams_groups')
            ->where('exm_id', $examinerId)->where('year_id', $currentYearId)
            ->pluck('group_id')->toArray();
        $groups = DB::table('examiners_groups')->where('group_name', 'not like', 'TEST-FCS-%')->get();   // the FCS sample groups belong on the FCS forms
        if ($practice) {
            $groups = $groups->filter(fn ($g) => strncasecmp((string) $g->group_name, 'TEST-', 5) === 0)->values();
        }

        $data['header_title'] = 'GS Form';
        // two sessions: the examiner works at Stations 1-4 all day, and is offered the one they are placed at
        $data = \App\Services\GsStations::forForm($this->stationsFor('gs')) + $data;
        $data['stationForGroup'] = \Illuminate\Support\Facades\Schema::hasColumn('exams_groups', 'station_number')
            ? DB::table('exams_groups')->where('exm_id', $examinerId)->where('year_id', $currentYearId)->whereNotNull('station_number')->pluck('station_number', 'group_id')->all() : [];
        $data['getRecord'] = User::getExaminerCandidates(null, $currentYearId);
        $data['groups'] = $groups;
        $data['examinerGroupIds'] = $examinerGroupIds;
        return view('examiner.general_surgery', $data);
    }

    public function getMcsCandidatesByGroup($groupId)
    {
        if (! $this->examMarksAllowed('mcs', $groupId)) {
            return response()->json(['message' => 'The exam has not been started by the exams officer yet.', 'status' => 'locked'], 423);
        }

        $currentYearId = User::getCurrentYearId();
        $currentYear = DB::table('years')->where('id', $currentYearId)->value('year_name');
        $examinerId = $this->actingExaminer()?->id;

        if (!$examinerId) {
            return response()->json(['error' => 'Examiner not found']);
        }

        $candidates = DB::table('candidates')
            ->join('users', 'candidates.user_id', '=', 'users.id')
            ->where('candidates.programme_id', 10)
            ->where('candidates.group_id', $groupId)
            ->where('candidates.exam_year', $currentYear)
            ->where('users.is_deleted', '0')
            ->select('candidates.id as candidates_id', DB::raw("COALESCE(NULLIF(candidates.candidate_id, ''), candidates.entry_number) as candidate_id"), 'users.name', 'candidates.exam_year', 'candidates.group_id')
            ->orderBy('candidates.id', 'asc')
            ->get();

        return response()->json($candidates);
    }

    public function getGsCandidatesByGroup($groupId)
    {
        if (! $this->examMarksAllowed('gs', $groupId)) {
            return response()->json(['message' => 'The exam has not been started by the exams officer yet.', 'status' => 'locked'], 423);
        }

        $currentYearId = User::getCurrentYearId();
        $currentYear = DB::table('years')->where('id', $currentYearId)->value('year_name');
        $examinerId = $this->actingExaminer()?->id;

        if (!$examinerId) {
            return response()->json(['error' => 'Examiner not found']);
        }

        $twice = ! $this->isSandboxGroup($groupId) && \Illuminate\Support\Facades\Schema::hasColumn('candidates', 'afternoon_group_id');

        $candidates = DB::table('candidates')
            ->join('users', 'candidates.user_id', '=', 'users.id')
            ->where('candidates.programme_id', 2)
            ->where('candidates.exam_year', $currentYear)
            ->where('users.is_deleted', '0')
            // A TEST- sandbox group lists only its own candidates; a real group never lists sandbox candidates, and
            // only those who sit the exam: fee paid and promoted to Part II (the list is otherwise not limited by
            // group for General Surgery).
            ->when($this->isSandboxGroup($groupId),
                fn ($q) => $q->where('candidates.group_id', $groupId),
                fn ($q) => $q->where(fn ($w) => $w->whereNotIn('candidates.group_id', DB::table('examiners_groups')->where('group_name', 'like', 'TEST-%')->select('id'))->orWhereNull('candidates.group_id'))
                    ->where('candidates.fee_paid', 'Yes')->whereNotNull('candidates.part_two_promoted_at'))
            ->select(array_merge(['candidates.id as candidates_id', DB::raw("COALESCE(NULLIF(candidates.candidate_id, ''), candidates.entry_number) as candidate_id"), 'users.name', 'candidates.exam_year'],
                $twice ? ['candidates.group_id', 'candidates.afternoon_group_id'] : []))
            ->orderBy('candidates.id', 'asc')
            ->get();

        if ($twice) {
            $this->markStations($candidates, (int) $groupId);
        }

        return response()->json($candidates);
    }

    /**
     * General Surgery is examined twice a day: a candidate's morning group (group_id) sees them at stations 1-4, their
     * afternoon group (afternoon_group_id) at stations 5 up. Says for each listed candidate which stations of this group
     * they are at, so the form shows the candidates of the chosen station. Everyone stays in the list (the form can show
     * all of them), and when nobody is placed in the group nothing is said, so all of them show as before.
     *
     * While the exams office has switched to one session, everyone not examined by this group in that session is marked
     * `hidden` (and `only` names the session). They are still sent, so a device that is offline when the switch is
     * made can show them from its saved copy.
     */
    private function markStations($candidates, int $groupId): void
    {
        $morning = fn ($c) => (int) $c->group_id === $groupId;
        $afternoon = fn ($c) => (int) $c->afternoon_group_id === $groupId;
        if ($candidates->contains(fn ($c) => $morning($c) || $afternoon($c))) {
            $numbers = $this->stationsFor('gs')->pluck('number')->map(fn ($n) => (int) $n);
            foreach ($candidates as $c) {
                $twoSittings = (bool) $c->afternoon_group_id;
                $c->stations = $numbers->filter(fn ($n) => ($morning($c) && (! $twoSittings || $n <= 4)) || ($afternoon($c) && $n > 4))->values()->all();
                $c->session = $twoSittings ? ($morning($c) ? 'Morning' : ($afternoon($c) ? 'Afternoon' : null)) : null;
            }
        }
        $only = \App\Services\GsStations::session();
        if ($only) {
            foreach ($candidates as $c) {
                $twoSittings = (bool) $c->afternoon_group_id;
                $c->only = $only;
                if (! ($only === 'Afternoon' && $twoSittings ? $afternoon($c) : $morning($c))) {
                    $c->hidden = true;
                } elseif ($twoSittings) {
                    $c->session = $only;
                    $c->stations = array_values(array_filter($c->stations, fn ($n) => $only === 'Morning' ? $n <= 4 : $n > 4));
                }
            }
        }
        $candidates->each(function ($c) {
            unset($c->group_id, $c->afternoon_group_id);
        });
    }

    public function storeEvaluation(Request $request)
    {
        $examiner = $this->actingExaminer();
        if (!$examiner) return $this->submissionResponse($request, 'error', 'Examiner data not found.', 403);

        if ($error = $this->submissionError($request, flat: true)) {
            return $this->submissionResponse($request, 'invalid', $error, 422);
        }

        if ($sandboxGroup = $this->candidateSandboxGroup($request->candidate_id)) $request->merge(['group_id' => $sandboxGroup]);
        $table = $this->resultsTable('mcs_results', $request->group_id);
        if ($table === null) return $this->sandboxUnavailable($request);

        // Real marks wait for the exams officer to start the exam (TEST- groups write to the test table, so they never do).
        if ($table === 'mcs_results' && ! \App\Services\ExamControl::isOpen('mcs')) {
            return $this->submissionResponse($request, 'locked', 'The exam has not been started by the exams officer yet. Your mark was not saved.', 423);
        }

        $currentYearId = User::getCurrentYearId();

        $existingSubmission = DB::table($table)
            ->where('candidate_id', $request->candidate_id)
            ->where('examiner_id', $examiner->id)
            ->where('station_id', $request->station_id)
            ->where('exam_year', $currentYearId)
            ->first();

        if ($existingSubmission) {
            return $this->submissionResponse($request, 'duplicate', 'Candidate marks already submitted for this station. Please use Resubmit to edit.', 409);
        }

        $evaluation = new CandidatesFormModel();
        $evaluation->setTable($table);
        $evaluation->candidate_id = $request->candidate_id;
        $evaluation->examiner_id = $examiner->id;
        $evaluation->station_id = $request->station_id;
        $evaluation->group_id = $request->group_id;
        $evaluation->question_mark = json_encode($request->question_marks);
        $evaluation->total = $request->total_marks;
        $evaluation->overall = strtolower($request->overall);
        $evaluation->remarks = $request->remarks;
        $evaluation->exam_year = $currentYearId;
        $evaluation->save();

        return $this->submissionResponse($request, 'success', 'Evaluation submitted successfully.', 201);
    }

    public function storegsEvaluation(Request $request)
    {
        $examiner = $this->actingExaminer();
        if (!$examiner) {
            return $this->submissionResponse($request, 'error', 'Examiner data not found.', 403);
        }

        if ($error = $this->submissionError($request, flat: true)) {
            return $this->submissionResponse($request, 'invalid', $error, 422);
        }

        if ($sandboxGroup = $this->candidateSandboxGroup($request->candidate_id)) $request->merge(['group_id' => $sandboxGroup]);
        $table = $this->resultsTable('gs_results', $request->group_id);
        if ($table === null) return $this->sandboxUnavailable($request);
        if ($table === 'gs_results' && ! \App\Services\ExamControl::isOpen('gs')) {
            return $this->submissionResponse($request, 'locked', 'The exam has not been started by the exams officer yet. Your mark was not saved.', 423);
        }

        $currentYearId = User::getCurrentYearId();
        // an afternoon candidate marked at Station 1-4 is filed as 5-8
        $request->merge(['station_id' => \App\Services\GsStations::stored($request->candidate_id, $request->group_id, $request->station_id)]);

        $existingSubmission = DB::table($table)
            ->where('candidate_id', $request->candidate_id)
            ->where('examiner_id', $examiner->id)
            ->where('station_id', $request->station_id)
            ->where('exam_year', $currentYearId)
            ->first();

        if ($existingSubmission) {
            return $this->submissionResponse($request, 'duplicate', 'Candidate marks already submitted for this station. Please use Resubmit to edit.', 409);
        }

        $evaluation = new GeneralSurgery();
        $evaluation->setTable($table);
        $evaluation->candidate_id = $request->candidate_id;
        $evaluation->examiner_id = $examiner->id;
        $evaluation->station_id = $request->station_id;
        $evaluation->group_id = $request->group_id;
        $evaluation->question_mark = json_encode($request->question_marks);
        $evaluation->total = $request->total_marks;
        $evaluation->remarks = $request->remarks;
        $evaluation->exam_year = $currentYearId;
        $evaluation->save();

        return $this->submissionResponse($request, 'success', 'GS Evaluation submitted successfully.', 201);
    }

    /**
     * A candidate who belongs to a TEST- sandbox group is sandbox data whatever group the form posted
     * (the GS candidate list used to ignore the group, so a sandbox candidate could be marked under a
     * real group and land in the real results). Returns that sandbox group's id, or null.
     */
    /**
     * The stations the examiner forms offer for an exam type (Exams Settings, in the admin).
     * Falls back to Station 1-8 when none are configured, which is what the forms always offered.
     */
    protected function stationsFor(string $examType, string $format = '')
    {
        // The FCS specialties keep one station list for the Clinical form and one for the Viva form; MCS and General Surgery have one.
        $fcs = ! in_array($examType, ['mcs', 'gs'], true);
        $format = $fcs ? ($format === 'viva' ? 'viva' : 'clinical') : '';
        $hasFormat = \Illuminate\Support\Facades\Schema::hasColumn('exam_stations', 'exam_format');
        $rows = \Illuminate\Support\Facades\Schema::hasTable('exam_stations')
            ? DB::table('exam_stations')->where('exam_type', $examType)->when($hasFormat, fn ($q) => $q->where('exam_format', $format))->where('is_active', 1)->orderBy('station_number')->get(['station_number as number', 'name', 'max_total'])
            : collect();
        if ($rows->isNotEmpty()) {
            return $rows;
        }

        // Nothing configured: the Viva form starts with Viva A (1) and Viva B (2), everything else with Station 1-8 as it always did
        $label = $format === 'viva' ? 'Viva' : 'Station';

        return collect(range(1, $format === 'viva' ? 2 : 8))->map(fn ($i) => (object) ['number' => $i, 'name' => $format === 'viva' ? 'Viva ' . chr(64 + $i) . " ($i)" : "$label $i", 'max_total' => $examType === 'mcs' ? 20 : null]);
    }

    /**
     * Who has already been examined, for the candidate picker on the marking forms. For the candidates
     * the page has loaded (?ids=1,2,3) it returns the stations each one has marks for, from any
     * examiner ("all") and from this examiner ("mine"), for this exam year. Sandbox (TEST-) groups read
     * their own test_ table, like the marks are saved to. FCS forms pass ?format=clinical|viva.
     */
    public function examinedMarks(Request $request, $kind)
    {
        $tables = ['mcs' => 'mcs_results', 'gs' => 'gs_results', 'cardiothoracic' => 'cardiothoracic_results', 'neurosurgery' => 'neurosurgery_results',
            'orthopaedic' => 'orthopaedic_results', 'ent' => 'ent_results', 'paediatric_orthopaedics' => 'paediatric_orthopaedics_results',
            'paediatric' => 'paediatric_results', 'plastic_surgery' => 'plastic_surgery_results', 'urology' => 'urology_results'];
        abort_unless(isset($tables[$kind]), 404);

        $examinerId = $this->actingExaminer()?->id;
        $ids = collect(explode(',', (string) $request->query('ids')))->map(fn ($v) => (int) $v)->filter()->unique()->take(400)->values();
        if (! $examinerId || $ids->isEmpty()) {
            return response()->json(['marks' => (object) []]);
        }

        $table = $this->resultsTable($tables[$kind], $request->query('group_id'));
        if ($table === null || ! \Illuminate\Support\Facades\Schema::hasTable($table)) {
            return response()->json(['marks' => (object) []]);
        }

        $rows = DB::table($table)->whereIn('candidate_id', $ids)->where('exam_year', User::getCurrentYearId())
            ->when($kind !== 'mcs' && $kind !== 'gs' && in_array($request->query('format'), ['clinical', 'viva'], true), fn ($q) => $q->where('exam_format', $request->query('format')))
            ->get(['candidate_id', 'station_id', 'examiner_id']);

        $marks = [];
        foreach ($rows->groupBy('candidate_id') as $candidateId => $list) {
            $marks[$candidateId] = [
                'all'  => $list->pluck('station_id')->map(fn ($s) => (int) $s)->unique()->sort()->values()->all(),
                'mine' => $list->where('examiner_id', $examinerId)->pluck('station_id')->map(fn ($s) => (int) $s)->unique()->sort()->values()->all(),
            ];
        }

        return response()->json(['marks' => (object) $marks]);
    }

    private function isSandboxGroup($groupId): bool
    {
        return strncasecmp((string) DB::table('examiners_groups')->where('id', $groupId)->value('group_name'), 'TEST-', 5) === 0;
    }

    protected function candidateSandboxGroup($candidateId): ?int
    {
        if (! $candidateId) return null;
        $group = DB::table('candidates')->join('examiners_groups', 'candidates.group_id', '=', 'examiners_groups.id')
            ->where('candidates.id', $candidateId)->select('examiners_groups.id', 'examiners_groups.group_name')->first();

        return ($group && strncasecmp((string) $group->group_name, 'TEST-', 5) === 0) ? (int) $group->id : null;
    }

    /**
     * Groups whose name starts with "TEST-" are sandboxes (used to try the
     * examiner pages on real candidates before real grouping exists). Marks
     * for them are saved to the matching test_<table> (shown under Exams >
     * Test Results) and never touch the real results. Returns null when the
     * sandbox table is missing, so a mark is never silently saved for real.
     */
    protected function resultsTable(string $table, $groupId): ?string
    {
        $groupName = (string) DB::table('examiners_groups')->where('id', $groupId)->value('group_name');
        if (strncasecmp($groupName, 'TEST-', 5) !== 0) {
            return $table;
        }

        $sandbox = 'test_' . $table;
        return \Illuminate\Support\Facades\Schema::hasTable($sandbox) ? $sandbox : null;
    }

    private function sandboxUnavailable(Request $request)
    {
        return $this->submissionResponse($request, 'invalid', 'The test results table is not available, so this mark was not saved.', 422);
    }

    /**
     * Shared reply for the three marking forms. The forms normally post and
     * redirect back with a flash message; the offline sync (and the forms'
     * fetch submit) ask for JSON instead so they can tell a saved mark from a
     * duplicate or a rejected one. $status is success | duplicate | invalid | error.
     */
    protected function submissionResponse(Request $request, string $status, string $message, int $httpCode, ?string $redirectTo = null)
    {
        if ($request->expectsJson()) {
            return response()->json(['status' => $status, 'message' => $message], $httpCode);
        }

        if ($status === 'success') {
            return ($redirectTo ? redirect($redirectTo) : redirect()->back())->with('success', $message);
        }

        return back()->with('error', $message);
    }

    /** First problem with a marking submission, or null when it is acceptable. */
    private function submissionError(Request $request, bool $flat): ?string
    {
        $rules = [
            'candidate_id' => 'required|integer|exists:candidates,id',
            'group_id'     => 'required|integer|exists:examiners_groups,id',
            // Stations 1-8 as always, plus any station an admin added under Exams Settings.
            'station_id'   => ['required', 'integer', function ($attribute, $value, $fail) {
                if (! ($value >= 1 && $value <= 8) && ! DB::table('exam_stations')->where('station_number', (int) $value)->where('is_active', 1)->exists()) {
                    $fail('That station is not available.');
                }
            }],
            'total_marks'  => 'required|numeric|min:0',
        ];
        if ($flat) {
            $rules['question_marks']   = 'required|array|min:1';
            $rules['question_marks.*'] = 'nullable|numeric|min:0';
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), $rules);
        return $validator->fails() ? $validator->errors()->first() : null;
    }

    public function results()
    {
        $examinerId = DB::table('examiners')->where('user_id', Auth::id())->value('id');
        if (!$examinerId) {
            return back()->with('error', 'Examiner data not found.');
        }

        $currentExamYearId = User::getCurrentYearId();
        $mcsTable = 'mcs_results';
        $gsTable = 'gs_results';
        $fcsGroupedTables = [
            'cardiothoracic_results', 'orthopaedic_results', 'ent_results',
            'urology_results', 'neurosurgery_results', 'paediatric_orthopaedics_results',
            'paediatric_results', 'plastic_surgery_results',
        ];

        $mcsResults = $this->examinerResultRows($mcsTable, $examinerId, $currentExamYearId);
        $gsResults  = $this->examinerResultRows($gsTable, $examinerId, $currentExamYearId);
        $fcsResults = collect();
        $lastFcsTimestamp = $lastFcsTable = null;

        foreach ($fcsGroupedTables as $table) {
            $records = $this->examinerResultRows($table, $examinerId, $currentExamYearId);
            $latest = $records->max('created_at');
            if ($latest && (!$lastFcsTimestamp || $latest > $lastFcsTimestamp)) {
                $lastFcsTimestamp = $latest;
                $lastFcsTable = $table;
            }
            $fcsResults = $fcsResults->merge($records);
        }

        $lastMcsTimestamp = $mcsResults->max('created_at');
        $lastGsTimestamp  = $gsResults->max('created_at');

        $showMcs = !$mcsResults->isEmpty();
        $showGs = !$gsResults->isEmpty();
        $showFcs = !$fcsResults->isEmpty();

        $mostRecentType = collect([
            ['type' => 'mcs', 'timestamp' => $lastMcsTimestamp],
            ['type' => 'gs',  'timestamp' => $lastGsTimestamp],
            ['type' => 'fcs', 'timestamp' => $lastFcsTimestamp],
        ])->filter(fn($i) => $i['timestamp'] !== null)->sortByDesc('timestamp')->first()['type'] ?? null;

        $fcsGroupedResults = collect();
        if ($showFcs) {
            $fcsGroupedResults = $fcsResults->groupBy(fn($row) => $row->candidate_id . '-' . $row->source_table . '-' . $row->is_test)
                ->map(function ($records) {
                    $clinical = $records->where('exam_format', 'clinical');
                    $viva = $records->where('exam_format', 'viva');
                    return (object)[
                        'candidate_id'   => $records->first()->candidate_id,
                        'candidate_name' => $records->first()->candidate_name,
                        'group_name'     => $records->first()->group_name,
                        'station_id'     => $records->first()->station_id ?? 0,
                        'records'        => $records,
                        'saved'          => $this->fcsSavedMarks($records),
                        'clinical_total' => $clinical->sum('total'),
                        'viva_total'     => $viva->sum('total'),
                        'overall_total'  => $records->sum('total'),
                        'formats'        => $records->groupBy('exam_format'),
                        'source_table'   => $records->first()->source_table,
                        'is_test'        => (bool) $records->first()->is_test,
                        'submitted_at'   => $records->max('created_at'),
                        'updated_at'     => $records->max('updated_at'),
                    ];
                })->values();
        }

        if ($mostRecentType === 'mcs') {
            return view('examiner.results', [
                'mcsResults' => $mcsResults, 'gsResults' => collect(), 'fcsResults' => collect(),
                'showMcs' => true, 'showGs' => false, 'showFcs' => false,
                'lastSubmittedForm' => $mcsTable, 'header_title' => 'Results Summary',
            ]);
        }

        return view('examiner.results', [
            'mcsResults' => collect(), 'gsResults' => $gsResults, 'fcsResults' => $fcsGroupedResults,
            'showMcs' => false, 'showGs' => $showGs, 'showFcs' => $showFcs,
            'lastSubmittedForm' => $mostRecentType === 'gs' ? $gsTable : $lastFcsTable,
            'header_title' => 'Results Summary',
        ]);
    }

    /** Each results table followed by its sandbox twin (test_<table>) when that exists. */
    private function withSandbox(array $tables): array
    {
        $all = [];
        foreach ($tables as $table) {
            $all[] = $table;
            if (\Schema::hasTable("test_{$table}")) $all[] = "test_{$table}";
        }
        return $all;
    }

    private function baseTable(?string $table): ?string
    {
        return $table === null ? null : preg_replace('/^test_/', '', $table);
    }

    /**
     * This examiner's marks for the year from one results table, plus their
     * sandbox marks (saved to test_<table> for TEST-… groups, see
     * resultsTable()). Each row carries is_test so the page can tell them apart.
     */
    private function examinerResultRows(string $table, $examinerId, $yearId)
    {
        $rows = collect();

        foreach ([[$table, 0], ["test_{$table}", 1]] as [$source, $isTest]) {
            if (!\Schema::hasTable($source)) continue;

            $rows = $rows->merge(
                DB::table($source)
                    ->select("{$source}.*", "{$source}.id as record_id",
                        DB::raw("COALESCE(NULLIF(candidates.candidate_id, ''), candidates.entry_number) as candidate_name"),
                        'examiners_groups.group_name',
                        DB::raw("'{$source}' as source_table"),
                        DB::raw("{$isTest} as is_test"))
                    ->join('candidates', "{$source}.candidate_id", '=', 'candidates.id')
                    ->join('examiners_groups', "{$source}.group_id", '=', 'examiners_groups.id')
                    ->where("{$source}.examiner_id", $examinerId)
                    ->where("{$source}.exam_year", $yearId)
                    ->get()
            );
        }

        return $rows;
    }

    public function viewFcsResults($candidate_id)
    {
        $examinerId = DB::table('examiners')->where('user_id', Auth::id())->value('id');
        if (!$examinerId) return back()->with('error', 'Examiner data not found.');

        $currentExamYearId = User::getCurrentYearId();
        $fcsTablesWithFormat = $this->withSandbox([
            'cardiothoracic_results', 'urology_results', 'paediatric_results', 'ent_results',
            'plastic_surgery_results', 'neurosurgery_results', 'paediatric_orthopaedics_results', 'orthopaedic_results', 'fcs_results',
        ]);

        $candidateRecords = collect();
        $sourceTable = null;

        foreach ($fcsTablesWithFormat as $table) {
            if (!\Schema::hasTable($table)) continue;
            $records = DB::table($table)
                ->select("{$table}.*", 'candidates.id as candidate_id', DB::raw("COALESCE(NULLIF(candidates.candidate_id, ''), candidates.entry_number) as candidate_name"), 'examiners.id as examiner_id', 'examiners_groups.group_name', DB::raw("'$table' as source_table"))
                ->join('candidates', "{$table}.candidate_id", '=', 'candidates.id')
                ->join('examiners', "{$table}.examiner_id", '=', 'examiners.id')
                ->join('examiners_groups', "{$table}.group_id", '=', 'examiners_groups.id')
                ->where('candidates.id', $candidate_id)->where('examiners.id', $examinerId)->where("{$table}.exam_year", $currentExamYearId)->get();
            if ($records->isNotEmpty()) { $candidateRecords = $candidateRecords->merge($records); $sourceTable = $table; }
        }

        if ($candidateRecords->isEmpty()) return back()->with('error', 'No results found for this candidate.');

        foreach ($candidateRecords as $record) {
            $record->revisions = \App\Services\MarkRevisions::of($record->source_table, [$record->id])[$record->id] ?? [];
        }

        $clinicalRecords = $candidateRecords->where('exam_format', 'clinical');
        $vivaRecords = $candidateRecords->where('exam_format', 'viva');
        $candidateResult = (object)[
            'candidate_id' => $candidateRecords->first()->candidate_id,
            'candidate_name' => $candidateRecords->first()->candidate_name,
            'group_name' => $candidateRecords->first()->group_name,
            'remarks' => $candidateRecords->first()->remarks,
            'clinical_total' => $clinicalRecords->sum('total'),
            'viva_total' => $vivaRecords->sum('total'),
            'overall_total' => $candidateRecords->sum('total'),
            'clinical_records' => $clinicalRecords,
            'viva_records' => $vivaRecords,
        ];

        return view('examiner.view_fcs_results', ['candidateResult' => $candidateResult, 'header_title' => "Candidate Full Results", 'lastSource' => $sourceTable, 'examType' => preg_replace('/_results$/', '', (string) $this->baseTable($sourceTable))]);
    }

    public function viewCandidateResults($candidate_id, $station_id)
    {
        $examinerId = DB::table('examiners')->where('user_id', Auth::id())->value('id');
        if (!$examinerId) return back()->with('error', 'Examiner data not found.');

        $currentExamYearId = User::getCurrentYearId();
        $questionTables = $this->withSandbox(['mcs_results', 'gs_results']);
        $candidateRecords = collect();
        $sourceTable = null;

        foreach ($questionTables as $table) {
            if (!\Schema::hasTable($table)) continue;
            $records = DB::table($table)
                ->select("{$table}.*", 'candidates.id as candidate_id', DB::raw("COALESCE(NULLIF(candidates.candidate_id, ''), candidates.entry_number) as candidate_name"), 'examiners.id as examiner_id', 'examiners_groups.group_name', DB::raw("'$table' as source_table"))
                ->join('candidates', "{$table}.candidate_id", '=', 'candidates.id')
                ->join('examiners', "{$table}.examiner_id", '=', 'examiners.id')
                ->join('examiners_groups', "{$table}.group_id", '=', 'examiners_groups.id')
                ->where('candidates.id', $candidate_id)->where('examiners.id', $examinerId)
                ->where("{$table}.station_id", $station_id)->where("{$table}.exam_year", $currentExamYearId)->first();
            if ($records) { $candidateRecords->push($records); $sourceTable = $table; break; }
        }

        if ($candidateRecords->isEmpty()) return back()->with('error', 'No results found for this candidate.');

        $firstRecord = $candidateRecords->first();
        $candidateResult = (object)[
            'candidate_id'   => $firstRecord->candidate_id,
            'candidate_name' => $firstRecord->candidate_name,
            'group_name'     => $firstRecord->group_name,
            'station_id'     => $firstRecord->station_id,
            'question_mark'  => $firstRecord->question_mark,
            'total'          => $firstRecord->total,
            'overall'        => $firstRecord->overall ?? null,
            'remarks'        => $firstRecord->remarks ?? '',
            'source_table'   => $firstRecord->source_table,
            'created_at'     => $firstRecord->created_at ?? null,
            'updated_at'     => $firstRecord->updated_at ?? null,
            // `id` is the mark's own id here (candidate_id was replaced by the join)
            'revisions'      => \App\Services\MarkRevisions::of($firstRecord->source_table, [$firstRecord->id])[$firstRecord->id] ?? [],
        ];

        $candidateResult->station_label = "Station {$candidateResult->station_id}";

        return view('examiner.view_results', ['candidateResult' => $candidateResult, 'header_title' => "Candidate Results", 'lastSource' => $sourceTable]);
    }

    public function resubmit($candidate_id, $station_id)
    {
        $examinerId = DB::table('examiners')->where('user_id', Auth::id())->value('id');
        if (!$examinerId) return redirect()->back()->with('error', 'Examiner data not found.');

        $currentExamYearId = User::getCurrentYearId();
        $allTables = $this->withSandbox(array_merge(['mcs_results', 'gs_results'], [
            'cardiothoracic_results', 'urology_results', 'paediatric_results', 'ent_results',
            'plastic_surgery_results', 'neurosurgery_results', 'paediatric_orthopaedics_results', 'orthopaedic_results', 'fcs_results',
        ]));

        $candidateRecords = collect();
        $sourceTable = null;

        foreach ($allTables as $table) {
            if (!\Schema::hasTable($table)) continue;
            $records = DB::table($table)
                ->select("{$table}.*", 'candidates.id as candidates_id', DB::raw("COALESCE(NULLIF(candidates.candidate_id, ''), candidates.entry_number) as candidate_name"), 'examiners.id as examiner_id', 'examiners_groups.id as group_table_id', 'examiners_groups.group_name', DB::raw("'$table' as source_table"))
                ->join('candidates', "{$table}.candidate_id", '=', 'candidates.id')
                ->join('examiners', "{$table}.examiner_id", '=', 'examiners.id')
                ->join('examiners_groups', "{$table}.group_id", '=', 'examiners_groups.id')
                ->where('candidates.id', $candidate_id)->where('examiners.id', $examinerId)
                ->where("{$table}.station_id", $station_id)->where("{$table}.exam_year", $currentExamYearId)->get();
            if ($records->isNotEmpty()) { $candidateRecords = $candidateRecords->merge($records); $sourceTable = $table; break; }
        }

        if ($candidateRecords->isEmpty()) return redirect()->back()->with('error', 'Candidate evaluation not found.');

        $candidate = $candidateRecords->first();
        if (isset($candidate->group_name)) $candidate->g_id = trim(str_replace(['Group', 'group'], '', $candidate->group_name));
        if (isset($candidate->question_mark)) $candidate->question_mark = json_decode($candidate->question_mark, true);

        $fcsTablesWithFormat = ['cardiothoracic_results', 'urology_results', 'paediatric_results', 'ent_results', 'plastic_surgery_results', 'neurosurgery_results', 'paediatric_orthopaedics_results', 'orthopaedic_results', 'fcs_results'];

        $sourceTable = $this->baseTable($sourceTable); // a sandbox mark is edited exactly like a real one
        if ($sourceTable === 'gs_results') return view('examiner.gsresubmit', ['candidate' => $candidate, 'header_title' => 'Resubmit GS Evaluation']);
        if ($sourceTable === 'mcs_results') return view('examiner.resubmit', ['candidate' => $candidate, 'header_title' => 'Resubmit MCS Evaluation']);
        if (in_array($sourceTable, $fcsTablesWithFormat)) {
            $fullCandidate = DB::table('candidates')->where('id', $candidate_id)->first();
            $exam_name = DB::table('programmes')->where('id', $fullCandidate->programme_id)->value('programme_name') ?? 'Unknown Exam';
            $saved = $this->fcsSavedMarks($this->fcsMarksOf(DB::table('examiners')->where('user_id', Auth::id())->value('id'), $candidate_id));
            return view('examiner.fcs_resubmit_selection', ['candidate' => $fullCandidate, 'exam_name' => $exam_name, 'saved' => $saved, 'header_title' => 'Resubmit Clinical + Viva']);
        }

        return redirect()->back()->with('error', 'Unknown exam type.');
    }

    public function updateEvaluation(Request $request, $candidate_id, $station_id)
    {
        $examinerId = DB::table('examiners')->where('user_id', Auth::id())->value('id');
        if (!$examinerId) return $this->submissionResponse($request, 'error', 'Examiner data not found.', 403);

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'question_marks'   => 'required|array|min:1',
            'question_marks.*' => 'nullable|numeric|min:0',
            'total_marks'      => 'required|numeric|min:0',
        ]);
        if ($validator->fails()) return $this->submissionResponse($request, 'invalid', $validator->errors()->first(), 422);

        $tables = [
            'mcs_results' => ['grade_field' => 'overall'], 'gs_results' => ['grade_field' => null],
            'cardiothoracic_results' => ['grade_field' => 'grade'], 'ent_results' => ['grade_field' => 'grade'],
            'urology_results' => ['grade_field' => 'grade'], 'neurosurgery_results' => ['grade_field' => 'grade'],
            'plastics_results' => ['grade_field' => 'grade'], 'paediatrics_results' => ['grade_field' => 'grade'],
            'orthopaedic_results' => ['grade_field' => 'grade'],
        ];

        $evaluation = $sourceTable = null;
        foreach ($this->withSandbox(array_keys($tables)) as $table) {
            if (!\Schema::hasTable($table)) continue;
            $record = DB::table($table)->where('candidate_id', $candidate_id)->where('station_id', $station_id)->where('examiner_id', $examinerId)->first();
            if ($record) { $evaluation = $record; $sourceTable = $table; break; }
        }

        if (!$evaluation) return $this->submissionResponse($request, 'invalid', 'Evaluation not found.', 422);

        // The group is read-only here (and the form posts its name, not its id), so it is never rewritten.
        $updateData = ['station_id' => $request->station_id, 'question_mark' => json_encode($request->question_marks ?? []), 'total' => $request->total_marks, 'remarks' => $request->remarks];
        $gradeField = $tables[$this->baseTable($sourceTable)]['grade_field'] ?? null;
        if ($gradeField) $updateData[$gradeField] = $request->grade;

        \App\Services\MarkRevisions::keep($sourceTable, $evaluation->id, Auth::id(), 'web',
            fn () => DB::table($sourceTable)->where('candidate_id', $candidate_id)->where('station_id', $station_id)->where('examiner_id', $examinerId)->update($updateData));

        return $this->submissionResponse($request, 'success', 'Evaluation updated successfully.', 200, url('examiner/results'));
    }

    /**
     * An examiner's saved FCS marks of one candidate, one entry per station (an examiner may mark a candidate at several),
     * Clinical first: {format, station, label, total}. Each entry has its own Resubmit page.
     */
    private function fcsSavedMarks($records)
    {
        $names = [];
        $hasNames = \Illuminate\Support\Facades\Schema::hasTable('exam_stations');
        $byFormat = $hasNames && \Illuminate\Support\Facades\Schema::hasColumn('exam_stations', 'exam_format');

        return collect($records)->map(function ($r) use (&$names, $hasNames, $byFormat) {
            $format = ($r->exam_format ?? '') === 'viva' ? 'viva' : 'clinical';
            $exam = preg_replace('/_results$/', '', (string) $this->baseTable($r->source_table ?? ''));
            $names["$exam|$format"] ??= $hasNames
                ? DB::table('exam_stations')->where('exam_type', $exam)->when($byFormat, fn ($q) => $q->where('exam_format', $format))->pluck('name', 'station_number')->all()
                : [];

            return (object) ['format' => $format, 'station' => (int) $r->station_id, 'total' => $r->total,
                'label' => $names["$exam|$format"][$r->station_id] ?? (($format === 'viva' ? 'Viva ' : 'Station ') . $r->station_id)];
        })->sortBy(fn ($m) => [$m->format === 'viva' ? 1 : 0, $m->station])->values();
    }

    /** This examiner's saved marks of a candidate for the current year, with the table each is in. */
    private function fcsMarksOf($examinerId, $candidate_id)
    {
        $yearId = User::getCurrentYearId();
        $rows = collect();
        foreach ($this->withSandbox(['cardiothoracic_results','urology_results','paediatric_results','ent_results','plastic_surgery_results','neurosurgery_results','paediatric_orthopaedics_results','orthopaedic_results','fcs_results']) as $table) {
            if (!\Schema::hasTable($table)) continue;
            $rows = $rows->merge(DB::table($table)->where('candidate_id', $candidate_id)->where('examiner_id', $examinerId)->where('exam_year', $yearId)->orderBy('id')->get()
                ->each(function ($r) use ($table) { $r->source_table = $table; }));
        }

        return $rows;
    }

    public function showFcsResubmitSelection($candidate_id)
    {
        $candidate = DB::table('candidates')->where('id', $candidate_id)->first();
        if (!$candidate) return redirect()->back()->with('error', 'Candidate not found.');
        $programmeName = DB::table('programmes')->where('id', $candidate->programme_id)->value('name') ?? 'Unknown Exam';
        $examinerId = DB::table('examiners')->where('user_id', Auth::id())->value('id');
        $saved = $examinerId ? $this->fcsSavedMarks($this->fcsMarksOf($examinerId, $candidate_id)) : collect();
        return view('examiner.fcs_resubmit_selection', ['candidate' => $candidate, 'exam_name' => $programmeName, 'saved' => $saved, 'header_title' => 'Resubmit Evaluation']);
    }

    public function showFcsResubmitForm($candidate_id, $exam_format, $station = null)
    {
        $examinerId = DB::table('examiners')->where('user_id', Auth::id())->value('id');
        if (!$examinerId) return redirect()->back()->with('error', 'Examiner data not found.');

        $currentYearId = User::getCurrentYearId();
        $examinerGroupIds = DB::table('exams_groups')->where('exm_id', $examinerId)->where('year_id', $currentYearId)->pluck('group_id')->toArray();
        $groups = DB::table('examiners_groups')->get();
        $candidate = DB::table('candidates')->where('id', $candidate_id)->first();
        if (!$candidate) return redirect()->back()->with('error', 'Candidate not found.');

        $programmeToExamType = [1=>'cardiothoracic',3=>'neurosurgery',4=>'orthopaedic',5=>'ent',6=>'paediatric_orthopaedics',7=>'paediatric',8=>'plastic_surgery',9=>'urology',2=>'gs',10=>'mcs'];
        $exam_type = $programmeToExamType[$candidate->programme_id] ?? 'unknown';

        $mine = $this->fcsMarksOf($examinerId, $candidate_id)->where('exam_format', $exam_format)->values();
        if ($mine->isEmpty()) return redirect()->back()->with('error', 'No existing evaluation found for this exam format.');

        // the station asked for; without one, the only mark there is, else the examiner picks which
        if ($station !== null) {
            $existingRecord = $mine->first(fn ($r) => (int) $r->station_id === (int) $station);
            if (!$existingRecord) return redirect()->route('examiner.fcs.resubmit.selection', ['candidate_id' => $candidate_id])->with('error', 'You have no saved mark at that station. Choose one of yours below.');
        } elseif ($mine->count() > 1) {
            return redirect()->route('examiner.fcs.resubmit.selection', ['candidate_id' => $candidate_id])->with('success', 'You marked this candidate at more than one station. Choose the one to resubmit.');
        } else {
            $existingRecord = $mine->first();
        }
        $foundTable = $existingRecord->source_table;

        // How the saved marks split into cases: the layout saved with them, else the way the forms always did (Clinical is two
        // cases for neurosurgery, plastic surgery and urology and one for the rest; Viva is two).
        $savedMarks = json_decode($existingRecord->question_mark, true) ?: [];
        $caseLayout = \App\Services\ExamFormConfig::layout($exam_type, $exam_format, $existingRecord->case_layout ?? null, count($savedMarks));
        $casesCount = count($caseLayout);

        $candidateData = (object)[
            'candidates_id' => $candidate->id,
            'candidate_id'  => $candidate->candidate_id,
            'candidate_name'=> DB::table('users')->where('id', $candidate->user_id)->value('name'),
            'g_id'          => $existingRecord->group_id,
            'g_name'        => DB::table('examiners_groups')->where('id', $existingRecord->group_id)->value('group_name'),
            'station_id'    => $existingRecord->station_id,
            'station_name'  => (\Illuminate\Support\Facades\Schema::hasColumn('exam_stations', 'exam_format')
                                ? DB::table('exam_stations')->where('exam_type', $exam_type)->where('exam_format', $exam_format === 'viva' ? 'viva' : 'clinical')->where('station_number', $existingRecord->station_id)->value('name') : null)
                            ?: ($exam_format === 'viva' ? 'Viva ' . chr(64 + min(26, max(1, (int) $existingRecord->station_id))) . " ({$existingRecord->station_id})" : 'Station ' . $existingRecord->station_id),
            'question_mark' => json_decode($existingRecord->question_mark, true),
            'total'         => $existingRecord->total,
            'remarks'       => $existingRecord->remarks,
            'grade'         => $existingRecord->grade ?? ($existingRecord->overall ?? null),
        ];

        if (in_array($candidate->programme_id, [1,3,4,5,6,7,8,9])) {
            $examNames = ['cardiothoracic'=>'Cardiothoracic Surgery','urology'=>'Urology','orthopaedic'=>'Orthopaedic','paediatric'=>'Paediatric Surgery','ent'=>'ENT Surgery','plastic_surgery'=>'Plastic Surgery','neurosurgery'=>'Neurosurgery','paediatric_orthopaedics'=>'Paediatric Orthopaedics'];
            return view('examiner.resubmit_form_universal', ['candidate' => $candidateData, 'exam_name' => DB::table('programmes')->where('id', $candidate->programme_id)->value('name'), 'exam_type' => $exam_type, 'form_type' => $exam_format, 'cases_count' => $casesCount, 'caseLayout' => $caseLayout, 'formConfig' => \App\Services\ExamFormConfig::get($exam_type, $exam_format), 'programme_id' => $candidate->programme_id, 'groups' => $groups, 'examinerGroupIds' => $examinerGroupIds, 'header_title' => 'Resubmit '.ucfirst($exam_format), 'isResubmit' => true]);
        }

        return view('examiner.resubmit', ['candidate' => $candidateData, 'header_title' => 'Resubmit Evaluation', 'isResubmit' => true]);
    }

    public function updateEvaluationFcs(Request $request, $candidate_id)
    {
        $examinerId = DB::table('examiners')->where('user_id', Auth::id())->value('id');
        if (!$examinerId) return $this->submissionResponse($request, 'error', 'Examiner data not found.', 403);

        $currentYearId = User::getCurrentYearId();
        $fcsTablesWithFormat = ['cardiothoracic_results'=>['grade_field'=>'grade'],'urology_results'=>['grade_field'=>'grade'],'paediatric_results'=>['grade_field'=>'grade'],'ent_results'=>['grade_field'=>'grade'],'plastic_surgery_results'=>['grade_field'=>'grade'],'neurosurgery_results'=>['grade_field'=>'grade'],'paediatric_orthopaedics_results'=>['grade_field'=>'grade'],'orthopaedic_results'=>['grade_field'=>'grade'],'fcs_results'=>['grade_field'=>'grade']];

        $questionMarks = $request->question_marks ?? [];
        if (empty($questionMarks)) return $this->submissionResponse($request, 'invalid', 'No question marks provided.', 422);

        $updated = false;
        foreach ($this->withSandbox(array_keys($fcsTablesWithFormat)) as $table) {
            $settings = $fcsTablesWithFormat[$this->baseTable($table)];
            if (!\Schema::hasTable($table)) continue;
            $mine = DB::table($table)->where('candidate_id', $candidate_id)->where('examiner_id', $examinerId)->where('exam_format', $request->exam_format ?? $request->form_type)->where('exam_year', $currentYearId)->orderBy('id')->get();
            if ($mine->isEmpty()) continue;
            // the mark of the station on the form: an examiner may hold one at each of several stations
            $record = $mine->first(fn ($r) => (int) $r->station_id === (int) $request->station_id);
            // moved to another station since the form was opened: with one mark there is no doubt which was meant
            if (!$record && $mine->count() === 1) $record = $mine->first();
            if (!$record) return $this->submissionResponse($request, 'invalid', 'You have no saved mark at that station any more. Open it again from your results.', 422);
            // a resubmission never changes the station
            $updateData = ['group_id' => $request->group_id ?? $record->group_id, 'question_mark' => json_encode($questionMarks), 'total' => $request->total_marks ?? array_sum($questionMarks), 'remarks' => $request->remarks ?? $record->remarks, 'updated_at' => now()];
            if ($settings['grade_field'] && isset($request->grade)) $updateData[$settings['grade_field']] = $request->grade;
            // the resubmit form reports how many questions each case now has
            $layout = json_decode((string) $request->input('case_layout'), true);
            if (is_array($layout) && $layout && array_sum($layout) === count($questionMarks) && \App\Services\ExamFormConfig::tableHasLayout($table)) $updateData['case_layout'] = json_encode(array_map('intval', $layout));
            \App\Services\MarkRevisions::keep($table, $record->id, Auth::id(), 'web', fn () => DB::table($table)->where('id', $record->id)->update($updateData));
            $updated = true;
            break;
        }

        if (!$updated) return $this->submissionResponse($request, 'invalid', 'No evaluation found to update.', 422);
        return $this->submissionResponse($request, 'success', 'Evaluation updated successfully.', 200, url('examiner/results'));
    }

    public function cardiothoracicSelection() { return view('examiner.exam_type_selection', ['header_title'=>'FCS Cardiothoracic - Select Exam Type','exam_name'=>'Cardiothoracic Surgery','exam_type'=>'cardiothoracic']); }
    public function urologySelection() { return view('examiner.exam_type_selection', ['header_title'=>'FCS Urology - Select Exam Type','exam_name'=>'Urology','exam_type'=>'urology']); }
    public function orthopaedicSelection() { return view('examiner.exam_type_selection', ['header_title'=>'FCS Orthopaedic - Select Exam Type','exam_name'=>'Orthopaedic','exam_type'=>'orthopaedic']); }
    public function paediatricSelection() { return view('examiner.exam_type_selection', ['header_title'=>'FCS Paediatric - Select Exam Type','exam_name'=>'Paediatric Surgery','exam_type'=>'paediatric']); }
    public function entSelection() { return view('examiner.exam_type_selection', ['header_title'=>'FCS ENT - Select Exam Type','exam_name'=>'ENT Surgery','exam_type'=>'ent']); }
    public function plasticSurgerySelection() { return view('examiner.exam_type_selection', ['header_title'=>'FCS Plastic Surgery - Select Exam Type','exam_name'=>'Plastic Surgery','exam_type'=>'plastic_surgery']); }
    public function neurosurgerySelection() { return view('examiner.exam_type_selection', ['header_title'=>'FCS Neurosurgery - Select Exam Type','exam_name'=>'Neurosurgery','exam_type'=>'neurosurgery']); }
    public function paediatricOrthopaedicsSelection() { return view('examiner.exam_type_selection', ['header_title'=>'FCS Paediatric Orthopaedics - Select Exam Type','exam_name'=>'Paediatric Orthopaedics','exam_type'=>'paediatric_orthopaedics']); }

    public function cardiothoracicClinicalForm() { return $this->loadExamForm('cardiothoracic', 'clinical', 1, 1); }
    public function neurosurgeryClinicalForm()   { return $this->loadExamForm('neurosurgery',   'clinical', 3, 2); }
    public function orthopaedicClinicalForm()    { return $this->loadExamForm('orthopaedic',    'clinical', 4, 1); }
    public function entClinicalForm()            { return $this->loadExamForm('ent',             'clinical', 5, 1); }
    public function paediatricOrthopaedicsClinicalForm() { return $this->loadExamForm('paediatric_orthopaedics', 'clinical', 6, 1); }
    public function paediatricClinicalForm()     { return $this->loadExamForm('paediatric',      'clinical', 7, 1); }
    public function plasticSurgeryClinicalForm() { return $this->loadExamForm('plastic_surgery', 'clinical', 8, 2); }
    public function urologyClinicalForm()        { return $this->loadExamForm('urology',          'clinical', 9, 2); }
    public function cardiothoracicVivaForm()     { return $this->loadExamForm('cardiothoracic',  'viva', 1, 2); }
    public function neurosurgeryVivaForm()       { return $this->loadExamForm('neurosurgery',    'viva', 3, 2); }
    public function orthopaedicVivaForm()        { return $this->loadExamForm('orthopaedic',     'viva', 4, 2); }
    public function entVivaForm()                { return $this->loadExamForm('ent',              'viva', 5, 2); }
    public function paediatricOrthopaedicsVivaForm() { return $this->loadExamForm('paediatric_orthopaedics', 'viva', 6, 2); }
    public function paediatricVivaForm()         { return $this->loadExamForm('paediatric',       'viva', 7, 2); }
    public function plasticSurgeryVivaForm()     { return $this->loadExamForm('plastic_surgery',  'viva', 8, 2); }
    public function urologyVivaForm()            { return $this->loadExamForm('urology',           'viva', 9, 2); }

    private function loadExamForm($examType, $formType, $programmeId, $casesCount)
    {
        if ($formType === 'viva' && ! \App\Services\ExamViva::enabled($examType)) {
            return redirect("examiner/{$examType}")->with('error', 'This exam has no Viva form.');
        }
        // Not before the exams officer has started this exam: a waiting screen (with practice on the TEST groups).
        if ($waiting = $this->waitingScreen($examType, 'FCS ' . ucfirst(str_replace('_', ' ', $examType)) . ' - ' . ucfirst($formType), request()->url() . '?practice=1')) {
            return $waiting;
        }
        $practice = ! \App\Services\ExamControl::isOpen($examType) && request()->boolean('practice');
        $examinerId = DB::table('examiners')->where('user_id', Auth::id())->value('id');
        $currentYearId = User::getCurrentYearId();
        $currentYear = DB::table('years')->where('id', $currentYearId)->value('year_name');
        $programmeMap = ['cardiothoracic'=>1,'neurosurgery'=>3,'orthopaedic'=>4,'ent'=>5,'paediatric_orthopaedics'=>6,'paediatric'=>7,'plastic_surgery'=>8,'urology'=>9];
        $programmeId = $programmeMap[$examType] ?? null;
        $groupsWithCandidates = DB::table('candidates')->join('examiners_groups', 'candidates.group_id', '=', 'examiners_groups.id')->where('candidates.programme_id', $programmeId)->where('candidates.exam_year', $currentYear)->whereNotNull('candidates.group_id')->select('examiners_groups.id', 'examiners_groups.group_name')->distinct()->get()
            // TEST-PART1 is the Part I sandbox (it holds every specialty's candidates); each FCS specialty page only lists its own groups (e.g. TEST-FCS-URO).
            ->reject(fn ($g) => strcasecmp($g->group_name, 'TEST-PART1') === 0)->values();
        if ($practice) {
            $groupsWithCandidates = $groupsWithCandidates->filter(fn ($g) => strncasecmp((string) $g->group_name, 'TEST-', 5) === 0)->values();
        }
        $formConfig = \App\Services\ExamFormConfig::get($examType, $formType);
        $casesCount = count($formConfig['cases']);
        $examNames = ['cardiothoracic'=>'Cardiothoracic Surgery','urology'=>'Urology','orthopaedic'=>'Orthopaedic','paediatric'=>'Paediatric Surgery','ent'=>'ENT Surgery','plastic_surgery'=>'Plastic Surgery','neurosurgery'=>'Neurosurgery','paediatric_orthopaedics'=>'Paediatric Orthopaedics'];
        return view('examiner.universal_exam_form', ['header_title'=>'FCS '.$examNames[$examType].' - '.ucfirst($formType),'exam_name'=>$examNames[$examType],'exam_type'=>$examType,'form_type'=>$formType,'cases_count'=>$casesCount,'programme_id'=>$programmeId,'groups'=>$groupsWithCandidates,'stations'=>$this->stationsFor($examType, $formType),'formConfig'=>$formConfig]);
    }

    public function getExamCandidatesByGroup($examType, $groupId)
    {
        if (! $this->examMarksAllowed($examType, $groupId)) {
            return response()->json(['message' => 'The exam has not been started by the exams officer yet.', 'status' => 'locked'], 423);
        }
        $currentYearId = User::getCurrentYearId();
        $currentYear = DB::table('years')->where('id', $currentYearId)->value('year_name');
        $examinerId = $this->actingExaminer()?->id;
        if (!$examinerId) return response()->json(['error' => 'Examiner not found']);

        $programmeMap = ['cardiothoracic'=>1,'neurosurgery'=>3,'orthopaedic'=>4,'ent'=>5,'paediatric_orthopaedics'=>6,'paediatric'=>7,'plastic_surgery'=>8,'urology'=>9];
        $programmeId = $programmeMap[$examType] ?? null;
        if (!$programmeId) return response()->json(['error' => 'Invalid exam type']);

        $candidates = DB::table('candidates')->join('users', 'candidates.user_id', '=', 'users.id')
            ->where('candidates.programme_id', $programmeId)->where('candidates.group_id', $groupId)
            ->where('candidates.exam_year', $currentYear)->where('users.is_deleted', 0)
            ->select('candidates.id as candidates_id', DB::raw("COALESCE(NULLIF(candidates.candidate_id, ''), candidates.entry_number) as candidate_id"), 'users.name')
            ->orderBy('candidates.id', 'asc')->get();

        return response()->json($candidates);
    }

    public function submitExamEvaluation(Request $request)
    {
        $examiner = $this->actingExaminer();
        if (!$examiner) return $this->submissionResponse($request, 'error', 'Examiner data not found.', 403);

        if ($error = $this->submissionError($request, flat: false)) {
            return $this->submissionResponse($request, 'invalid', $error, 422);
        }

        $currentYearId = User::getCurrentYearId();
        $tableMap = ['cardiothoracic'=>'cardiothoracic_results','urology'=>'urology_results','paediatric'=>'paediatric_results','ent'=>'ent_results','orthopaedic'=>'orthopaedic_results','plastic_surgery'=>'plastic_surgery_results','neurosurgery'=>'neurosurgery_results','paediatric_orthopaedics'=>'paediatric_orthopaedics_results'];
        $tableName = $tableMap[$request->exam_type] ?? null;
        if (!$tableName) return $this->submissionResponse($request, 'invalid', 'Invalid exam type.', 422);

        if ($sandboxGroup = $this->candidateSandboxGroup($request->candidate_id)) $request->merge(['group_id' => $sandboxGroup]);
        $realTable = $tableName;
        $tableName = $this->resultsTable($tableName, $request->group_id);
        if ($tableName === null) return $this->sandboxUnavailable($request);
        // Real marks wait for the exams officer to start this exam (TEST- groups write to the test table, so they never do).
        if ($tableName === $realTable && ! \App\Services\ExamControl::isOpen($request->exam_type)) {
            return $this->submissionResponse($request, 'locked', 'The exam has not been started by the exams officer yet. Your mark was not saved.', 423);
        }

        $existingSubmission = DB::table($tableName)->where('candidate_id', $request->candidate_id)->where('examiner_id', $examiner->id)->where('station_id', $request->station_id)->where('exam_format', $request->form_type)->where('exam_year', $currentYearId)->first();
        if ($existingSubmission) return $this->submissionResponse($request, 'duplicate', 'Candidate marks already submitted for this station and format. Please use Resubmit to edit.', 409);

        $questionMarks = [];
        foreach ($request->all() as $key => $value) {
            if (strpos($key, 'question_marks_case') === 0 && is_array($value)) {
                foreach ($value as $index => $mark) {
                    if ($mark === "" || $mark === null) { $questionMarks[] = 0; continue; }
                    $questionMarks[] = $mark;
                }
            }
        }

        $row = ['candidate_id'=>$request->candidate_id,'examiner_id'=>$examiner->id,'station_id'=>$request->station_id,'group_id'=>$request->group_id,'exam_format'=>$request->form_type,'question_mark'=>json_encode($questionMarks),'total'=>$request->total_marks,'remarks'=>$request->remarks,'exam_year'=>$currentYearId,'created_at'=>now(),'updated_at'=>now()];
        // how many questions each case had, so the saved marks can be laid out again whatever the form becomes later
        $layout = \App\Services\ExamFormConfig::layoutFromRequest($request->all());
        if ($layout && array_sum($layout) === count($questionMarks) && \App\Services\ExamFormConfig::tableHasLayout($tableName)) $row['case_layout'] = json_encode($layout);
        DB::table($tableName)->insert($row);

        return $this->submissionResponse($request, 'success', ucfirst($request->exam_type) . ' evaluation submitted successfully.', 201);
    }
}
