<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * The fee a partner charges their learner (30 Nov 2026). The partner types it for each learner's course when enrolling.
 * It is for ICOL's records only (shown in CRM > Partner Learners and the bell alert): the partner still pays ICOL the
 * price set in the CRM. Lowest = ICOL's price for that learner (partner price, or group price for a group). Highest =
 * the cap admissions set on the course for this partner (CRM: Max learner fee), if any.
 */
class PartnerLearnerFee
{
    /** Highest fee accepted when the CRM set no cap. */
    public const HARD_MAX = 999999.99;

    private static ?bool $ready = null;

    /** False until CRM migration 2026_11_30_000001 has run: then nothing is asked or saved. */
    public static function ready(): bool
    {
        return self::$ready ??= (bool) rescue(fn () => Schema::connection('mysql_crm')->hasColumn('enrolments', 'partner_learner_fee'), false, false);
    }

    /** Forget the cached column check (tests add the column after a first check). */
    public static function flush(): void
    {
        self::$ready = null;
    }

    /** @return array{min: float, max: ?float} */
    public static function bounds($assignment, float $ourPrice): array
    {
        $min = round($ourPrice, 2);
        $cap = $assignment->max_learner_fee ?? null;
        // A cap below ICOL's price (e.g. the partner price went up later) leaves only ICOL's price.
        $max = $cap !== null && (float) $cap > 0 ? max($min, round((float) $cap, 2)) : null;

        return ['min' => $min, 'max' => $max];
    }

    /** The checked fee from the form field, or null when the feature is not ready yet. */
    public static function fromInput($value, $assignment, float $ourPrice, string $field = 'learner_fee', string $who = 'the learner'): ?float
    {
        if (! self::ready()) {
            return null;
        }
        ['min' => $min, 'max' => $max] = self::bounds($assignment, $ourPrice);
        $value = is_string($value) ? trim(str_replace([',', '£'], '', $value)) : $value;

        if ($value === null || $value === '' || ! is_numeric($value)) {
            throw ValidationException::withMessages([$field => "Type the fee you charge {$who} for this course (in £)."]);
        }
        $fee = round((float) $value, 2);
        if ($fee < $min) {
            throw ValidationException::withMessages([$field => 'The fee you charge '.$who.' can\'t be lower than the ICOL price of £'.number_format($min, 2).'.']);
        }
        // Column limit (decimal 10,2); a typo like 4500000 would otherwise end in a database error.
        if ($max === null && $fee > self::HARD_MAX) {
            throw ValidationException::withMessages([$field => 'The fee you charge '.$who.' looks too high. Please check the amount.']);
        }
        if ($max !== null && $fee > $max) {
            throw ValidationException::withMessages([$field => 'The fee you charge '.$who.' can\'t be more than £'.number_format($max, 2).' for this course.']);
        }

        return $fee;
    }
}
