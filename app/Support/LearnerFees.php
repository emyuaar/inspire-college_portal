<?php

namespace App\Support;

use App\Models\Crm\Enrolment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The learner's own course fees for one enrolment, read from the CRM order (17 Dec 2026, with Switch course):
 * course fee, paid so far, remaining and each instalment with its due date. Partner and LCPS learners: none (their
 * fees are with the partner).
 */
final class LearnerFees
{
    /** @return ?array{total: float, paid: float, remaining: float, refund_due: float, switched_from: ?string, next: ?array, rows: array} */
    public static function forEnrolment(Enrolment $enrolment): ?array
    {
        if ($enrolment->partner_id || $enrolment->partner_learner_id) {
            return null;
        }
        $order = DB::connection('mysql_crm')->table('orders')->where('enrolment_id', $enrolment->id)->whereNull('deleted_at')
            ->orderByDesc('created_at')->orderByDesc('id')->first();
        if (!$order) {
            return null;
        }
        $installments = DB::connection('mysql_crm')->table('order_installments')->where('order_id', $order->id)->whereNull('deleted_at')
            ->orderBy('installment_no')->get();
        $p = fn ($v) => (int) round(((float) $v) * 100);

        $depositPaid = $p($order->deposit_paid_amount ?? 0);
        if ($order->payment_mode !== 'installment' && (int) $order->status_id === 1) {
            $depositPaid = max($depositPaid, $p($order->amount));
        }
        $paid = $depositPaid + $installments->sum(fn ($i) => $p($i->amount_paid));
        $meta = json_decode((string) $order->plan_meta, true) ?: [];
        $switch = collect($meta['course_switches'] ?? [])->last();

        if ($installments->isEmpty() && $order->payment_mode !== 'installment') {
            $total = $switch ? $p($switch['new_price']) : $p($order->amount);
        } else {
            $total = $p($order->plan_deposit_amount ?? 0) + $installments->sum(fn ($i) => $p($i->amount));
        }
        if ($switch) {
            // After a switch the course fee is the new course's price; the plan covers exactly what is left of it.
            $total = $p($switch['new_price']);
        }
        if ($total <= 0) {
            return null;
        }

        $rows = [];
        if ($depositPaid > 0 && $installments->isNotEmpty()) {
            $rows[] = ['label' => $switch ? 'Paid before the course change' : 'Deposit', 'amount' => $depositPaid / 100, 'due' => null, 'status' => 'paid'];
        }
        $today = now()->startOfDay();
        foreach ($installments as $i) {
            $status = $i->payment_status === 'paid' ? 'paid' : ($i->due_date && Carbon::parse($i->due_date)->lt($today) ? 'overdue' : 'due');
            $rows[] = ['label' => 'Payment ' . $i->installment_no, 'amount' => $p($i->amount) / 100, 'due' => $i->due_date, 'status' => $status];
        }
        $next = collect($rows)->first(fn ($r) => $r['status'] !== 'paid');

        return [
            'total' => $total / 100,
            'paid' => min($paid, $total) / 100,
            'remaining' => max(0, $total - $paid) / 100,
            'refund_due' => $switch ? (float) ($switch['refund_due'] ?? 0) : 0.0,
            'switched_from' => $switch['from_course'] ?? null,
            'next' => $next,
            'rows' => $rows,
        ];
    }
}
