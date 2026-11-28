<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Exam Simulation: the real marking code, but every mark lands in sim_<table> and never in a real or practice table. */
class ExamSimulationTest extends TestCase
{
    private const RESULTS = ['mcs_results', 'gs_results', 'urology_results'];

    private const BASE = 'admin/exams/simulation/as/5';

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('users', fn ($t) => [$t->increments('id'), $t->string('name')->nullable(), $t->integer('is_deleted')->default(0)]);
        Schema::create('examiners', fn ($t) => [$t->increments('id'), $t->integer('user_id'), $t->string('examiner_id')->nullable()]);
        Schema::create('years', fn ($t) => [$t->increments('id'), $t->string('year_name')]);
        Schema::create('examiners_groups', fn ($t) => [$t->increments('id'), $t->string('group_name')]);
        Schema::create('exams_groups', fn ($t) => [$t->increments('id'), $t->integer('exm_id'), $t->integer('group_id'), $t->integer('year_id')]);
        Schema::create('app_settings', fn ($t) => [$t->increments('id'), $t->string('key'), $t->text('value')->nullable()]);
        Schema::create('candidates', function ($t) {
            $t->increments('id'); $t->integer('programme_id'); $t->integer('group_id')->nullable(); $t->integer('afternoon_group_id')->nullable(); $t->string('exam_year'); $t->string('candidate_id')->nullable();
            $t->string('entry_number')->nullable(); $t->integer('user_id'); $t->string('fee_paid')->nullable(); $t->timestamp('part_two_promoted_at')->nullable();
        });
        foreach (self::RESULTS as $table) {
            foreach (["", "sim_", "test_"] as $prefix) {
                Schema::create($prefix . $table, function ($t) use ($table) {
                    $t->increments('id'); $t->integer('candidate_id'); $t->integer('examiner_id'); $t->integer('station_id'); $t->integer('group_id')->nullable();
                    $t->text('question_mark')->nullable(); $t->decimal('total', 8, 2)->nullable(); $t->string('remarks')->nullable(); $t->integer('exam_year');
                    if ($table === 'mcs_results') $t->string('overall')->nullable();
                    if ($table === 'urology_results') { $t->string('exam_format')->nullable(); $t->text('case_layout')->nullable(); }
                    $t->timestamps();
                });
            }
        }

        $year = date('Y');
        DB::table('years')->insert(['id' => 2, 'year_name' => $year]);
        DB::table('users')->insert([['id' => 1, 'name' => 'Admin'], ['id' => 2, 'name' => 'Dr Examiner'], ['id' => 3, 'name' => 'Cand']]);
        DB::table('examiners')->insert(['id' => 5, 'user_id' => 2, 'examiner_id' => 'EXA5']);
        DB::table('examiners_groups')->insert([['id' => 12, 'group_name' => 'L'], ['id' => 17, 'group_name' => 'TEST-PART1']]);
        foreach ([[10, 10, 12], [11, 2, 12], [12, 9, 12], [13, 2, 17]] as [$id, $programme, $group]) {
            DB::table('candidates')->insert(['id' => $id, 'programme_id' => $programme, 'group_id' => $group, 'exam_year' => $year, 'candidate_id' => "N$id", 'user_id' => 3, 'fee_paid' => 'Yes', 'part_two_promoted_at' => now()]);
        }
        // no exam is started (no exam_control rows): real marking is locked throughout

