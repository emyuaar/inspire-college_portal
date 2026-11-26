<?php

namespace Tests\Unit;

use App\Support\PaymentLabel;
use PHPUnit\Framework\TestCase;

/** 26 Nov 2026: one set of words for partner payments (no "Installment #0", no "deposit" for a full payment). */
class PaymentLabelTest extends TestCase
{
    public function test_payment_names(): void
    {
        $this->assertSame('Full payment', PaymentLabel::name((object) ['plan_type' => 'full', 'installments_count' => 1, 'installment_no' => 0]));
        $this->assertSame('Initial payment', PaymentLabel::name((object) ['plan_type' => 'installment_7', 'installments_count' => 4, 'installment_no' => 0]));
        $this->assertSame('Monthly payment 2', PaymentLabel::name((object) ['plan_type' => 'installment_7', 'installments_count' => 4, 'installment_no' => 2]));
        $this->assertSame('Payment', PaymentLabel::name(null));
    }

    public function test_status_words(): void
    {
        $this->assertSame('Proof sent, awaiting approval', PaymentLabel::status('awaiting_approval'));
        $this->assertSame('Not paid yet', PaymentLabel::status('pending'));
        $this->assertSame('Paid', PaymentLabel::status('paid'));
        $this->assertSame('Something new', PaymentLabel::status('something_new'));
    }
}
