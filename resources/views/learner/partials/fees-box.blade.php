{{-- Learner's course fees for one enrolment (App\Support\LearnerFees). $fees, optional $compact. --}}
@php($money = fn ($v) => '£' . number_format((float) $v, 2))
@if ($fees)
    <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 text-xs text-slate-600">
        <div class="flex flex-wrap items-center gap-3">
            <span>Course fee <strong class="text-slate-800">{{ $money($fees['total']) }}</strong></span>
            <span>Paid <strong class="text-emerald-700">{{ $money($fees['paid']) }}</strong></span>
            @if ($fees['remaining'] > 0)
                <span>Remaining <strong class="text-amber-700">{{ $money($fees['remaining']) }}</strong></span>
            @else
                <span class="font-semibold text-emerald-700">Fully paid</span>
            @endif
        </div>
        @if ($fees['next'])
            <p class="mt-1">
                Next payment: <strong class="text-slate-800">{{ $money($fees['next']['amount']) }}</strong>
                @if ($fees['next']['due'])
                    due {{ \Carbon\Carbon::parse($fees['next']['due'])->format('j M Y') }}
                @endif
                @if ($fees['next']['status'] === 'overdue')
                    <span class="ml-1 rounded bg-red-100 px-2 py-1 font-semibold text-red-700">Overdue</span>
                @endif
            </p>
        @endif
        @if ($fees['switched_from'])
            <p class="mt-1 text-slate-500">Your course was changed from {{ $fees['switched_from'] }}. What you had paid has been carried over.</p>
        @endif
        @if (empty($compact) && count($fees['rows']) > 0)
            <details class="mt-2">
                <summary class="cursor-pointer font-semibold text-ds-navy">Payment schedule</summary>
                <table class="mt-2 w-full">
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($fees['rows'] as $row)
                            <tr>
                                <td class="py-1 pr-3">{{ $row['label'] }}</td>
                                <td class="py-1 pr-3 font-semibold text-slate-800">{{ $money($row['amount']) }}</td>
                                <td class="py-1 pr-3">{{ $row['due'] ? \Carbon\Carbon::parse($row['due'])->format('j M Y') : '' }}</td>
                                <td class="py-1 text-right whitespace-nowrap">
                                    @if ($row['status'] === 'paid')
                                        <span class="font-semibold text-emerald-700">Paid</span>
                                    @elseif ($row['status'] === 'overdue')
                                        <span class="font-semibold text-red-700">Overdue</span>
                                    @else
                                        <span class="text-slate-500">Due</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="mt-2 text-slate-500">{{ $fees['switched_from'] ? 'We email you a secure payment link for each payment. ' : '' }}Questions about your fees? Contact admissions.</p>
            </details>
        @endif
    </div>
@endif
