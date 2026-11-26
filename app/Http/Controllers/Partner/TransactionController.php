<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Services\PartnerPaymentHistory;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

class TransactionController extends Controller
{
    /**
     * Payment history: every approved payment for the partner's learners (CRM payments table), 26 Nov 2026.
     * Filters: all / initial payments (first payment of a monthly plan) / monthly payments / full payments.
     */
    public function index(Request $request, PartnerPaymentHistory $history)
    {
        $type = in_array($request->get('type'), ['all', 'deposits', 'installments', 'full'], true) ? $request->get('type') : 'all';
        $search = trim((string) $request->get('search'));

        $all = $history->forPartner((int) Auth::id())
            ->when($type !== 'all', fn ($rows) => $rows->where('kind', ['deposits' => 'initial', 'installments' => 'monthly', 'full' => 'full'][$type]))
            ->when($search !== '', fn ($rows) => $rows->filter(fn ($t) => str_contains(mb_strtolower($t->learner_name . ' ' . $t->learner_email . ' ' . $t->course_title), mb_strtolower($search))))
            ->values();

        $perPage = 15;
        $page = max(1, (int) $request->get('page', 1));
        $transactions = new LengthAwarePaginator(
            $all->slice(($page - 1) * $perPage, $perPage)->values(), $all->count(), $perPage, $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );
        $total = $all->sum('amount');

        return view('partner.transactions.index', compact('transactions', 'type', 'search', 'total'));
    }
}
