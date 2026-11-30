<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Crm\Order;
use App\Models\Partner\PartnerLearnerInstallment;
use App\Services\PartnerCoursePricingService;
use App\Services\PaymentProcessingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Checkout\Session;
use Stripe\Stripe;

class InstallmentController extends Controller
{
    /**
     * List and Filter Installments
     */
    public function index(Request $request)
    {
        $partner = Auth::user();
        $status = $request->get('status', 'all');
        $search = $request->get('search');

        $query = \App\Models\Crm\Enrolment::where('partner_id', $partner->id)
            ->whereHas('partnerInstallments')
            ->with(['learner', 'course', 'partnerInstallments' => function ($q) {
                $q->orderBy('due_date', 'asc');
            }]);

        // Apply Status Filters based on Enrolment installment access status
        if ($status === 'overdue') {
            $query->whereHas('partnerInstallments', function ($q) {
                $q->where('status', '!=', 'paid')->where('due_date', '<', now()->startOfDay());
            });
        } elseif ($status === 'due_soon') {
            $query->whereHas('partnerInstallments', function ($q) {
                $q->where('status', '!=', 'paid')->whereBetween('due_date', [now()->startOfDay(), now()->addDays(7)->endOfDay()]);
            });
        } elseif ($status === 'pending') {
            $query->whereHas('partnerInstallments', function ($q) {
                $q->where('status', '!=', 'paid');
            });
        } elseif ($status === 'paid') {
            $query->whereDoesntHave('partnerInstallments', function ($q) {
                $q->where('status', '!=', 'paid');
            });
        }

        // Apply Search (Learner name or email)
        if ($search) {
            $query->whereHas('learner', function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('sur_name', 'like', "%{$search}%")
                    ->orWhere('email_address', 'like', "%{$search}%");
            });
        }

        $enrolments = $query->paginate(15)->withQueryString();

        // Counts for tabs
        $counts = [
            'all' => \App\Models\Crm\Enrolment::where('partner_id', $partner->id)->whereHas('partnerInstallments')->count(),
            'overdue' => \App\Models\Crm\Enrolment::where('partner_id', $partner->id)->whereHas('partnerInstallments', function ($q) {
                $q->where('status', '!=', 'paid')->where('due_date', '<', now()->startOfDay());
            })->count(),
            'due_soon' => \App\Models\Crm\Enrolment::where('partner_id', $partner->id)->whereHas('partnerInstallments', function ($q) {
                $q->where('status', '!=', 'paid')->whereBetween('due_date', [now()->startOfDay(), now()->addDays(7)->endOfDay()]);
            })->count(),
            'pending' => \App\Models\Crm\Enrolment::where('partner_id', $partner->id)->whereHas('partnerInstallments', function ($q) {
                $q->where('status', '!=', 'paid');
            })->count(),
        ];

        return view('partner.installments.index', compact('enrolments', 'counts', 'status', 'search'));
    }

    /**
     * Show details for a single enrolment's installments
     */
    public function show($enrolmentId)
    {
        $partner = Auth::user();
        $enrolment = \App\Models\Crm\Enrolment::where('id', $enrolmentId)
            ->where('partner_id', $partner->id)
            ->with(['learner', 'course', 'partnerInstallments' => function ($q) {
                $q->orderBy('installment_no', 'asc');
            }])
            ->firstOrFail();

        return view('partner.installments.show', compact('enrolment'));
    }

    /**
     * Record a manual payment for an installment.
     */
    /** A payment proof the partner uploaded, for that partner only. New proofs are on the private disk, older ones on public. */
    public function receipt($id)
    {
        $installment = PartnerLearnerInstallment::findOrFail($id);
        abort_unless((int) $installment->partner_id === (int) Auth::id(), 403);
        $path = ltrim(str_replace(['\\', '..'], ['/', ''], (string) $installment->receipt_path), '/');
        abort_if($path === '', 404);

        foreach (['local', 'public'] as $disk) {
            if (\Illuminate\Support\Facades\Storage::disk($disk)->exists($path)) {
                $response = response()->file(\Illuminate\Support\Facades\Storage::disk($disk)->path($path), [
                    'Content-Disposition' => 'inline; filename="payment-proof-' . $installment->id . '.' . pathinfo($path, PATHINFO_EXTENSION) . '"',
                    'X-Content-Type-Options' => 'nosniff',
                ]);
                $response->setPrivate();
                $response->headers->addCacheControlDirective('no-store');

                return $response;
            }
        }

        abort(404, 'This payment proof file was not found. Please upload it again or contact admissions.');
    }

    public function storePayment(Request $request, $id, PaymentProcessingService $paymentService)
    {
        $partner = Auth::user();
        $installment = PartnerLearnerInstallment::findOrFail($id);

        // Authorization: Ensure Partner owns the installment
        if ($installment->partner_id !== $partner->id) {
            abort(403, 'Unauthorized.');
        }

        if (in_array($installment->status, ['awaiting_approval', 'proof_submitted'])) {
            return back()->with('error', 'A payment proof is already awaiting approval for this installment.');
        }

        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'payment_reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'receipt' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120', // 5MB
        ]);

        DB::connection('mysql_crm')->beginTransaction();

        try {
            // Handle Receipt Upload
            $receiptPath = $installment->receipt_path; // Keep existing if not updated? Or append? Assuming replace.
            if ($request->hasFile('receipt')) {
                // Private disk: opened through partner.installments.receipt (portal) or the CRM, never a public URL.
                $path = $request->file('receipt')->store('partner_receipts', 'local');
                $receiptPath = $path;
            }

            // Requirement: Partner proof upload should NOT mark as paid.
            // It should be 'awaiting_approval' and amount stored in 'submitted_amount'.
            $installment->update([
                'submitted_amount' => $request->amount,
                'status' => 'awaiting_approval',
                'payment_reference' => $request->payment_reference,
                'receipt_path' => $receiptPath,
                'notes' => $request->notes,
            ]);

            $proof = \App\Models\Partner\PartnerPaymentProof::create([
                'partner_learner_installment_id' => $installment->id,
                'partner_id' => $installment->partner_id,
                'learner_id' => $installment->learner_id,
                'enrolment_id' => $installment->enrolment_id,
                'order_id' => $installment->order_id,
                'course_id' => $installment->course_id,
                'submitted_amount' => $request->amount,
                'payment_date' => $request->payment_date,
                'payment_reference' => $request->payment_reference,
                'proof_path' => $receiptPath,
                'notes' => $request->notes,
                'status' => 'awaiting_approval',
            ]);

            // Trigger CRM Notification
            try {
                app(\App\Services\CrmNotificationService::class)->notifyAdminsForProofSubmission($proof);
            } catch (\Exception $e) {
                Log::error('CRM_NOTIFICATION_FAILED: '.$e->getMessage());
                // Don't fail the whole request if only notification fails
            }

            // We do NOT update paid_amount or sync order/enrolment status here.
            // That must be done by the CRM Admin upon approval.

            Log::info('PARTNER_PROOF_SUBMITTED', [
                'installment_id' => $installment->id,
                'enrolment_id' => $installment->enrolment_id,
                'submitted_amount' => $request->amount,
            ]);

            DB::connection('mysql_crm')->commit();

            return back()->with('success', 'Payment recorded successfully.');

        } catch (\Exception $e) {
            DB::connection('mysql_crm')->rollBack();

            return back()->with('error', 'Failed to record payment: '.$e->getMessage());
        }
    }
}
