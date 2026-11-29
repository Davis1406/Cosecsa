<?php

namespace Tests\Feature;

use App\Services\ExaminerExams;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Which exam an examiner is offered first on their dashboard. */
class ExaminerExamsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('years', fn (Blueprint $t) => [$t->id(), $t->string('year_name')]);
        Schema::create('app_settings', fn (Blueprint $t) => [$t->id(), $t->string('key')->unique(), $t->text('value')->nullable(), $t->timestamps()]);
        Schema::create('examiners', fn (Blueprint $t) => [$t->id(), $t->integer('user_id'), $t->string('specialty')->nullable()]);
        DB::table('years')->insert(['id' => 7, 'year_name' => date('Y')]);
    }

    private function setting(string $key, string $value): void
    {
        DB::table('app_settings')->updateOrInsert(['key' => $key], ['value' => $value]);
    }

    public function test_a_recorded_specialty_names_its_exam(): void
    {
        $cases = [
            'General Surgery' => 'gs', 'FCS General Surgery' => 'gs', 'Cardiothoracic Surgery' => 'cardiothoracic', 'FCS Neurosurgery' => 'neurosurgery',
            'Orthopaedic Surgery' => 'orthopaedic', 'Paediatric Orthopaedic Surgery' => 'paediatric_orthopaedics', 'Paediatric Surgery' => 'paediatric',
            'Otorhinolaryngology (ENT)' => 'ent', 'ENT' => 'ent', 'Plastic Surgery' => 'plastic_surgery', 'FCS Urologic Surgery' => 'urology', 'Urology' => 'urology',
            'MCS' => 'mcs', 'Anaesthesia' => null, 'Dentistry' => null, '' => null,
        ];
        foreach ($cases as $specialty => $key) {
            $this->assertSame($key, ExaminerExams::keyFor($specialty), $specialty);
        }
    }

    public function test_the_examiners_own_exam_comes_first_while_it_is_current(): void
    {
        $order = ExaminerExams::order('urology', ['mcs', 'gs', 'urology'], ['gs']);

        $this->assertSame(['urology', 'mcs', 'gs'], array_slice($order, 0, 3));
        $this->assertCount(10, $order);
        $this->assertSame($order, array_unique($order));
    }

    public function test_a_started_current_exam_comes_first_when_the_examiners_own_is_not_on(): void
    {
        $this->assertSame(['mcs', 'urology', 'gs'], array_slice(ExaminerExams::order('urology', ['gs', 'mcs'], ['mcs']), 0, 3));
        // nothing is started yet: their own exam stays first
        $this->assertSame('urology', ExaminerExams::order('urology', ['mcs'], [])[0]);
        // their own is started although not ticked as current
        $this->assertSame('urology', ExaminerExams::order('urology', ['mcs'], ['mcs', 'urology'])[0]);
    }

    public function test_without_a_known_specialty_the_started_current_exam_comes_first(): void
    {
        $this->assertSame('gs', ExaminerExams::order(null, ['mcs', 'gs'], ['gs'])[0]);
        $this->assertSame('mcs', ExaminerExams::order(null, ['mcs', 'gs'], [])[0]);
    }

    public function test_the_dropdown_marks_the_examiners_own_exam_and_what_has_started(): void
    {
        DB::table('examiners')->insert(['user_id' => 5, 'specialty' => 'Urology']);
        $this->setting('current_exams', json_encode(['mcs', 'urology']));
        $this->setting('exam_control.mcs.7', json_encode(['open' => true]));
        $this->setting('exam_control.urology.7', json_encode(['open' => false, 'scheduled_for' => '2026-12-01 08:30']));

        [$first, $second] = ExaminerExams::forUser(5);

        $this->assertSame(['urology', true, false, '2026-12-01 08:30'], [$first['key'], $first['mine'], $first['open'], $first['starts']]);
        $this->assertSame(['mcs', false, true], [$second['key'], $second['mine'], $second['open']]);
        $this->assertStringEndsWith('examiner/urology', $first['url']);
    }

    public function test_one_saved_current_exam_still_counts_and_mcs_is_the_default(): void
    {
        $this->assertSame(['mcs'], ExaminerExams::current());
        $this->setting('current_exam', 'gs');
        $this->assertSame(['gs'], ExaminerExams::current());
        $this->setting('current_exams', json_encode(['ent', 'nonsense']));
        $this->assertSame(['ent'], ExaminerExams::current());
    }
}
