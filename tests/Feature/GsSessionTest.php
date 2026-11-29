<?php

namespace Tests\Feature;

use App\Http\Controllers\CandidatesController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** General Surgery morning / afternoon switch: who a group's marking list shows. */
class GsSessionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('years', fn (Blueprint $t) => [$t->id(), $t->string('year_name')]);
        Schema::create('app_settings', fn (Blueprint $t) => [$t->id(), $t->string('key')->unique(), $t->text('value')->nullable()]);
        DB::table('years')->insert(['id' => 7, 'year_name' => date('Y')]);
    }

    // for group 1: candidate 1 is its morning one, 2 its afternoon one, 3 sits once in it, 4 belongs to other groups
    private function listed(): array
    {
        $candidates = collect([[1, 1, 2], [2, 2, 1], [3, 1, null], [4, 3, 4]])->map(fn ($c) => (object) ['candidates_id' => $c[0], 'group_id' => $c[1], 'afternoon_group_id' => $c[2]]);
        (new \ReflectionMethod(CandidatesController::class, 'markStations'))->invoke(app(CandidatesController::class), $candidates, 1);

        return $candidates->keyBy('candidates_id')->all();
    }

    private function switchTo(string $session): void
    {
        DB::table('app_settings')->updateOrInsert(['key' => 'gs_session.7'], ['value' => $session]);
    }

    private function shown(array $list): array
    {
        return array_values(array_map(fn ($c) => $c->candidates_id, array_filter($list, fn ($c) => empty($c->hidden))));
    }

    public function test_both_sessions_are_listed_until_the_officer_switches(): void
    {
        foreach ([null, 'both'] as $saved) {
            if ($saved) {
                $this->switchTo($saved);
            }
            $list = $this->listed();
            $this->assertSame([1, 2, 3, 4], $this->shown($list));
            $this->assertSame([[1, 2, 3, 4], [5, 6, 7, 8], []], [$list[1]->stations, $list[2]->stations, $list[4]->stations]);
            $this->assertFalse(isset($list[1]->only));
        }
    }

    public function test_morning_lists_the_morning_candidates_and_whoever_sits_once(): void
    {
        $this->switchTo('morning');
        $list = $this->listed();
        $this->assertSame([1, 3], $this->shown($list));
        $this->assertSame('Morning', $list[4]->only);
        $this->assertSame([1, 2, 3, 4], $list[1]->stations);
        $this->assertSame([5, 6, 7, 8], $list[2]->stations, 'kept for a device that is offline');
    }

    public function test_afternoon_lists_the_afternoon_candidates_at_stations_5_to_8(): void
    {
        $this->switchTo('afternoon');
        $list = $this->listed();
        $this->assertSame([2, 3], $this->shown($list));
        $this->assertSame([[5, 6, 7, 8], 'Afternoon'], [$list[2]->stations, $list[2]->session]);
        $this->assertTrue($list[1]->hidden);
    }
}
