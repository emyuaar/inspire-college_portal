<?php

namespace App\Support;

/**
 * One set of words for partner payments across the portal (26 Nov 2026). Before, the same payment was a "Deposit",
 * "Installment #0" or "Initial Deposit", a full payment was called a deposit, and statuses showed raw values such as
 * "Awaiting_approval".
 */
class PaymentLabel
{
    /** "Full payment", "Initial payment" or "Monthly payment 2" for a partner_learner_installments row. */
    public static function name($installment): string
    {
        if (!$installment) {
            return 'Payment';
        }
        if (($installment->plan_type ?? null) === 'full' || (int) ($installment->installments_count ?? 0) === 1) {
            return 'Full payment';
        }

        return (int) $installment->installment_no === 0 ? 'Initial payment' : 'Monthly payment ' . (int) $installment->installment_no;
    }

    /** Words for an instalment status. */
    public static function status(?string $status): string
    {
        return match ($status) {
            'paid' => 'Paid',
            'awaiting_approval', 'proof_submitted' => 'Proof sent, awaiting approval',
            'rejected' => 'Proof rejected',
            'partial' => 'Part paid',
            'overdue' => 'Overdue',
            'pending', null, '' => 'Not paid yet',
            default => ucfirst(str_replace(['_', '-'], ' ', $status)),
        };
    }
}
