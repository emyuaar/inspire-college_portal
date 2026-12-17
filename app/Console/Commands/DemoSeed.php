<?php

namespace App\Console\Commands;

use App\Http\Controllers\Partner\CoursePurchaseController;
use App\Http\Controllers\Partner\InstallmentController;
use App\Http\Controllers\Partner\PartnerLearnerController;
use App\Http\Controllers\Partner\SupportTicketController;
use App\Models\Crm\PartnerLearner;
use App\Models\User;
use App\Support\DemoMode;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Demo partner portal (17 Dec 2026): sample learners for the demo partner, made through the partner portal's own
 * actions (add learner, enrol with a plan, upload a payment proof, pay a monthly payment, open a ticket), exactly as a
 * partner clicking through the portal would. Names and emails are made up (example.com).
 *
 *   stage 1: 5 learners, 4 enrolments, 3 payment proofs, 1 support ticket
 *   (CRM: demo:approve-proofs --seed approves 2 of them; the third stays waiting)
 *   stage 2: the monthly payment of the instalment learner, now that their initial payment is approved
 *   (CRM: demo:approve-proofs --seed again, demo:reply-tickets --older=0)
 */
class DemoSeed extends Command
{
    protected $signature = 'demo:seed {--stage=1 : 1 = learners, enrolments and proofs; 2 = the monthly payment}';

    protected $description = 'Demo portal: create the sample learners, payments and ticket for the demo partner';

    public const KEEP_PENDING = '[demo: keep pending]';

    private User $partner;

    private const LEARNERS = [
        // key => [first, last, email, phone, dob, gender, city, country, level wanted, plan]
        'amelia' => ['Amelia', 'Clarke', 'amelia.clarke@example.com', '+44 7700 900101', '1994-03-12', 'Female', 'Manchester', 'United Kingdom', 3, 'full'],
        'daniel' => ['Daniel', 'Okafor', 'daniel.okafor@example.com', '+44 7700 900102', '1989-07-04', 'Male', 'Birmingham', 'United Kingdom', 5, 'installment'],
        'priya' => ['Priya', 'Shah', 'priya.shah@example.com', '+44 7700 900103', '1997-11-23', 'Female', 'Leicester', 'United Kingdom', 4, 'installment'],
        'tom' => ['Tom', 'Reynolds', 'tom.reynolds@example.com', '+44 7700 900104', '1985-01-30', 'Male', 'Leeds', 'United Kingdom', 7, 'full'],
        'sofia' => ['Sofia', 'Marin', 'sofia.marin@example.com', '+44 7700 900105', '2000-05-17', 'Female', 'London', 'United Kingdom', null, null],
    ];

