<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Whether an FCS specialty has a Viva form. The exams officer switches it under Exams Settings (app_settings
 * `exam_viva_off.<exam>` = 1). Switched off, examiners are not offered the form; marks already given are kept.
 */
class ExamViva
{
    public static function enabled(string $exam): bool
    {
        return ! (Schema::hasTable('app_settings') && DB::table('app_settings')->where('key', "exam_viva_off.$exam")->value('value') === '1');
    }
}
