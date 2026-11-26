<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Every payment received for a partner's learners (26 Nov 2026), for the partner dashboard and Payment History.
 *
 * Both pages used to add up the orders table (which only holds the first payment) plus instalment rows matched on
 * the portal learner id, but instalment rows store the partner learner id, so monthly payments were missed (the
 * dashboard showed £600 received when £683.34 had been paid). The CRM payments table holds every approved
 * payment (bank-transfer proofs and card payments), so it is the single source here.
 */
class PartnerPaymentHistory
{
    /** @return Collection<int, object> newest first */
    public function forPartner(int $partnerId): Collection
    {
        $rows = DB::connection('mysql_crm')->table('payments as p')
            ->join('orders as o', 'o.id', '=', 'p.order_id')
            ->join('enrolments as e', 'e.id', '=', 'o.enrolment_id')
            ->leftJoin('partner_learners as pl', 'pl.id', '=', 'e.partner_learner_id')
            ->where('e.partner_id', $partnerId)
            ->where('p.status', 'paid')
            ->orderBy('p.order_id')->orderBy('p.paid_at')->orderBy('p.id')
            ->get([
                'p.id', 'p.order_id', 'p.amount', 'p.method', 'p.paid_at', 'p.created_at', 'p.reference', 'p.stripe_payment_intent_id',
                'o.payment_mode', 'e.id as enrolment_id', 'e.course_id', 'e.learner_id', 'e.partner_learner_id', 'pl.first_name', 'pl.last_name', 'pl.personal_email', 'pl.email',
            ]);

        $courses = \App\Models\Website\Course::whereIn('id', $rows->pluck('course_id')->filter()->unique())->pluck('title', 'id');
        $users = \App\Models\User::whereIn('id', $rows->pluck('learner_id')->filter()->unique())->get()->keyBy('id');

        $seen = [];

        return $rows->map(function ($r) use ($courses, $users, &$seen) {
            $n = $seen[$r->order_id] = ($seen[$r->order_id] ?? 0) + 1;   // 1st, 2nd... payment for this enrolment
            $user = $r->learner_id ? $users->get($r->learner_id) : null;
            $name = trim(($r->first_name ?? '') . ' ' . ($r->last_name ?? '')) ?: ($user ? trim($user->first_name . ' ' . $user->sur_name) : 'Learner');

            return (object) [
                'id' => $r->id,
                'learner_name' => $name,
                'learner_id' => $r->learner_id ?: $r->partner_learner_id,
                // The pages show $tx->learner->first_name / sur_name / email_address.
                'learner' => (object) ['first_name' => $name, 'sur_name' => '', 'email_address' => $r->personal_email ?: $r->email ?: ($user->email_address ?? null)],
                'learner_email' => $r->personal_email ?: $r->email ?: ($user->email_address ?? null),
                'course_title' => $courses[$r->course_id] ?? 'Course',
                'amount' => (float) $r->amount,
                'date' => \Carbon\Carbon::parse($r->paid_at ?? $r->created_at),
                'type' => $r->payment_mode === 'full' ? 'Full payment' : ($n === 1 ? 'Initial payment' : 'Monthly payment ' . ($n - 1)),
                'kind' => $r->payment_mode === 'full' ? 'full' : ($n === 1 ? 'initial' : 'monthly'),
                'method' => str_contains((string) $r->method, 'stripe') || $r->stripe_payment_intent_id ? 'Card' : 'Bank transfer',
                'reference' => $r->reference ?: ($r->stripe_payment_intent_id ?: 'PAY-' . $r->id),
            ];
        })->sortByDesc('date')->values();
    }
}
