<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Examiner sign-in that the exams office has revoked (Examiners > Exam Access, table examiner_access_revocations, written by
 * cosecsa-api). Keep isRevoked() in step with cosecsa-api App\Services\ExaminerAccess.
 */
class ExaminerAccess
{
    public const TABLE = 'examiner_access_revocations';

    public const MESSAGE = 'Your examiner access has been removed. Please contact the examinations office.';

    public static function isRevoked($userId): bool
    {
        return $userId && Schema::hasTable(self::TABLE) && DB::table(self::TABLE)->where('user_id', $userId)->whereNull('restored_at')->exists();
    }
}
