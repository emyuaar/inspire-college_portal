@extends('layouts.partner')

@section('title', 'Commission')
@section('active-page', 'commission')

@section('content')
@php
    $labels = ['pending' => 'Pending', 'approved' => 'Approved, to be paid', 'paid' => 'Paid'];
    $tone = ['pending' => 'bg-amber-50 text-amber-900 border-amber-200', 'approved' => 'bg-sky-50 text-sky-800 border-sky-200', 'paid' => 'bg-emerald-50 text-emerald-800 border-emerald-200'];
@endphp
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Commission</h1>
        <p class="mt-1 text-sm text-slate-600 max-w-3xl">
            The commission ICOL pays you for each learner. It is <strong>Pending</strong> while the learner is still paying,
            becomes <strong>Approved</strong> once they have paid in full, and shows the date and bank reference when ICOL has paid you.
        </p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        @foreach($labels as $key => $label)
            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <div class="text-xs font-semibold text-slate-500 uppercase tracking-wide">{{ $label }}</div>
                <div class="text-2xl font-bold text-slate-900 mt-1">£{{ number_format($totals[$key], 2) }}</div>
            </div>
        @endforeach
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 border-b">
                    <tr class="text-[11px] font-bold text-slate-500 uppercase tracking-wide">
                        <th class="px-5 py-3">Learner</th>
                        <th class="px-5 py-3">Course</th>
                        <th class="px-5 py-3 text-right">Course amount</th>
                        <th class="px-5 py-3 text-right">Commission</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($rows as $r)
                        <tr>
                            <td class="px-5 py-3 font-medium text-slate-800">{{ $r->learner_name }}</td>
                            <td class="px-5 py-3 text-slate-700">{{ $r->course_title }}</td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">{{ $r->course_amount !== null ? '£' . number_format((float) $r->course_amount, 2) : '–' }}</td>
                            <td class="px-5 py-3 text-right whitespace-nowrap font-semibold">£{{ number_format((float) $r->amount, 2) }}</td>
                            <td class="px-5 py-3">
                                <span class="inline-block px-2 py-0.5 rounded-md border text-xs font-medium {{ $tone[$r->status] ?? '' }}">{{ $labels[$r->status] ?? ucfirst($r->status) }}</span>
                                @if($r->status === 'paid')
                                    <div class="text-xs text-slate-500 mt-1">Paid {{ \Carbon\Carbon::parse($r->paid_on)->format('j M Y') }} &middot; Ref {{ $r->payment_reference }}</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">No commission yet. It appears here when ICOL approves your learner's first payment.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
