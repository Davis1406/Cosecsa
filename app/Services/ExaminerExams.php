<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The exams on the examiner dashboard, in the order an examiner is offered them: their own specialty's exam first.
 * The exams officer ticks the current exams under Exams Settings; when an examiner's own exam is not one of them (and
 * not started) while a current one is started, such as MCS which every specialty examines, that one comes first.
 */
class ExaminerExams
{
    // key => [name in the dropdown, page]
    public const EXAMS = [
        'mcs'                     => ['MCS', 'examiner/examiner_form'],
        'gs'                      => ['FCS General Surgery', 'examiner/general_surgery'],
        'cardiothoracic'          => ['FCS Cardiothoracic', 'examiner/cardiothoracic'],
        'urology'                 => ['FCS Urology', 'examiner/urology'],
        'paediatric'              => ['FCS Paediatric', 'examiner/paediatric'],
        'orthopaedic'             => ['FCS Orthopaedic', 'examiner/orthopaedic'],
        'ent'                     => ['FCS ENT', 'examiner/ent'],
        'plastic_surgery'         => ['FCS Plastic Surgery', 'examiner/plastic_surgery'],
        'neurosurgery'            => ['FCS Neurosurgery', 'examiner/neurosurgery'],
        'paediatric_orthopaedics' => ['FCS Paediatric Orthopaedics', 'examiner/paediatric_orthopaedics'],
    ];

    /** The exam of an examiner's recorded specialty ("FCS Urologic Surgery", "General Surgery", "MCS"...). */
    public static function keyFor(?string $specialty): ?string
    {
        $s = mb_strtolower(trim((string) $specialty));
        // the first that matches: Paediatric Orthopaedics before Orthopaedic and Paediatric
        $words = [
            'paediatric_orthopaedics' => ['paediatric orthop', 'paed ortho', 'paed-ortho'],
            'cardiothoracic' => ['cardio'], 'gs' => ['general surg'], 'neurosurgery' => ['neurosurg'], 'orthopaedic' => ['orthop'],
            'ent' => ['otorhino', '(ent)'], 'paediatric' => ['paediatric'], 'plastic_surgery' => ['plastic'], 'urology' => ['urolog'], 'mcs' => ['mcs'],
        ];
        foreach ($words as $key => $any) {
            foreach ($any as $word) {
                if (str_contains($s, $word)) {
                    return $key;
                }
            }
        }

        return $s === 'ent' ? 'ent' : null;
    }

    /** The exams ticked as current (Exams Settings); MCS until one is saved. */
    public static function current(): array
    {
        $saved = Schema::hasTable('app_settings') ? DB::table('app_settings')->whereIn('key', ['current_exams', 'current_exam'])->pluck('value', 'key') : collect();
        $keys = json_decode((string) ($saved['current_exams'] ?? ''), true) ?: [$saved['current_exam'] ?? null];
        $keys = array_values(array_filter((array) $keys, fn ($k) => is_string($k) && isset(self::EXAMS[$k])));

        return $keys ?: ['mcs'];
    }

    /** Every exam key, the one to select first: then the examiner's own, the current ones and the rest. */
    public static function order(?string $own, array $current, array $started): array
    {
        $running = array_values(array_intersect($current, $started));
        if ($own === null) {
            $first = $running[0] ?? $current[0] ?? 'mcs';
        } else {
            $ownIsOn = in_array($own, $current, true) || in_array($own, $started, true);
            $first = ! $ownIsOn && $running ? $running[0] : $own;
        }

        return array_values(array_unique(array_merge([$first], $own ? [$own] : [], $current, array_keys(self::EXAMS))));
    }

    /** The dropdown for a signed-in examiner: each exam with its page, whether it is theirs, and whether it has started. */
    public static function forUser(int $userId): array
    {
        $specialty = Schema::hasColumn('examiners', 'specialty') ? DB::table('examiners')->where('user_id', $userId)->value('specialty') : null;
        $own = self::keyFor($specialty);
        $states = collect(self::EXAMS)->map(fn ($e, $key) => ExamControl::state($key));
        $started = $states->filter(fn ($s) => $s['open'])->keys()->all();

        return array_map(fn ($key) => [
            'key' => $key, 'label' => self::EXAMS[$key][0], 'url' => url(self::EXAMS[$key][1]), 'mine' => $key === $own,
            'open' => $states[$key]['open'], 'starts' => $states[$key]['scheduled_for'],
        ], self::order($own, self::current(), $started));
    }
}
