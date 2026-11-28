<?php

namespace App\Services;

use App\Models\Crm\EnrolmentPricingSnapshot;
use App\Models\Crm\Order;
use App\Models\Crm\OrderDetail;
use App\Models\Crm\OrderInstallment;
use DomainException;

/**
 * Creates a partner enrolment's order, payment schedule (partner_learner_installments + order_installments) and pricing
 * snapshot from a price quote. Moved unchanged out of CoursePurchaseController (28 Nov 2026) so group enrolments use
 * exactly the same code as single enrolments; the partner id is now passed in instead of read from Auth.
 */
class PartnerOrderScheduler
{
    public function __construct(private PartnerCoursePricingService $partnerPricing)
    {
    }
    public function schedule(int $partnerId, $enrolment, string $planType, $assignment, array $quote): Order
    {
        $customPlan = null;

        if (str_starts_with($planType, 'installment_')) {
            $planId = substr($planType, strlen('installment_'));
            if (! ctype_digit($planId)) {
                throw new DomainException('The selected payment plan is invalid.');
            }

            $customPlan = \App\Models\Crm\PartnerCoursePaymentPlan::where('pac_id', $assignment->id)
                ->where('id', (int) $planId)
                ->where('status', 1)
                ->first();
        }

        $plan = $this->partnerPricing->buildPlan($assignment, $planType, $quote, $customPlan);
        $futureInstallmentAmount = $plan['installments'][1]['amount'] ?? '0.00';

        $order = Order::create([
            'learner_id' => $enrolment->learner_id,
            'partner_learner_id' => $enrolment->partner_learner_id,
            'enrolment_id' => $enrolment->id,
            'amount' => $plan['amount_due_now'],
            'plan_full_amount' => $quote['final_course_fee'],
            'status_id' => 3, // Pending
            'payment_mode' => $plan['payment_mode'],
            'plan_deposit_amount' => $plan['amount_due_now'],
            'plan_months' => $plan['number_of_installments'] - 1,
            'plan_monthly_amount' => $futureInstallmentAmount,
            'plan_title' => $plan['title'],
            'plan_meta' => [
                'source' => 'partner_course_assignment',
                'quote' => $quote,
                'selected_payment_plan' => $plan['type'],
                'number_of_installments' => $plan['number_of_installments'],
                'installment_amounts' => $plan['installment_amounts'],
            ],
            'deposit_grace_until' => now()->addDays(7),
        ]);

        OrderDetail::create(['order_id' => $order->id, 'course_id' => $enrolment->course_id]);

        $startDate = now();
        foreach ($plan['installments'] as $index => $installment) {
            $dueDate = $startDate->copy()->addMonthsNoOverflow($installment['offset_months']);
            $this->createInstallmentRecord(
                $partnerId,
                $enrolment,
                $order,
                $index,
                $installment['amount'],
                $dueDate,
                $quote['final_course_fee'],
                $plan['type'],
                $plan['amount_due_now'],
                $plan['number_of_installments']
            );

            if ($index > 0) {
                OrderInstallment::create([
                    'order_id' => $order->id,
                    'installment_no' => $index,
                    'amount' => $installment['amount'],
                    'due_date' => $dueDate,
                    'payment_status' => 'pending',
                    'amount_paid' => 0,
                ]);
            }
        }

        EnrolmentPricingSnapshot::create([
            'learner_id' => $enrolment->learner_id ?: null,
            'enrolment_id' => $enrolment->id,
            'order_id' => $order->id,
            'course_id' => $enrolment->course_id,
            'regular_fee' => $quote['original_course_fee'],
            'discounted_fee' => $quote['final_course_fee'],
            'discount_amount' => $quote['partner_discount_amount'],
            'discount_percentage' => $quote['partner_discount_type'] === 'percentage' ? $quote['partner_discount_value'] : '0.00',
            'initial_deposit' => $plan['amount_due_now'],
            'installment_months' => $plan['number_of_installments'] - 1,
            'installment_amount' => $futureInstallmentAmount,
            'total_payable' => $quote['final_course_fee'],
            'selected_plan_name' => $plan['title'],
            'selected_plan_type' => $plan['payment_mode'] === 'full' ? 'full_fee' : 'installment',
            'snapshot_json' => [
                'source' => 'partner_dashboard',
                'partner_id' => (int) $partnerId,
                'learner_id' => $enrolment->learner_id ?: null,
                'partner_learner_id' => $enrolment->partner_learner_id ?: null,
                'course_id' => (int) $enrolment->course_id,
                'partner_course_assignment_id' => (int) $assignment->id,
                'original_course_fee' => $quote['original_course_fee'],
                'partner_discount_type' => $quote['partner_discount_type'],
                'partner_discount_value' => $quote['partner_discount_value'],
                'partner_discount_amount' => $quote['partner_discount_amount'],
                'final_course_fee' => $quote['final_course_fee'],
                'selected_payment_plan' => $plan['type'],
                'number_of_installments' => $plan['number_of_installments'],
                'installment_amounts' => $plan['installment_amounts'],
            ],
        ]);

        return $order;
    }

    private function createInstallmentRecord($partnerId, $enrolment, $order, $no, $amount, $date, $total, $planType, $deposit = 0, $count = 1)
    {
        return \App\Models\Partner\PartnerLearnerInstallment::create([
            'partner_id' => $partnerId,
            'learner_id' => $enrolment->learner_id ?: $enrolment->partner_learner_id,
            'enrolment_id' => $enrolment->id,
            'order_id' => $order->id,
            'course_id' => $enrolment->course_id,
            'plan_type' => $planType,
            'total_amount' => $total,
            'deposit_amount' => $deposit,
            'installment_amount' => $amount,
            'installments_count' => $count,
            'installment_no' => $no,
            'due_date' => $date,
            'status' => 'pending',
        ]);
    }

}
