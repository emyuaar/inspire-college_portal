<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Crm\Enrolment;
use App\Models\Crm\Order;
use App\Models\Crm\PartnerAssignedCourse;
use App\Models\Partner\PartnerLearnerInstallment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Partner Overview Dashboard
     */
    public function index()
    {
        $partner = Auth::user();
        $partnerId = $partner->id;

        // Ensure only partners can access
        if (!$partner->isOrganization()) {
            abort(403, 'Unauthorized. Partners only.');
        }

        // 1. Learner Metrics
        $totalLearners = User::myLearners($partnerId)->count();
        $activeLearners = User::myLearners($partnerId)->where('status_id', 2)->count();
        $pendingApprovals = User::myLearners($partnerId)->where('crm_approved', false)->count();

        // 2. Financial Metrics (Total Success Orders via Partner)
        $learnerIds = User::myLearners($partnerId)->pluck('id');

        // Every approved payment (initial, monthly, full; bank transfer or card) from the CRM payments table (26 Nov 2026).
        $payments = app(\App\Services\PartnerPaymentHistory::class)->forPartner((int) $partnerId);
        $totalRevenue = $payments->sum('amount');

        // 3. Courses Metric
        $assignedCoursesCount = PartnerAssignedCourse::where('partner_id', $partnerId)->count();

        // 4. Installment Metrics (Shared logic with InstallmentController)
        $overdueInstallmentsCount = PartnerLearnerInstallment::where('partner_id', $partnerId)   // instalment rows hold the partner learner id, not the portal id
            ->where('status', '!=', 'paid')
            ->where('due_date', '<', now()->startOfDay())
            ->count();

        $dueSoonInstallmentsCount = PartnerLearnerInstallment::where('partner_id', $partnerId)   // instalment rows hold the partner learner id, not the portal id
            ->where('status', '!=', 'paid')
            ->whereBetween('due_date', [now()->startOfDay(), now()->addDays(7)->endOfDay()])
            ->count();
        
        // 5. Pending Plan Selection (Only those without any plan yet)
        $pendingPlansCount = Enrolment::whereIn('learner_id', $learnerIds)
            ->whereIn('status_id', [1, 5]) // Standard pending/pending-plan statuses
            ->whereDoesntHave('orders')
            ->whereDoesntHave('partnerInstallments')
            ->count();

        // 5. Recent Learners
        $recentLearners = User::myLearners($partnerId)
            ->with(['enrolments', 'enrolments.course'])
            ->latest()
            ->take(5)
            ->get();

        // 6. Recent payments (same list as Payment History)
        $recentTransactions = $payments->take(5);

        return view('partner.dashboard', compact(
            'partner',
            'totalLearners',
            'activeLearners',
            'pendingApprovals',
            'totalRevenue',
            'assignedCoursesCount',
            'overdueInstallmentsCount',
            'dueSoonInstallmentsCount',
            'pendingPlansCount',
            'recentLearners',
            'recentTransactions'
        ));
    }
}
