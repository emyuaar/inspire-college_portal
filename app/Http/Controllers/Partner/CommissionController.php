<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Partner > Commission (26 Nov 2026): what ICOL pays the partner for each learner. Set by ICOL admissions in the CRM
 * (crm partner_commissions): Pending until the learner has paid in full, then Approved, then Paid with date and
 * bank reference.
 */
class CommissionController extends Controller
{
    public function index()
    {
        $partnerId = (int) Auth::id();
        $crm = DB::connection('mysql_crm');

        $rows = collect();
        if (rescue(fn () => Schema::connection('mysql_crm')->hasTable('partner_commissions'), false, false)) {
            $rows = $crm->table('partner_commissions as pc')
                ->leftJoin('partner_learners as pl', 'pl.id', '=', 'pc.partner_learner_id')
                ->leftJoin('enrolments as e', 'e.id', '=', 'pc.enrolment_id')
                ->where('pc.partner_id', $partnerId)
                ->orderByDesc('pc.id')
                ->get(['pc.*', 'pl.first_name', 'pl.last_name', 'e.learner_id']);
        }

        // Learner names for enrolments without a partner learner record (portal users).
        $users = \App\Models\User::whereIn('id', $rows->pluck('learner_id')->filter()->unique())->get()->keyBy('id');
        $courses = \App\Models\Website\Course::whereIn('id', $rows->pluck('course_id')->filter()->unique())->pluck('title', 'id');

        $rows = $rows->map(function ($r) use ($users, $courses) {
            $u = $r->learner_id ? $users->get($r->learner_id) : null;
            $r->learner_name = trim(($r->first_name ?? '') . ' ' . ($r->last_name ?? '')) ?: ($u ? trim($u->first_name . ' ' . $u->sur_name) : 'Learner');
            $r->course_title = $courses[$r->course_id] ?? 'Course';

            return $r;
        });

        $totals = collect(['pending', 'approved', 'paid'])->mapWithKeys(fn ($s) => [
            $s => round((float) $rows->where('status', $s)->sum('amount'), 2),
        ]);

        return view('partner.commission.index', compact('rows', 'totals'));
    }
}
