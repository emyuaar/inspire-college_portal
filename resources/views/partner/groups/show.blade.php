@extends('layouts.partner')

@section('title', $group->label())
@section('active-page', 'groups')

@section('content')
@php
    $payLabel = ['pending' => ['Not paid yet', 'bg-amber-50 text-amber-900 border-amber-200'], 'awaiting_approval' => ['Proof sent, ICOL checking', 'bg-sky-50 text-sky-800 border-sky-200'], 'paid' => ['Paid', 'bg-emerald-50 text-emerald-800 border-emerald-200']];
    $input = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:ring-ds-navy';
@endphp
<div class="space-y-6">
    <div class="flex items-center gap-4">
        <a href="{{ route('partner.groups.index') }}" class="flex items-center justify-center w-10 h-10 rounded-full bg-white border border-slate-200 text-slate-500 hover:text-ds-navy" aria-label="Back to group enrolments">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ $group->label() }}: {{ $course->title ?? 'Course #' . $group->course_id }}</h1>
            <p class="text-sm text-slate-500">£{{ number_format((float) $group->price_per_learner, 2) }} per learner (group price) &middot; submitted {{ $group->created_at?->format('j M Y') }}</p>
        </div>
    </div>

    <div class="bg-indigo-50 border border-indigo-100 rounded-xl p-4 text-sm text-indigo-800">
        Pay for each learner from their page (<strong>Open</strong>): pay by bank transfer and upload the payment proof.
        A learner's account is activated when ICOL approves their payment.
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 border-b">
                    <tr class="text-[11px] font-bold text-slate-500 uppercase tracking-wide">
                        <th class="px-5 py-3">#</th>
                        <th class="px-5 py-3">Learner</th>
                        <th class="px-5 py-3">Email</th>
                        <th class="px-5 py-3 text-right">Amount</th>
                        <th class="px-5 py-3">Payment</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($enrolments as $i => $e)
                        @php
                            $pl = $e->partnerLearner;
                            $dep = $deposits[$e->id] ?? null;
                            [$label, $tone] = $payLabel[$dep->status ?? 'pending'] ?? [ucfirst(str_replace('_', ' ', (string) $dep?->status)), 'bg-slate-50 text-slate-700 border-slate-200'];
                            $learnerKey = $e->learner_id ? $e->learner_id : 'pending-' . $e->partner_learner_id;
                        @endphp
                        <tr>
                            <td class="px-5 py-3 text-slate-500">{{ $i + 1 }}</td>
                            <td class="px-5 py-3 font-medium text-slate-800">{{ trim(($pl->first_name ?? '') . ' ' . ($pl->last_name ?? '')) ?: 'Learner' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $pl->personal_email ?? '' }}</td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">£{{ number_format((float) ($orders[$e->id]->amount ?? $group->price_per_learner), 2) }}</td>
                            <td class="px-5 py-3"><span class="inline-block px-2 py-0.5 rounded-md border text-xs font-medium {{ $tone }}">{{ $label }}</span></td>
                            <td class="px-5 py-3 text-right"><a href="{{ route('partner.learners.show', $learnerKey) }}" class="text-xs font-bold text-ds-navy hover:underline">Open</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if((int) $group->extra_slots > 0)
        <form action="{{ route('partner.groups.add_learner', $group->id) }}" method="POST" class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
            @csrf
            <div>
                <h2 class="text-base font-bold text-slate-900">Add a learner to this group</h2>
                <p class="text-sm text-slate-500">ICOL has allowed {{ $group->extra_slots }} more {{ (int) $group->extra_slots === 1 ? 'learner' : 'learners' }} at the group price.</p>
            </div>
            @if($errors->any())
                <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-800">{{ $errors->first() }}</div>
            @endif
            @include('partner.groups.partials.learner-fields', ['prefix' => '', 'values' => old(), 'feeBounds' => $feeBounds ?? null])
            <div class="text-right">
                <button type="submit" class="px-6 py-2.5 rounded-full bg-ds-navy text-white font-bold text-sm hover:bg-[#1E0B37]">Add learner</button>
            </div>
        </form>
    @else
        <p class="text-sm text-slate-500">To add another learner to this group at the group price, email {{ config('partner.support_email') }} to ask for an extra place.</p>
    @endif
</div>
@endsection
