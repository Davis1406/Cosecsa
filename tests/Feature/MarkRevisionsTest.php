<?php

namespace Tests\Feature;

use App\Services\MarkRevisions;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** The review log of a saved mark: the first mark, the second one, and what the station view shows of them. */
class MarkRevisionsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('gs_results', function (Blueprint $t) {
            $t->id(); $t->integer('candidate_id'); $t->integer('examiner_id'); $t->integer('station_id'); $t->integer('exam_year'); $t->text('question_mark'); $t->integer('total'); $t->string('remarks')->nullable();
        });
        DB::table('gs_results')->insert(['id' => 5, 'candidate_id' => 1, 'examiner_id' => 2, 'station_id' => 3, 'exam_year' => 7, 'question_mark' => '[4,4]', 'total' => 8, 'remarks' => null]);
    }

    private function logTable(): void
    {
        Schema::create(MarkRevisions::TABLE, function (Blueprint $t) {
            $t->id(); $t->string('result_table'); $t->integer('result_id'); $t->integer('candidate_id')->nullable(); $t->integer('examiner_id')->nullable(); $t->integer('exam_year')->nullable();
            $t->text('mark_before'); $t->text('mark_after'); $t->integer('changed_by')->nullable(); $t->string('source')->nullable(); $t->timestamp('created_at')->nullable();
        });
    }

    private function review(array $marks, int $total): void
    {
        MarkRevisions::keep('gs_results', 5, 9, 'web', fn () => DB::table('gs_results')->where('id', 5)->update(['question_mark' => json_encode($marks), 'total' => $total]));
    }

    public function test_the_first_and_second_mark_are_both_kept(): void
    {
        $this->logTable();
        $this->review(['6', '4'], 10);

        $log = MarkRevisions::of('gs_results', [5])[5];
        $this->assertCount(1, $log);
        $this->assertSame([['4', '4'], '8'], [$log[0]['before']['question_mark'], $log[0]['before']['total']]);
        $this->assertSame([['6', '4'], '10'], [$log[0]['after']['question_mark'], $log[0]['after']['total']]);
        $this->assertTrue($log[0]['changed']);
        $this->assertSame([10, 9], [(int) DB::table('gs_results')->value('total'), (int) DB::table(MarkRevisions::TABLE)->value('changed_by')]);

        $html = view('_mark_log', ['revisions' => $log, 'submitted' => '2026-11-30 09:00:00'])->render();
        $this->assertStringContainsString('First mark', $html);
        $this->assertStringContainsString('Second mark', $html);
        $this->assertStringContainsString('Reviewed once', $html);
    }

    public function test_a_review_without_a_change_is_noted_once_even_if_it_arrives_twice(): void
    {
        $this->logTable();
        $this->review([4, 4], 8);   // the same marks, as numbers
        $this->review([4, 4], 8);

        $log = MarkRevisions::of('gs_results', [5])[5];
        $this->assertCount(1, $log);
        $this->assertFalse($log[0]['changed']);

        $this->travel(5)->minutes();
        $this->review([4, 5], 9);
        $this->assertCount(2, MarkRevisions::of('gs_results', [5])[5]);
    }

    public function test_a_mark_is_still_saved_where_there_is_no_log_and_an_unreviewed_mark_shows_nothing(): void
    {
        $this->review([6, 6], 12);
        $this->assertSame(12, (int) DB::table('gs_results')->value('total'));
        $this->assertSame([], MarkRevisions::of('gs_results', [5]));
        $this->assertSame('', trim(view('_mark_log', ['revisions' => []])->render()));
    }
}
