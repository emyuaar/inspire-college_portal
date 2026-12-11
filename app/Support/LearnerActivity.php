<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Writes one row to learner_activity_logs (11 Dec 2026): proof of what a learner did in the portal, for chargebacks
 * and admissions. Never breaks the page: any error is only logged. Repeat opens of the same page within a few
 * minutes are written once, so refreshing or streaming a file does not flood the log.
 */
final class LearnerActivity
{
    /** Events kept every time; the rest are de-duplicated for DEDUPE_MINUTES. */
    private const ALWAYS = ['login', 'login_failed', 'logout', 'assignment_submit', 'profile_update', 'password_reset'];
    private const DEDUPE_MINUTES = 10;

    public static function record(
        int $userId,
        string $event,
        ?string $subjectType = null,
        ?int $subjectId = null,
        ?string $title = null,
        ?string $courseTitle = null,
        ?Request $request = null,
    ): void {
        try {
            if (!self::ready()) {
                return;
            }

            if (!in_array($event, self::ALWAYS, true)) {
                $key = "learner-activity:{$userId}:{$event}:{$subjectType}:{$subjectId}";
                if (!Cache::add($key, 1, now()->addMinutes(self::DEDUPE_MINUTES))) {
                    return;
                }
            }

            $request ??= request();
            DB::table('learner_activity_logs')->insert([
                'user_id' => $userId,
                'event' => $event,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'title' => $title !== null ? mb_substr($title, 0, 255) : null,
                'course_title' => $courseTitle !== null ? mb_substr($courseTitle, 0, 255) : null,
                'ip' => $request?->ip(),
                'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 500) : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('LEARNER_ACTIVITY_LOG_FAILED', ['user_id' => $userId, 'event' => $event, 'error' => $e->getMessage()]);
        }
    }

    private static function ready(): bool
    {
        return Cache::remember('learner-activity:table-ready', 300, fn () => Schema::hasTable('learner_activity_logs'));
    }
}
