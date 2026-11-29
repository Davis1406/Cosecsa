<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * General Surgery is examined twice a day by the same examiners: Stations 1-4 in the morning are Stations 5-8 in the
 * afternoon. A candidate sits eight stations in all, so a mark given in a candidate's afternoon group is filed as 5-8
 * (the examiner never has to work that out), and results and reports keep Stations 1-8. Keep stored() in step with cosecsa-api App\Services\GsStations.
 */
class GsStations
{
    /** The station number to file a mark under, given who is marked and in which group. */
    public static function stored($candidateId, $groupId, $station): int
    {
        $station = (int) $station;
        if ($station < 1 || ! Schema::hasColumn('candidates', 'afternoon_group_id')) {
            return $station;
        }
        $c = DB::table('candidates')->where('id', (int) $candidateId)->first(['group_id', 'afternoon_group_id']);
        if (! $c || ! $c->afternoon_group_id) {
            return $station;
        }
        $morning = (int) $groupId === (int) $c->group_id;
        $afternoon = (int) $groupId === (int) $c->afternoon_group_id;
        if ($afternoon && ! $morning && $station <= 4) {
            return $station + 4;
        }

        return $morning && ! $afternoon && $station > 4 && $station <= 8 ? $station - 4 : $station;
    }

    /** Whether this year's General Surgery candidates sit twice. */
    public static function twice(): bool
    {
        if (! Schema::hasColumn('candidates', 'afternoon_group_id')) {
            return false;
        }
        $year = DB::table('years')->where('id', User::getCurrentYearId())->value('year_name');

        return DB::table('candidates')->where('exam_year', $year)->where('programme_id', 2)->whereNotNull('afternoon_group_id')->exists();
    }

    /**
     * 'Morning' or 'Afternoon' while the exams office has switched the marking list to one session (Exams Settings,
     * app_settings `gs_session.<year id>`); null lists both. Marks are filed by the candidate's group either way.
     */
    public static function session(): ?string
    {
        $saved = Schema::hasTable('app_settings') ? DB::table('app_settings')->where('key', 'gs_session.' . User::getCurrentYearId())->value('value') : null;

        return ['morning' => 'Morning', 'afternoon' => 'Afternoon'][$saved] ?? null;
    }

    /**
     * For the marking form: in a two-session year the form works in pairs (pairStations): a station button stands for 1-4
     * in the morning and 5-8 in the afternoon, the same examiners.
     */
    public static function forForm(Collection $stations): array
    {
        return ['stations' => $stations, 'pairStations' => self::twice()];
    }
}
