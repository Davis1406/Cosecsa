<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The log of reviewed marks (exam_mark_revisions): when an examiner changes a saved mark, what it was before and after is
 * kept, so the single station view can show the first mark, the second one and so on. Keep in step with cosecsa-api App\Services\MarkRevisions.
 */
class MarkRevisions
{
    public const TABLE = 'exam_mark_revisions';

    private const FIELDS = ['station_id', 'question_mark', 'total', 'overall', 'grade', 'remarks'];

    /** Runs $update (the change of one saved mark) and writes the review down. A logging fault never stops the change. */
    public static function keep(string $table, $resultId, ?int $userId, string $source, callable $update): void
    {
        $log = Schema::hasTable(self::TABLE);
        $before = $log ? DB::table($table)->where('id', $resultId)->first() : null;
        $update();
        if (! $before) {
            return;
        }
        try {
            $after = DB::table($table)->where('id', $resultId)->first();
            if (! $after) {
                return;
            }
            $was = self::snapshot($before);
            $is = self::snapshot($after);
            $key = ['result_table' => $table, 'result_id' => $before->id];
            // the same save arriving twice (a queued offline edit sent again) is one review
            if ($was === $is && DB::table(self::TABLE)->where($key)->where('created_at', '>=', now()->subMinutes(2))->exists()) {
                return;
            }
            DB::table(self::TABLE)->insert($key + [
                'candidate_id' => $after->candidate_id ?? null, 'examiner_id' => $after->examiner_id ?? null, 'exam_year' => $after->exam_year ?? null,
                'mark_before' => json_encode($was), 'mark_after' => json_encode($is), 'changed_by' => $userId, 'source' => $source, 'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** result id => its reviews, oldest first: [{before, after, changed, reviewed_at}] */
    public static function of(string $table, array $resultIds): array
    {
        if (! $resultIds || ! Schema::hasTable(self::TABLE)) {
            return [];
        }

        return DB::table(self::TABLE)->where('result_table', $table)->whereIn('result_id', $resultIds)->orderBy('id')->get()
            ->groupBy('result_id')->map(fn ($rows) => $rows->map(function ($r) use ($table) {
                $before = json_decode($r->mark_before, true);
                $after = json_decode($r->mark_after, true);
                // only the MCS form asks for the overall grade; the other tables hold a default nobody chose
                if (! str_ends_with($table, 'mcs_results')) {
                    unset($before['overall'], $after['overall']);
                }

                return ['before' => $before, 'after' => $after, 'changed' => $before !== $after, 'reviewed_at' => (string) $r->created_at, 'source' => $r->source ?? null];
            })->values()->all())->all();
    }

    // one comparable shape whatever saved it: the web forms store marks as text, the app as numbers
    private static function snapshot(object $row): array
    {
        $shot = [];
        foreach (self::FIELDS as $field) {
            if (! property_exists($row, $field)) {
                continue;
            }
            $value = $row->$field;
            if ($field === 'question_mark') {
                $marks = json_decode((string) $value, true);
                $shot[$field] = is_array($marks) ? array_map(fn ($m) => self::plain($m), $marks) : [];
            } else {
                $shot[$field] = $field === 'remarks' ? trim((string) $value) : self::plain($value);
            }
        }

        return $shot;
    }

    private static function plain($value): string
    {
        return is_numeric($value) ? (string) (float) $value : trim((string) (is_scalar($value) || $value === null ? $value : json_encode($value)));
    }
}