        $this->withoutMiddleware();
        $this->signIn(['examiners.manage']);
    }

    private function signIn(array $permissions): void
    {
        $user = new class extends User {
            public array $perms = [];
            public function hasPermission(string $key): bool { return in_array($key, $this->perms, true); }
        };
        $user->forceFill(['id' => 1, 'name' => 'Admin']);
        $user->perms = $permissions;
        $this->actingAs($user);
    }

    private function counts(string $prefix = ''): array
    {
        return array_map(fn ($t) => DB::table($prefix . $t)->count(), self::RESULTS);
    }

    private function flat(int $candidate, array $extra = []): array
    {
        return $extra + ['candidate_id' => $candidate, 'group_id' => 12, 'station_id' => 1, 'question_marks' => [4, 6], 'total_marks' => 10, 'remarks' => 'ok'];
    }

    private function fcs(int $candidate): array
    {
        return ['form_type' => 'viva', 'candidate_id' => $candidate, 'group_id' => 12, 'station_id' => 1, 'question_marks_case1' => [4, 6], 'question_marks_case2' => [8], 'total_marks' => 18];
    }

    public function test_marks_from_all_three_forms_are_saved_to_the_simulation_only(): void
    {
        $this->postJson(self::BASE . '/mark/mcs', $this->flat(10, ['overall' => 'Pass']))->assertStatus(201)->assertJsonPath('status', 'success');
        $this->postJson(self::BASE . '/mark/gs', $this->flat(11))->assertStatus(201);
        $this->postJson(self::BASE . '/mark/urology', $this->fcs(12))->assertStatus(201);
        // even a practice candidate, or a form that names a practice group, stays in the simulation
        $this->postJson(self::BASE . '/mark/gs', $this->flat(13, ['group_id' => 17]))->assertStatus(201);

        $this->assertSame([1, 2, 1], $this->counts('sim_'));
        $this->assertSame([0, 0, 0], $this->counts());
        $this->assertSame([0, 0, 0], $this->counts('test_'));
        $this->assertSame(5, (int) DB::table('sim_gs_results')->value('examiner_id'), 'marked as the chosen examiner');

        $this->postJson(self::BASE . '/mark/gs', $this->flat(11))->assertStatus(409)->assertJsonPath('status', 'duplicate');
    }

    public function test_the_real_forms_still_refuse_marks_for_an_exam_that_was_not_started(): void
    {
        $examiner = new class extends User {};
        $examiner->forceFill(['id' => 2]);
        $this->actingAs($examiner);

        $this->postJson('examiner/general_surgery', $this->flat(11))->assertStatus(423);
        $this->postJson('examiner/submit-exam', ['exam_type' => 'urology'] + $this->fcs(12))->assertStatus(423);
        $this->getJson('get-gs-candidates/12')->assertStatus(423);
        $this->assertSame([0, 0, 0], $this->counts());
        $this->assertSame([0, 0, 0], $this->counts('sim_'));
    }

    public function test_candidate_lists_and_what_was_marked_work_without_starting_the_exam(): void
    {
        $this->assertSame([11], array_column($this->getJson(self::BASE . '/candidates/gs/12')->assertOk()->json(), 'candidates_id'));
        $this->assertSame([10], array_column($this->getJson(self::BASE . '/candidates/mcs/12')->assertOk()->json(), 'candidates_id'));
        $this->assertSame([12], array_column($this->getJson(self::BASE . '/candidates/urology/12')->assertOk()->json(), 'candidates_id'));

        DB::table('gs_results')->insert(['candidate_id' => 11, 'examiner_id' => 5, 'station_id' => 8, 'group_id' => 12, 'exam_year' => 2]);
        $this->postJson(self::BASE . '/mark/gs', $this->flat(11, ['station_id' => 3]))->assertStatus(201);
        $this->assertSame([3], $this->getJson(self::BASE . '/examined/gs?ids=11&group_id=12')->assertOk()->json('marks.11.mine'), 'the real mark is not shown');
    }

    public function test_the_general_surgery_list_says_which_stations_each_candidate_is_at(): void
    {
        $year = date('Y');
        // 21 sits group L in the morning, 22 in the afternoon, 23 neither; 11 has one sitting only (set up above)
        foreach ([[21, 12, 13], [22, 13, 12], [23, 13, 14]] as [$id, $morning, $afternoon]) {
            DB::table('candidates')->insert(['id' => $id, 'programme_id' => 2, 'group_id' => $morning, 'afternoon_group_id' => $afternoon, 'exam_year' => $year, 'candidate_id' => "N$id", 'user_id' => 3, 'fee_paid' => 'Yes', 'part_two_promoted_at' => now()]);
        }
        $list = collect($this->getJson(self::BASE . '/candidates/gs/12')->assertOk()->json())->keyBy('candidates_id');

        $this->assertSame([11, 21, 22, 23], $list->keys()->all(), 'everyone stays in the list');
        $this->assertSame([range(1, 8), null], [$list[11]['stations'], $list[11]['session']]);
        $this->assertSame([[1, 2, 3, 4], 'Morning'], [$list[21]['stations'], $list[21]['session']]);
        $this->assertSame([[5, 6, 7, 8], 'Afternoon'], [$list[22]['stations'], $list[22]['session']]);
        $this->assertSame([], $list[23]['stations']);
        $this->assertArrayNotHasKey('group_id', $list[21]);
        // a group nobody is placed in lists everyone as before
        $this->assertArrayNotHasKey('stations', $this->getJson(self::BASE . '/candidates/gs/99')->assertOk()->json(0));
    }

    public function test_it_needs_examiners_manage_a_real_examiner_and_a_simulation_table(): void
    {
        $this->postJson('admin/exams/simulation/as/999/mark/gs', $this->flat(11))->assertStatus(404);
        Schema::drop('sim_gs_results');
        $this->postJson(self::BASE . '/mark/gs', $this->flat(11))->assertStatus(422);
        $this->signIn(['examiners.view']);
        $this->postJson(self::BASE . '/mark/mcs', $this->flat(10, ['overall' => 'pass']))->assertStatus(403);
        $this->getJson(self::BASE . '/candidates/gs/12')->assertStatus(403);
        $this->assertSame([0, 0, 0], $this->counts());
        $this->assertSame([0, 0, 0], $this->counts('test_'));
        $this->assertSame(0, DB::table('sim_mcs_results')->count());
    }
}