    public function handle(): int
    {
        try {
            DemoMode::assertSafe();
            $this->partner = User::where('email_address', config('demo.partner.email'))->whereColumn('id', 'org_id')->firstOrFail();
            Auth::setUser($this->partner);

            (int) $this->option('stage') === 2 ? $this->stageTwo() : $this->stageOne();
        } catch (ValidationException $e) {
            $this->error('Stopped: ' . collect($e->errors())->flatten()->implode(' '));

            return self::FAILURE;
        } catch (\Throwable $e) {
            $this->error('Stopped: ' . $e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function stageOne(): void
    {
        if (PartnerLearner::where('partner_id', $this->partner->id)->exists()) {
            throw new RuntimeException('The demo partner already has learners. Run demo:build first for a fresh demo.');
        }

        $usedCourses = [];
        foreach (self::LEARNERS as $key => [$first, $last, $email, $phone, $dob, $gender, $city, $country, $level, $plan]) {
            $this->act(PartnerLearnerController::class, 'store', [
                'first_name' => $first, 'sur_name' => $last, 'email_address' => $email, 'contact_number' => $phone,
                'dob' => $dob, 'gender' => $gender, 'address_line_1' => '1 Sample Street', 'city' => $city,
                'country' => $country, 'zip_code' => 'AB1 2CD',
            ]);
            $learner = PartnerLearner::where('partner_id', $this->partner->id)->where('personal_email', $email)->firstOrFail();
            $this->line("Learner: {$first} {$last}");

            if ($level === null) {
                continue;   // Sofia: added, no course yet
            }

            [$courseId, $planKey, $learnerFee] = $this->pickCourse($level, $plan, $usedCourses);
            $usedCourses[] = $courseId;
            $this->act(CoursePurchaseController::class, 'storeEnrolmentWithPlan', ['plan_type' => $planKey, 'learner_fee' => $learnerFee], [$learner->id, $courseId]);
            $enrolmentId = (int) DB::connection('mysql_crm')->table('enrolments')
                ->where('partner_id', $this->partner->id)->where('partner_learner_id', $learner->id)->max('id');
            $this->line("  enrolled on course #{$courseId} ({$planKey}, learner fee £{$learnerFee})");

            if ($key === 'tom') {
                continue;   // enrolled, payment not sent yet
            }

            $this->act(CoursePurchaseController::class, 'submitProof', [
                'payment_reference' => 'ICOL-' . $enrolmentId,
                'payment_notes' => $key === 'priya' ? 'Bank transfer sent. ' . self::KEEP_PENDING : 'Bank transfer sent.',
            ], [$enrolmentId], ['payment_proof' => $this->proofFile("{$first} {$last}", 'ICOL-' . $enrolmentId)]);
            $this->line('  payment proof uploaded');
        }

        $this->act(SupportTicketController::class, 'store', [
            'subject' => 'When will my learner receive their login?',
            'category' => 'Learner Onboarding',
            'message' => "Hello, I've uploaded the payment for Amelia Clarke. When will she get her portal login?\n\nThanks",
        ]);
        $this->line('Support ticket opened');

        $this->info('Stage 1 done. Next: CRM demo:approve-proofs --seed, then demo:seed --stage=2.');
    }

    private function stageTwo(): void
    {
        $learner = PartnerLearner::where('partner_id', $this->partner->id)->where('personal_email', self::LEARNERS['daniel'][2])->firstOrFail();
        $first = DB::connection('mysql_crm')->table('partner_learner_installments')
            ->where('partner_id', $this->partner->id)
            ->whereIn('enrolment_id', DB::connection('mysql_crm')->table('enrolments')->where('partner_learner_id', $learner->id)->pluck('id'))
            ->where('installment_no', 1)->first();
        if (! $first) {
            throw new RuntimeException("Daniel Okafor's first monthly payment wasn't found.");
        }

        $this->act(InstallmentController::class, 'storePayment', [
            'amount' => number_format((float) $first->installment_amount, 2, '.', ''),
            'payment_date' => now()->toDateString(),
            'payment_reference' => 'ICOL-' . $first->enrolment_id . '-1',
            'notes' => 'Monthly payment 1.',
        ], [$first->id], ['receipt' => $this->proofFile('Daniel Okafor', 'ICOL-' . $first->enrolment_id . '-1')]);

        $this->info('Stage 2 done: monthly payment uploaded for Daniel Okafor.');
    }

    /** An assigned course at this level (another one if already used) and the plan key the portal expects. */
    private function pickCourse(int $level, string $plan, array $used): array
    {
        $crm = DB::connection('mysql_crm');
        $assigned = $crm->table('partner_assigned_courses')->where('partner_id', $this->partner->id)->where('status', 'active')->pluck('id', 'course_id');
        $courses = DB::connection('mysql_website')->table('courses')->whereIn('id', $assigned->keys())->where('status', 2)
            ->whereNotIn('id', $used)->orderBy('id')->get(['id', 'level', 'title']);
        $course = $courses->first(fn ($c) => preg_match('/\b' . $level . '\b/', (string) $c->level) && stripos($c->title, 'extended') === false)
            ?? $courses->first();
        if (! $course) {
            throw new RuntimeException('No assigned course left for the demo. Run the CRM demo:assign-courses first.');
        }

        // The fee the partner charges the learner: ICOL's partner price plus about a quarter, within the CRM cap.
        $row = $crm->table('partner_assigned_courses')->where('id', $assigned[$course->id])->first();
        $price = (float) $crm->table('partner_course_payment_plans')->where('pac_id', $row->id)->where('status', 1)->max('amount');
        $fee = ceil($price * 1.25 / 50) * 50;
        if (!empty($row->max_learner_fee) && (float) $row->max_learner_fee > 0) {
            $fee = max($price, min($fee, (float) $row->max_learner_fee));
        }
        $fee = number_format($fee, 2, '.', '');

        if ($plan === 'full') {
            return [$course->id, 'full', $fee];
        }
        $planId = $crm->table('partner_course_payment_plans')->where('pac_id', $assigned[$course->id])
            ->where('plan_type', 'installment')->where('status', 1)->orderByDesc('months')->value('id');
        if (! $planId) {
            throw new RuntimeException("Course #{$course->id} has no monthly plan.");
        }

        return [$course->id, 'installment_' . $planId, $fee];
    }

    /** Runs a partner portal action as the demo partner and stops if it reports an error. */
    private function act(string $controller, string $method, array $input, array $args = [], array $files = []): void
    {
        session()->forget(['error', 'success']);
        $request = Request::create('/partner', 'POST', $input, [], $files);
        $request->setUserResolver(fn () => $this->partner);
        $request->setLaravelSession(session()->driver());
        app()->instance('request', $request);

        app()->call([app($controller), $method], array_merge(['request' => $request], $this->namedArgs($controller, $method, $args)));

        if ($error = session('error')) {
            throw new RuntimeException(strip_tags((string) $error));
        }
    }

    private function namedArgs(string $controller, string $method, array $args): array
    {
        $params = array_values(array_filter(
            (new \ReflectionMethod($controller, $method))->getParameters(),
            fn ($p) => ! $p->getType() || $p->getType()->isBuiltin()
        ));
        $named = [];
        foreach ($args as $i => $value) {
            if (isset($params[$i])) {
                $named[$params[$i]->getName()] = $value;
            }
        }

        return $named;
    }

    /** A one-page PDF "bank transfer receipt" clearly marked as a demo. */
    private function proofFile(string $learner, string $reference): UploadedFile
    {
        $lines = [
            'DEMO - NOT A REAL PAYMENT',
            'Bank transfer confirmation (sample)',
            'Payee: Inspire College of Learning',
            'Learner: ' . $learner,
            'Reference: ' . $reference,
            'Date: ' . now()->format('j M Y'),
        ];
        $text = "BT /F1 16 Tf 60 780 Td 22 TL\n";
        foreach ($lines as $line) {
            $text .= '(' . str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line) . ") Tj T*\n";
        }
        $text .= 'ET';

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            "<< /Length " . strlen($text) . " >>\nstream\n{$text}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1) . " 0 obj\n{$object}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";

        $path = tempnam(sys_get_temp_dir(), 'demo') . '.pdf';
        file_put_contents($path, $pdf);

        return new UploadedFile($path, 'bank-transfer-' . $reference . '.pdf', 'application/pdf', null, true);
    }
}
