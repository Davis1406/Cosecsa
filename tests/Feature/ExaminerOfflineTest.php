<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Server side of offline marking: the JSON replies the browser queue relies
 * on (success / duplicate / invalid), that the classic redirect flow still
 * works, and the manifest + token endpoints.
 *
 * Uses an in-memory SQLite database with just the tables these endpoints touch.
 */
class ExaminerOfflineTest extends TestCase
{
    private int $examinerId = 5;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        $this->createSchema();
        $this->seedBaseData();

        $this->withoutMiddleware();
        $this->actingAs(User::find(1));
    }

    // ── Marking endpoints ───────────────────────────────────────────────

    public function test_mcs_mark_is_saved_and_reported_as_success(): void
    {
        $this->postJson('examiner/examiner_form', $this->flatPayload(['overall' => 'Pass']))
            ->assertStatus(201)
            ->assertJson(['status' => 'success']);

        $row = DB::table('mcs_results')->first();
        $this->assertSame(10, (int) $row->candidate_id);
        $this->assertSame($this->examinerId, (int) $row->examiner_id);
        $this->assertSame('pass', $row->overall);
        $this->assertSame('[4,5.5]', $row->question_mark);
        $this->assertSame(2, (int) $row->exam_year); // years.id of 2026
    }

    public function test_a_real_mark_is_refused_until_the_exam_is_started_but_a_test_group_still_works(): void
    {
        DB::table('app_settings')->where('key', 'exam_control.mcs.2')->update(['value' => json_encode(['open' => false])]);

        // reported as "locked" so the device keeps the mark and syncs it later; nothing is written
        $this->postJson('examiner/examiner_form', $this->flatPayload(['overall' => 'pass']))
            ->assertStatus(423)
            ->assertJson(['status' => 'locked']);
        $this->assertSame(0, DB::table('mcs_results')->count());

        // the real candidate list is held back too, a test group's is not
        $this->getJson('get-mcs-candidates/3')->assertStatus(423);
        $this->assertNotSame(423, $this->getJson('get-mcs-candidates/17')->status()); // (this test schema has no users.is_deleted, so it may error after the guard)

        // once the officer starts the exam the same mark goes through
        DB::table('app_settings')->where('key', 'exam_control.mcs.2')->update(['value' => json_encode(['open' => true])]);
        $this->postJson('examiner/examiner_form', $this->flatPayload(['overall' => 'pass']))->assertStatus(201);
    }

    public function test_repeating_a_mark_is_a_duplicate_and_writes_nothing(): void
    {
        $payload = $this->flatPayload(['overall' => 'pass']);

        $this->postJson('examiner/examiner_form', $payload)->assertStatus(201);
        $this->postJson('examiner/examiner_form', $payload)
            ->assertStatus(409)
            ->assertJson(['status' => 'duplicate']);

        $this->assertSame(1, DB::table('mcs_results')->count());
    }

    public function test_a_different_station_for_the_same_candidate_is_not_a_duplicate(): void
    {
        $this->postJson('examiner/examiner_form', $this->flatPayload(['overall' => 'pass']))->assertStatus(201);
        $this->postJson('examiner/examiner_form', $this->flatPayload(['overall' => 'pass', 'station_id' => 2]))->assertStatus(201);

        $this->assertSame(2, DB::table('mcs_results')->count());
    }

    public function test_incomplete_marks_are_rejected_not_stored(): void
    {
        $payload = $this->flatPayload(['overall' => 'pass']);
        unset($payload['question_marks']);

        $this->postJson('examiner/examiner_form', $payload)
            ->assertStatus(422)
            ->assertJson(['status' => 'invalid']);

        $this->postJson('examiner/examiner_form', $this->flatPayload(['candidate_id' => 999999, 'overall' => 'pass']))
            ->assertStatus(422);

        $this->postJson('examiner/examiner_form', $this->flatPayload(['station_id' => 9, 'overall' => 'pass']))
            ->assertStatus(422);

        $this->assertSame(0, DB::table('mcs_results')->count());
    }

    public function test_general_surgery_mark_round_trip(): void
    {
        $payload = $this->flatPayload();

        $this->postJson('examiner/general_surgery', $payload)->assertStatus(201)->assertJson(['status' => 'success']);
        $this->postJson('examiner/general_surgery', $payload)->assertStatus(409)->assertJson(['status' => 'duplicate']);

        $this->assertSame(1, DB::table('gs_results')->count());
    }

    public function test_fcs_mark_is_saved_per_format_and_duplicates_are_per_format(): void
    {
        $clinical = $this->fcsPayload('clinical');
        $viva = $this->fcsPayload('viva');

        $this->postJson('examiner/submit-exam', $clinical)->assertStatus(201)->assertJson(['status' => 'success']);
        $this->postJson('examiner/submit-exam', $clinical)->assertStatus(409)->assertJson(['status' => 'duplicate']);
        $this->postJson('examiner/submit-exam', $viva)->assertStatus(201);

        $this->assertSame(2, DB::table('cardiothoracic_results')->count());
        $this->assertSame('[3,4,5]', DB::table('cardiothoracic_results')->where('exam_format', 'clinical')->value('question_mark'));
    }

    public function test_an_fcs_exam_that_was_not_started_refuses_real_marks_but_not_test_groups(): void
    {
        DB::table('app_settings')->where('key', 'exam_control.cardiothoracic.2')->update(['value' => json_encode(['open' => false])]);

        $this->postJson('examiner/submit-exam', $this->fcsPayload('clinical'))->assertStatus(423)->assertJson(['status' => 'locked']);
        $this->assertSame(0, DB::table('cardiothoracic_results')->count());
        // another FCS exam that was started is not held back
        $this->postJson('examiner/submit-exam', $this->fcsPayload('clinical', ['exam_type' => 'urology']))->assertStatus(201);
        // practice on a TEST- group stays open and writes to the test table
        $this->postJson('examiner/submit-exam', $this->fcsPayload('clinical', ['group_id' => 17]))->assertStatus(201);
        $this->assertSame(1, DB::table('test_cardiothoracic_results')->count());

        DB::table('app_settings')->where('key', 'exam_control.cardiothoracic.2')->update(['value' => json_encode(['open' => true])]);
        $this->postJson('examiner/submit-exam', $this->fcsPayload('clinical'))->assertStatus(201);
    }

    public function test_an_fcs_mark_remembers_how_many_questions_each_case_had(): void
    {
        $this->postJson('examiner/submit-exam', $this->fcsPayload('viva', [
            'question_marks_case1' => [2, 4, 6], 'question_marks_case2' => [8, 10], 'question_marks_case3' => [4],
        ]))->assertStatus(201);

        $row = DB::table('cardiothoracic_results')->where('exam_format', 'viva')->first();
        $this->assertSame('[2,4,6,8,10,4]', $row->question_mark);
        $this->assertSame('[3,2,1]', $row->case_layout);
        $this->assertSame([3, 2, 1], \App\Services\ExamFormConfig::layout('cardiothoracic', 'viva', $row->case_layout, 6));
    }

    public function test_marks_without_a_saved_layout_are_laid_out_the_way_the_forms_always_did(): void
    {
        $this->assertSame([3, 3], \App\Services\ExamFormConfig::layout('ent', 'viva', null, 6));
        $this->assertSame([4], \App\Services\ExamFormConfig::layout('ent', 'clinical', null, 4));
        $this->assertSame([3, 3], \App\Services\ExamFormConfig::layout('urology', 'clinical', null, 6));
        $this->assertSame([2, 2], \App\Services\ExamFormConfig::layout('paediatric', 'viva', null, 4));
        // a layout that does not add up to the marks is ignored, never trusted
        $this->assertSame([3, 3], \App\Services\ExamFormConfig::layout('ent', 'viva', '[9,9]', 6));
        $this->assertSame([2, 2, 2], \App\Services\ExamFormConfig::layout('ent', 'viva', '[2,2,2]', 6));
    }

    public function test_fcs_rejects_an_unknown_exam_type(): void
    {
        $this->postJson('examiner/submit-exam', $this->fcsPayload('clinical', ['exam_type' => 'nonsense']))
            ->assertStatus(422)
            ->assertJson(['status' => 'invalid']);
    }

    public function test_the_normal_form_post_still_redirects_back_with_a_flash_message(): void
    {
        $this->from('examiner/examiner_form')
            ->post('examiner/examiner_form', $this->flatPayload(['overall' => 'pass']))
            ->assertRedirect('examiner/examiner_form')
            ->assertSessionHas('success');

        $this->from('examiner/examiner_form')
            ->post('examiner/examiner_form', $this->flatPayload(['overall' => 'pass']))
            ->assertRedirect('examiner/examiner_form')
            ->assertSessionHas('error');

        $this->assertSame(1, DB::table('mcs_results')->count());
    }

    // ── Sandbox (TEST-…) groups ─────────────────────────────────────────

    public function test_marks_for_a_test_group_go_to_the_test_tables_only(): void
    {
        $this->postJson('examiner/examiner_form', $this->flatPayload(['group_id' => 17, 'overall' => 'pass']))->assertStatus(201);
        $this->postJson('examiner/general_surgery', $this->flatPayload(['group_id' => 17]))->assertStatus(201);
        $this->postJson('examiner/submit-exam', $this->fcsPayload('clinical', ['group_id' => 17]))->assertStatus(201);

        foreach (['mcs_results', 'gs_results', 'cardiothoracic_results'] as $table) {
            $this->assertSame(0, DB::table($table)->count(), "$table must stay untouched");
            $this->assertSame(1, DB::table("test_$table")->count(), "test_$table should hold the mark");
        }
        $this->assertSame(17, (int) DB::table('test_mcs_results')->value('group_id'));
    }

    public function test_a_sandbox_candidate_marked_under_a_real_group_still_lands_in_the_test_tables(): void
    {
        // The GS candidate list does not filter by group, so a sandbox candidate can be picked under real group A.
        $this->postJson('examiner/general_surgery', $this->flatPayload(['candidate_id' => 15, 'group_id' => 3]))->assertStatus(201);
        $this->postJson('examiner/examiner_form', $this->flatPayload(['candidate_id' => 15, 'group_id' => 3, 'overall' => 'pass']))->assertStatus(201);
        $this->postJson('examiner/submit-exam', $this->fcsPayload('clinical', ['candidate_id' => 15, 'group_id' => 3]))->assertStatus(201);

        foreach (['mcs_results', 'gs_results', 'cardiothoracic_results'] as $table) {
            $this->assertSame(0, DB::table($table)->count(), "$table must stay untouched");
            $this->assertSame(1, DB::table("test_$table")->count(), "test_$table should hold the mark");
            $this->assertSame(17, (int) DB::table("test_$table")->value('group_id'), 'the mark is filed under the candidate\'s sandbox group');
        }
    }

    public function test_a_real_candidate_under_a_real_group_still_goes_to_the_real_table(): void
    {
        $this->postJson('examiner/general_surgery', $this->flatPayload(['candidate_id' => 11, 'group_id' => 3]))->assertStatus(201);

        $this->assertSame(1, DB::table('gs_results')->count());
        $this->assertSame(0, DB::table('test_gs_results')->count());
    }

    public function test_duplicates_in_a_test_group_are_detected_in_the_test_table(): void
    {
        $payload = $this->flatPayload(['group_id' => 17]);

        $this->postJson('examiner/general_surgery', $payload)->assertStatus(201);
        $this->postJson('examiner/general_surgery', $payload)->assertStatus(409);

        $this->assertSame(1, DB::table('test_gs_results')->count());
    }

    public function test_a_real_mark_does_not_count_as_a_duplicate_of_a_test_mark(): void
    {
        $this->postJson('examiner/general_surgery', $this->flatPayload(['group_id' => 17]))->assertStatus(201);
        $this->postJson('examiner/general_surgery', $this->flatPayload(['group_id' => 3]))->assertStatus(201);

        $this->assertSame(1, DB::table('test_gs_results')->count());
        $this->assertSame(1, DB::table('gs_results')->count());
    }

    public function test_a_test_group_never_falls_back_to_the_real_table_when_the_test_table_is_missing(): void
    {
        Schema::drop('test_gs_results');

        $this->postJson('examiner/general_surgery', $this->flatPayload(['group_id' => 17]))
            ->assertStatus(422)
            ->assertJson(['status' => 'invalid']);

        $this->assertSame(0, DB::table('gs_results')->count());
    }

    // ── Results summary ─────────────────────────────────────────────────

    public function test_results_page_lists_real_and_sandbox_marks_and_flags_the_sandbox_ones(): void
    {
        $this->postJson('examiner/general_surgery', $this->flatPayload(['group_id' => 3]))->assertStatus(201);
        $this->postJson('examiner/general_surgery', $this->flatPayload(['group_id' => 17, 'candidate_id' => 11, 'station_id' => 2]))->assertStatus(201);

        $view = app(\App\Http\Controllers\CandidatesController::class)->results();
        $rows = $view->getData()['gsResults']->sortBy('station_id')->values();

        $this->assertCount(2, $rows);
        $this->assertSame('PEN-1', $rows[0]->candidate_name);   // PEN shown: no candidate number yet
        $this->assertFalse((bool) $rows[0]->is_test);
        $this->assertSame('A', $rows[0]->group_name);
        $this->assertTrue((bool) $rows[1]->is_test);
        $this->assertSame('TEST-PART1', $rows[1]->group_name);
    }

    public function test_results_page_groups_fcs_marks_per_candidate_and_keeps_sandbox_apart(): void
    {
        $this->postJson('examiner/submit-exam', $this->fcsPayload('clinical', ['group_id' => 3]))->assertStatus(201);
        $this->postJson('examiner/submit-exam', $this->fcsPayload('viva', ['group_id' => 3]))->assertStatus(201);
        $this->postJson('examiner/submit-exam', $this->fcsPayload('clinical', ['group_id' => 17]))->assertStatus(201);

        $fcs = app(\App\Http\Controllers\CandidatesController::class)->results()->getData()['fcsResults'];

        $this->assertCount(2, $fcs);
        $real = $fcs->firstWhere('is_test', false);
        $sandbox = $fcs->firstWhere('is_test', true);
        $this->assertSame(24.0, (float) $real->overall_total);       // clinical 12 + viva 12
        $this->assertSame(12.0, (float) $sandbox->overall_total);
        $this->assertSame('cardiothoracic_results', $real->source_table);
    }

    public function test_fcs_results_rows_link_straight_to_the_clinical_and_viva_resubmit_forms(): void
    {
        $this->postJson('examiner/submit-exam', $this->fcsPayload('clinical', ['group_id' => 3]))->assertStatus(201);

        $row = app(\App\Http\Controllers\CandidatesController::class)->results()->getData()['fcsResults']->first();
        $this->assertTrue($row->formats->has('clinical'));
        $this->assertFalse($row->formats->has('viva'));      // no Viva mark saved: no Viva button

        $this->postJson('examiner/submit-exam', $this->fcsPayload('viva', ['group_id' => 3]))->assertStatus(201);
        \Illuminate\Support\Facades\View::getFinder()->prependLocation(base_path('tests/Fixtures/views'));   // layout.app without the sidebar queries
        $html = view('examiner.results', [
            'mcsResults' => collect(), 'gsResults' => collect(), 'showMcs' => false, 'showGs' => false, 'showFcs' => true,
            'fcsResults' => app(\App\Http\Controllers\CandidatesController::class)->results()->getData()['fcsResults'],
        ])->render();

        $this->assertStringContainsString('examiner/fcs-resubmit/10/clinical/1"', $html);
        $this->assertStringContainsString('examiner/fcs-resubmit/10/viva/1"', $html);
        $this->assertStringNotContainsString('fcs-resubmit/10"', $html);   // not the generic choose-a-format page
    }

    public function test_urology_clinical_resubmit_page_lays_out_the_two_saved_cases(): void
    {
        // Urology Clinical is a two-case form (3 marks per case); the Resubmit page used to assume one case and crashed.
        $this->postJson('examiner/submit-exam', $this->fcsPayload('clinical', [
            'exam_type' => 'urology', 'candidate_id' => 20, 'question_marks_case1' => [4, 4, 4], 'question_marks_case2' => [2, 4, 4], 'total_marks' => 22,
        ]))->assertStatus(201);

        \Illuminate\Support\Facades\View::getFinder()->prependLocation(base_path('tests/Fixtures/views'));
        $response = $this->get('examiner/fcs-resubmit/20/clinical')->assertOk();
        $html = $response->getContent();

        $this->assertSame(6, substr_count($html, 'class="form-group question-block"'));   // the six saved marks, two cases of three
        $this->assertStringContainsString('Case 1', $html);
        $this->assertStringContainsString('Case 2', $html);
    }

    // ── Editing (resubmitting) saved marks ──────────────────────────────

    public function test_editing_an_mcs_mark_updates_it_and_replies_json(): void
    {
        $this->postJson('examiner/examiner_form', $this->flatPayload(['overall' => 'pass']))->assertStatus(201);

        $this->postJson('examiner/resubmit/10/1', [
            'group_id' => 3, 'station_id' => 1, 'question_marks' => [7, 8], 'total_marks' => 15, 'remarks' => 'Revised', 'grade' => 'borderline',
        ])->assertOk()->assertJson(['status' => 'success']);

        $row = DB::table('mcs_results')->first();
        $this->assertSame('[7,8]', $row->question_mark);
        $this->assertEquals(15, $row->total);
        $this->assertSame('borderline', $row->overall);
        $this->assertSame(1, DB::table('mcs_results')->count());
    }

    public function test_editing_the_same_mark_twice_is_safe_to_repeat(): void
    {
        $this->postJson('examiner/general_surgery', $this->flatPayload())->assertStatus(201);
        $edit = ['group_id' => 3, 'station_id' => 1, 'question_marks' => [9], 'total_marks' => 9, 'remarks' => ''];

        $this->postJson('examiner/resubmit/10/1', $edit)->assertOk();
        $this->postJson('examiner/resubmit/10/1', $edit)->assertOk();

        $this->assertSame('[9]', DB::table('gs_results')->value('question_mark'));
        $this->assertSame(1, DB::table('gs_results')->count());
    }

    public function test_editing_a_mark_that_does_not_exist_or_has_no_marks_is_rejected(): void
    {
        $this->postJson('examiner/resubmit/10/1', ['question_marks' => [5], 'total_marks' => 5])
            ->assertStatus(422)->assertJson(['status' => 'invalid', 'message' => 'Evaluation not found.']);

        $this->postJson('examiner/general_surgery', $this->flatPayload())->assertStatus(201);
        $this->postJson('examiner/resubmit/10/1', ['total_marks' => 5])->assertStatus(422)->assertJson(['status' => 'invalid']);
        $this->assertSame('[4,5.5]', DB::table('gs_results')->value('question_mark'));
    }

    public function test_the_classic_edit_form_still_redirects_to_the_results_page(): void
    {
        $this->postJson('examiner/general_surgery', $this->flatPayload())->assertStatus(201);

        $this->post('examiner/resubmit/10/1', ['group_id' => 3, 'station_id' => 1, 'question_marks' => [6], 'total_marks' => 6])
            ->assertRedirect(url('examiner/results'))
            ->assertSessionHas('success');
    }

    public function test_editing_an_fcs_mark_changes_only_that_format(): void
    {
        $this->postJson('examiner/submit-exam', $this->fcsPayload('clinical'))->assertStatus(201);
        $this->postJson('examiner/submit-exam', $this->fcsPayload('viva'))->assertStatus(201);

        $this->postJson('examiner/fcs-resubmit/10', [
            'form_type' => 'viva', 'group_id' => 3, 'station_id' => 1, 'question_marks' => [1, 2, 3], 'total_marks' => 6,
        ])->assertOk()->assertJson(['status' => 'success']);

        $this->assertSame('[1,2,3]', DB::table('cardiothoracic_results')->where('exam_format', 'viva')->value('question_mark'));
        $this->assertSame('[3,4,5]', DB::table('cardiothoracic_results')->where('exam_format', 'clinical')->value('question_mark'));
    }

    public function test_a_candidate_marked_at_two_stations_can_be_resubmitted_station_by_station(): void
    {
        $this->postJson('examiner/submit-exam', $this->fcsPayload('clinical', ['station_id' => 1]))->assertStatus(201);
        $this->postJson('examiner/submit-exam', $this->fcsPayload('clinical', ['station_id' => 2]))->assertStatus(201);
        $controller = app(\App\Http\Controllers\CandidatesController::class);
        $marks = fn (int $station) => DB::table('cardiothoracic_results')->where('station_id', $station)->value('question_mark');

        // the results page and the chooser offer each station
        $row = $controller->results()->getData()['fcsResults']->first();
        $this->assertSame([[1, 'clinical'], [2, 'clinical']], $row->saved->map(fn ($m) => [$m->station, $m->format])->all());
        $this->assertSame([1, 2], $controller->showFcsResubmitSelection(10)->getData()['saved']->pluck('station')->all());

        // each station opens its own mark; without a station, or with one not marked, the examiner is asked to choose
        $this->assertSame(2, (int) $controller->showFcsResubmitForm(10, 'clinical', 2)->getData()['candidate']->station_id);
        $this->assertSame(1, (int) $controller->showFcsResubmitForm(10, 'clinical', 1)->getData()['candidate']->station_id);
        foreach ([null, 5] as $station) {
            $this->assertStringEndsWith('examiner/fcs-resubmit/10', $controller->showFcsResubmitForm(10, 'clinical', $station)->getTargetUrl());
        }

        // saving the second station changes only the second
        $edit = ['form_type' => 'clinical', 'group_id' => 3, 'question_marks' => [9, 9, 9], 'total_marks' => 27];
        $this->postJson('examiner/fcs-resubmit/10', ['station_id' => 2] + $edit)->assertOk();
        $this->assertSame(['[3,4,5]', '[9,9,9]'], [$marks(1), $marks(2)]);
        // a station with no mark of theirs is refused when there are several to choose from
        $this->postJson('examiner/fcs-resubmit/10', ['station_id' => 5] + $edit)->assertStatus(422);
        $this->assertSame('[3,4,5]', $marks(1));
        $this->assertSame([1, 2], DB::table('cardiothoracic_results')->orderBy('id')->pluck('station_id')->map(fn ($s) => (int) $s)->all());
    }

    public function test_resubmitting_never_moves_a_mark_back_to_the_station_it_was_moved_from(): void
    {
        $this->postJson('examiner/submit-exam', $this->fcsPayload('clinical', ['station_id' => 1]))->assertStatus(201);
        DB::table('cardiothoracic_results')->update(['station_id' => 3]);   // moved by an admin while the form was open

        $this->postJson('examiner/fcs-resubmit/10', ['form_type' => 'clinical', 'group_id' => 3, 'station_id' => 1, 'question_marks' => [2, 2, 2], 'total_marks' => 6])->assertOk();

        $this->assertSame([3, '[2,2,2]'], [(int) DB::table('cardiothoracic_results')->value('station_id'), DB::table('cardiothoracic_results')->value('question_mark')]);
    }

    public function test_fcs_edit_without_marks_or_without_an_existing_mark_is_rejected(): void
    {
        $this->postJson('examiner/fcs-resubmit/10', ['form_type' => 'viva', 'question_marks' => [1]])
            ->assertStatus(422)->assertJson(['status' => 'invalid']);

        $this->postJson('examiner/fcs-resubmit/10', ['form_type' => 'viva'])
            ->assertStatus(422)->assertJson(['status' => 'invalid']);
    }

    public function test_manifest_lists_the_profile_pages_and_the_view_and_resubmit_pages_for_saved_and_sandbox_results(): void
    {
        $this->postJson('examiner/examiner_form', $this->flatPayload(['overall' => 'pass']))->assertStatus(201);
        $this->postJson('examiner/submit-exam', $this->fcsPayload('clinical'))->assertStatus(201);
        $this->postJson('examiner/submit-exam', $this->fcsPayload('clinical', ['group_id' => 17, 'candidate_id' => 11]))->assertStatus(201); // sandbox

        $pages = array_map(fn ($u) => parse_url($u, PHP_URL_PATH), $this->getJson('examiner/offline/manifest')->assertOk()->json('pages'));

        foreach (['/examiner/profile_settings', '/examiner/edit_info/5',
                  '/examiner/resubmit/10/1', '/examiner/view_results/10/1',
                  '/examiner/fcs-resubmit/10', '/examiner/fcs-resubmit/10/clinical/1', '/examiner/view_fcs_results/10'] as $path) {
            $this->assertContains($path, $pages);
        }
        $this->assertNotContains('/examiner/fcs-resubmit/10/viva/1', $pages);   // no viva mark yet
        $this->assertContains('/examiner/fcs-resubmit/11', $pages);           // sandbox marks can be edited too
        $this->assertContains('/examiner/fcs-resubmit/11/clinical/1', $pages);
        $this->assertSame(count($pages), count(array_unique($pages)));
    }

    // ── Sandbox marks can be viewed and edited like real ones ───────────

    public function test_a_sandbox_mark_can_be_edited_and_keeps_its_group(): void
    {
        $this->postJson('examiner/examiner_form', $this->flatPayload(['group_id' => 17, 'overall' => 'pass']))->assertStatus(201);

        // The MCS/GS edit form posts the group's *name*, not its id; the edit must not write that into group_id.
        $this->postJson('examiner/resubmit/10/1', [
            'group_id' => 'PART1', 'station_id' => 1, 'question_marks' => [8, 9], 'total_marks' => 17, 'remarks' => 'Fixed', 'grade' => 'fail',
        ])->assertOk()->assertJson(['status' => 'success']);

        $row = DB::table('test_mcs_results')->first();
        $this->assertSame('[8,9]', $row->question_mark);
        $this->assertSame('fail', $row->overall);
        $this->assertSame(17, (int) $row->group_id);
        $this->assertSame(0, DB::table('mcs_results')->count());
    }

    public function test_a_real_mark_edit_no_longer_rewrites_its_group(): void
    {
        $this->postJson('examiner/general_surgery', $this->flatPayload(['group_id' => 4]))->assertStatus(201);

        $this->postJson('examiner/resubmit/10/1', ['group_id' => 'A', 'station_id' => 1, 'question_marks' => [3], 'total_marks' => 3])->assertOk();

        $this->assertSame(4, (int) DB::table('gs_results')->value('group_id'));
    }

    public function test_resubmit_and_view_pages_find_a_sandbox_mark(): void
    {
        $this->postJson('examiner/general_surgery', $this->flatPayload(['group_id' => 17]))->assertStatus(201);
        $controller = app(\App\Http\Controllers\CandidatesController::class);

        $edit = $controller->resubmit(10, 1);
        $this->assertSame('examiner.gsresubmit', $edit->name());
        $this->assertSame('TEST-PART1', $edit->getData()['candidate']->group_name);

        $view = $controller->viewCandidateResults(10, 1);
        $this->assertSame('PEN-1', $view->getData()['candidateResult']->candidate_name);
    }

    public function test_fcs_view_and_edit_pages_find_sandbox_marks_including_orthopaedic(): void
    {
        $this->postJson('examiner/submit-exam', $this->fcsPayload('clinical', ['group_id' => 17]))->assertStatus(201);
        $controller = app(\App\Http\Controllers\CandidatesController::class);

        $view = $controller->viewFcsResults(10);
        $this->assertSame('examiner.view_fcs_results', $view->name());
        $this->assertEquals(12, $view->getData()['candidateResult']->clinical_total);

        $edit = $controller->resubmit(10, 1);
        $this->assertSame('examiner.fcs_resubmit_selection', $edit->name());
    }

    public function test_the_general_surgery_list_holds_only_candidates_who_are_fee_paid_and_promoted(): void
    {
        $add = function (int $id, ?int $group, ?string $paid, bool $promoted) {
            DB::table('users')->insert(['id' => 100 + $id, 'name' => "Candidate $id"]);
            DB::table('candidates')->insert(['id' => $id, 'user_id' => 100 + $id, 'programme_id' => 2, 'group_id' => $group, 'exam_year' => '2026',
                'entry_number' => "PEN-$id", 'candidate_id' => $paid === 'Yes' && $promoted ? "GS-0$id" : null, 'fee_paid' => $paid, 'part_two_promoted_at' => $promoted ? now() : null]);
        };
        $add(21, 3, 'Yes', true);
        $add(22, null, 'Yes', true);   // sits, not yet placed in a group
        $add(23, null, 'Yes', false);  // paid, not promoted
        $add(24, 3, 'No', true);       // promoted, not paid
        $add(25, null, null, false);
        $add(26, 17, 'No', false);     // a practice candidate

        $listed = fn (int $group) => array_column($this->getJson("get-gs-candidates/{$group}")->assertOk()->json(), 'candidates_id');

        $this->assertSame([21, 22], $listed(3));
        DB::table('users')->insert(['id' => 200, 'name' => 'Practice']);
        DB::table('candidates')->where('id', 15)->update(['user_id' => 200]);
        $this->assertSame([15, 26], $listed(17), 'a TEST group still lists its own candidates, paid or not');
    }

    // ── Offline support endpoints ───────────────────────────────────────

    public function test_token_endpoint_returns_a_fresh_token_and_the_user_and_is_not_cacheable(): void
    {
        $response = $this->withSession(['seed' => 1])->getJson('examiner/offline/token')->assertOk();

        $response->assertJson(['user_id' => 1]);
        $this->assertNotEmpty($response->json('token'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    /** @return array{0: array<int, string>, 1: array<int, string>, 2: array<string, mixed>} pages, candidate lists, the reply */
    private function manifest(string $query = ''): array
    {
        $manifest = $this->getJson('examiner/offline/manifest' . $query)->assertOk()->json();
        $pages = array_map(fn ($u) => parse_url($u, PHP_URL_PATH), $manifest['pages']);
        $data = array_map(fn ($u) => parse_url($u, PHP_URL_PATH), $manifest['data']);
        sort($data);

        return [$pages, $data, $manifest];
    }

    private function lock(string ...$exams): void
    {
        foreach ($exams as $exam) {
            DB::table('app_settings')->where('key', "exam_control.$exam.2")->delete();
        }
    }

    public function test_manifest_holds_the_examiners_own_exam_and_the_started_ones_they_may_mark(): void
    {
        DB::table('examiners')->where('id', $this->examinerId)->update(['specialty' => 'FCS Cardiothoracic Surgery']);
        [$pages, $data, $manifest] = $this->manifest();

        $this->assertSame(1, $manifest['user_id']);
        // their own, and MCS because it is started (every specialty examines it); General Surgery and Urology are started but not theirs
        $this->assertSame(['cardiothoracic', 'mcs'], $manifest['exams']);
        $this->assertSame(['cardiothoracic', 'gs', 'mcs', 'urology'], $manifest['started']);
        $this->assertSame(['cardiothoracic', 'mcs'], $manifest['watch']);
        $this->assertEqualsCanonicalizing(['/examiner/dashboard', '/examiner/results', '/examiner/profile_settings', '/examiner/edit_info/5',
            '/examiner/cardiothoracic', '/examiner/cardiothoracic/clinical', '/examiner/cardiothoracic/viva', '/examiner/examiner_form'], $pages);
        $this->assertSame(['/get-exam-candidates/cardiothoracic/3', '/get-mcs-candidates/4'], $data);
    }

    public function test_manifest_adds_an_exam_whose_form_was_opened_and_one_already_marked_while_started(): void
    {
        DB::table('examiners')->where('id', $this->examinerId)->update(['specialty' => 'FCS Cardiothoracic Surgery']);
        $this->lock('mcs');

        [$pages, $data] = $this->manifest('?exams=urology,nonsense');
        $this->assertContains('/examiner/urology/clinical', $pages);
        $this->assertNotContains('/examiner/general_surgery', $pages);
        $this->assertSame(['/get-exam-candidates/cardiothoracic/3', '/get-exam-candidates/urology/3'], $data);

        $this->postJson('examiner/general_surgery', $this->flatPayload(['candidate_id' => 11, 'overall' => 'pass']))->assertStatus(201);
        [$pages, $data, $manifest] = $this->manifest();
        $this->assertContains('gs', $manifest['exams']);
        $this->assertContains('/examiner/general_surgery', $pages);
        $this->assertContains('/examiner/resubmit/11/1', $pages);
        $this->assertContains('/get-gs-candidates/3', $data);
        $this->assertNotContains('/get-gs-candidates/17', $data, 'practice lists are not needed once the exam is started');
    }

    public function test_manifest_keeps_the_practice_group_while_the_exam_is_not_started(): void
    {
        DB::table('examiners')->where('id', $this->examinerId)->update(['specialty' => 'General Surgery']);
        $this->lock('mcs', 'gs');

        [$pages, $data] = $this->manifest();
        $this->assertContains('/examiner/general_surgery', $pages);
        $this->assertSame(['/get-gs-candidates/17', '/get-gs-candidates/3'], $data);
    }

    public function test_a_saved_examiner_list_decides_the_own_exam_before_the_recorded_specialty(): void
    {
        DB::table('examiners')->where('id', $this->examinerId)->update(['specialty' => 'General Surgery']);
        DB::table('app_settings')->insert(['key' => 'exam_pool.urology.2', 'value' => json_encode([['id' => $this->examinerId, 'role' => 'Examiner']])]);
        $this->lock('mcs');

        $this->assertSame(['urology'], $this->manifest()[2]['exams']);
    }

    public function test_manifest_has_no_candidate_urls_without_a_current_exam_year(): void
    {
        DB::table('years')->delete();

        $this->getJson('examiner/offline/manifest')->assertOk()->assertJson(['data' => []]);
    }

    // ── Fixtures ────────────────────────────────────────────────────────

    private function flatPayload(array $overrides = []): array
    {
        return array_merge([
            'candidate_id'   => 10,
            'group_id'       => 3,
            'station_id'     => 1,
            'question_marks' => [4, 5.5],
            'total_marks'    => 9.5,
            'remarks'        => 'Good',
        ], $overrides);
    }

    private function fcsPayload(string $format, array $overrides = []): array
    {
        return array_merge([
            'exam_type'            => 'cardiothoracic',
            'form_type'            => $format,
            'candidate_id'         => 10,
            'group_id'             => 3,
            'station_id'           => 1,
            'question_marks_case1' => [3, 4],
            'question_marks_case2' => [5],
            'total_marks'          => 12,
            'remarks'              => '',
        ], $overrides);
    }

    private function seedBaseData(): void
    {
        DB::table('users')->insert(['id' => 1, 'name' => 'Dr Examiner', 'email' => 'e@example.org', 'password' => 'x']);
        DB::table('examiners')->insert(['id' => $this->examinerId, 'user_id' => 1]);
        DB::table('years')->insert(['id' => 2, 'year_name' => '2026']);
        // The exams officer has started these exams (see App\Services\ExamControl); the tests that check the guard lock them again.
        foreach (['mcs', 'gs', 'cardiothoracic', 'urology'] as $exam) {
            DB::table('app_settings')->insert(['key' => "exam_control.$exam.2", 'value' => json_encode(['open' => true])]);
        }
        DB::table('programmes')->insert([['id' => 1, 'name' => 'Cardiothoracic', 'programme_name' => 'Cardiothoracic'], ['id' => 9, 'name' => 'Urologic', 'programme_name' => 'Urologic']]);
        DB::table('examiners_groups')->insert([['id' => 3, 'group_name' => 'A'], ['id' => 4, 'group_name' => 'B'], ['id' => 17, 'group_name' => 'TEST-PART1']]);

        DB::table('candidates')->insert([
            ['id' => 10, 'programme_id' => 1, 'group_id' => 3, 'exam_year' => '2026', 'entry_number' => 'PEN-1'],
            ['id' => 11, 'programme_id' => 2, 'group_id' => 3, 'exam_year' => '2026', 'entry_number' => 'PEN-2'],
            ['id' => 12, 'programme_id' => 10, 'group_id' => 4, 'exam_year' => '2026', 'entry_number' => 'PEN-3'],
            ['id' => 13, 'programme_id' => 1, 'group_id' => 4, 'exam_year' => '2025', 'entry_number' => 'PEN-4'], // other year
            ['id' => 14, 'programme_id' => 1, 'group_id' => null, 'exam_year' => '2026', 'entry_number' => 'PEN-5'], // ungrouped
            ['id' => 15, 'programme_id' => 2, 'group_id' => 17, 'exam_year' => '2026', 'entry_number' => 'PEN-6'], // sandbox candidate
            ['id' => 20, 'programme_id' => 9, 'group_id' => 3, 'exam_year' => '2026', 'entry_number' => 'PEN-7'], // urology
        ]);
    }

    private function createSchema(): void
    {
        Schema::create('users', function ($t) {
            $t->increments('id');
            $t->string('name')->nullable();
            $t->string('email')->nullable();
            $t->string('password')->nullable();
            $t->string('remember_token')->nullable();
            $t->integer('is_deleted')->default(0);
            $t->timestamps();
        });
        Schema::create('examiners', function ($t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->string('specialty')->nullable();
        });
        Schema::create('years', function ($t) {
            $t->increments('id');
            $t->string('year_name');
        });
        Schema::create('app_settings', function ($t) {
            $t->increments('id');
            $t->string('key')->unique();
            $t->text('value')->nullable();
            $t->timestamps();
        });
        Schema::create('examiners_groups', function ($t) {
            $t->increments('id');
            $t->string('group_name');
        });
        Schema::create('programmes', function ($t) {
            $t->increments('id');
            $t->string('name')->nullable();
            $t->string('programme_name')->nullable();
        });
        Schema::create('exams_groups', function ($t) {
            $t->increments('id');
            $t->integer('exm_id')->nullable();
            $t->integer('group_id')->nullable();
            $t->integer('year_id')->nullable();
        });
        Schema::create('candidates', function ($t) {
            $t->increments('id');
            $t->integer('programme_id')->nullable();
            $t->integer('group_id')->nullable();
            $t->string('exam_year')->nullable();
            $t->string('candidate_id')->nullable();
            $t->string('entry_number')->nullable();
            $t->integer('user_id')->nullable();
            $t->string('fee_paid')->nullable();
            $t->timestamp('part_two_promoted_at')->nullable();
        });

        $resultTables = ['mcs_results', 'gs_results', 'cardiothoracic_results', 'urology_results'];
        foreach (array_merge($resultTables, array_map(fn ($t) => "test_$t", $resultTables)) as $table) {
            Schema::create($table, function ($t) use ($table) {
                $t->increments('id');
                $t->integer('candidate_id');
                $t->integer('examiner_id');
                $t->integer('station_id');
                $t->integer('group_id')->nullable();
                $t->text('question_mark')->nullable();
                $t->decimal('total', 8, 2)->nullable();
                $t->string('remarks')->nullable();
                $t->integer('exam_year');
                if (str_ends_with($table, 'mcs_results')) $t->string('overall')->nullable();
                if (str_ends_with($table, 'cardiothoracic_results') || str_ends_with($table, 'urology_results')) { $t->string('exam_format')->nullable(); $t->text('case_layout')->nullable(); }
                $t->timestamps();
            });
        }
    }
}
