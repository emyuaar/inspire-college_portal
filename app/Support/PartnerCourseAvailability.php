<?php

namespace App\Support;

use App\Models\Website\Course;

/**
 * Can a partner enrol a learner on this course right now? (26 Nov 2026 safety fix)
 *
 * A course assigned to a partner in the CRM stays assigned even after it is taken off the website or loses its price.
 * Partners must not be able to enrol learners on those: it let a learner be enrolled at £0 on an unpublished course.
 * Same rule as the website: published = status 2, and the partner price must be above £0.
 */
class PartnerCourseAvailability
{
    /** Why the course can't be sold, in words a partner understands, or null when it can. */
    public static function reason(?Course $course, ?float $finalFee = null): ?string
    {
        if (! $course || $course->deleted_at) {
            return 'This course is no longer offered.';
        }
        if ((int) $course->status !== 2) {
            return 'This course is not currently open for enrolment.';
        }
        if ($finalFee !== null && round($finalFee, 2) <= 0) {
            return 'This course has no price set yet. Please contact ICOL admissions.';
        }

        return null;
    }
}
