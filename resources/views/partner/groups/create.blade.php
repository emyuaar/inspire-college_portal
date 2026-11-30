@extends('layouts.partner')

@section('title', 'Enrol a group')
@section('active-page', 'groups')

@section('content')
@php
    $rows = array_values(old('learners', []));
    if (count($rows) < $minSize) {
        $rows = array_merge($rows, array_fill(0, $minSize - count($rows), []));
    }
    $max = \App\Http\Controllers\Partner\GroupEnrolmentController::MAX_GROUP;
@endphp
<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex items-center gap-4">
        <a href="{{ route('partner.groups.index') }}" class="flex items-center justify-center w-10 h-10 rounded-full bg-white border border-slate-200 text-slate-500 hover:text-ds-navy" aria-label="Back to group enrolments">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Enrol a group: {{ $course->title }}</h1>
            <p class="text-sm text-slate-500">Enter every learner now. At least {{ $minSize }} learners are needed for the group price.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs font-semibold text-slate-500 uppercase">Group price per learner</div>
            <div class="text-2xl font-bold text-slate-900">£{{ number_format((float) $quote['final_course_fee'], 2) }}</div>
            @if((float) $quote['partner_discount_amount'] > 0)
                <div class="text-xs text-emerald-700">£{{ number_format((float) $quote['partner_discount_amount'], 2) }} less than the website fee of £{{ number_format((float) $quote['original_course_fee'], 2) }}</div>
            @endif
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs font-semibold text-slate-500 uppercase">Learners</div>
            <div class="text-2xl font-bold text-slate-900" id="groupCount">{{ count($rows) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs font-semibold text-slate-500 uppercase">Group total</div>
            <div class="text-2xl font-bold text-slate-900" id="groupTotal">£{{ number_format((float) $quote['final_course_fee'] * count($rows), 2) }}</div>
            <div class="text-xs text-slate-500">Paid per learner, in full</div>
        </div>
    </div>

    @if($errors->any())
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-sm text-red-800">
            <ul class="list-disc pl-5 space-y-1">
                @foreach(array_unique($errors->all()) as $msg)<li>{{ $msg }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('partner.groups.store') }}" method="POST" id="groupForm" class="space-y-4">
        @csrf
        <input type="hidden" name="course_id" value="{{ $course->id }}">

        <div id="learnerRows" class="space-y-4">
            @foreach($rows as $i => $row)
                <div class="learner-row bg-white rounded-xl border border-slate-200 p-5">
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="text-sm font-bold text-slate-900">Learner <span class="row-no">{{ $i + 1 }}</span></h2>
                        <button type="button" class="remove-row text-xs font-semibold text-red-600 hover:underline">Remove</button>
                    </div>
                    @include('partner.groups.partials.learner-fields', ['prefix' => "learners[$i]", 'values' => $row, 'feeBounds' => $feeBounds ?? null])
                </div>
            @endforeach
        </div>

        <template id="rowTemplate">
            <div class="learner-row bg-white rounded-xl border border-slate-200 p-5">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-sm font-bold text-slate-900">Learner <span class="row-no"></span></h2>
                    <button type="button" class="remove-row text-xs font-semibold text-red-600 hover:underline">Remove</button>
                </div>
                @include('partner.groups.partials.learner-fields', ['prefix' => 'learners[__I__]', 'values' => [], 'feeBounds' => $feeBounds ?? null])
            </div>
        </template>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <button type="button" id="addRow" class="px-5 py-2.5 rounded-full border border-slate-300 bg-white text-sm font-bold text-slate-700 hover:border-ds-navy">+ Add another learner</button>
            <div class="flex items-center gap-4">
                <a href="{{ route('partner.groups.index') }}" class="text-sm font-bold text-slate-500 hover:text-slate-700">Cancel</a>
                <button type="submit" class="px-8 py-2.5 rounded-full bg-ds-navy text-white font-bold text-sm hover:bg-ds-navy/90">Enrol the group</button>
            </div>
        </div>
        <p class="text-xs text-slate-500">Nothing is created unless all {{ $minSize }} or more learners are complete. Each learner gets their own page to pay for them; their account is activated when ICOL approves the payment.</p>
    </form>
</div>

<script>
(() => {
    const rows = document.getElementById('learnerRows');
    const tpl = document.getElementById('rowTemplate');
    const min = {{ $minSize }}, max = {{ $max }}, price = {{ (float) $quote['final_course_fee'] }};
    let next = {{ count($rows) }};
    const gbp = n => '£' + n.toLocaleString('en-GB', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const refresh = () => {
        const all = rows.querySelectorAll('.learner-row');
        all.forEach((r, i) => {
            r.querySelector('.row-no').textContent = i + 1;
            r.querySelector('.remove-row').classList.toggle('invisible', all.length <= min);
        });
        document.getElementById('groupCount').textContent = all.length;
        document.getElementById('groupTotal').textContent = gbp(all.length * price);
        document.getElementById('addRow').disabled = all.length >= max;
    };
    document.getElementById('addRow').addEventListener('click', () => {
        if (rows.querySelectorAll('.learner-row').length >= max) return;
        rows.insertAdjacentHTML('beforeend', tpl.innerHTML.replaceAll('__I__', String(next++)));
        refresh();
    });
    rows.addEventListener('click', e => {
        if (!e.target.classList.contains('remove-row')) return;
        if (rows.querySelectorAll('.learner-row').length <= min) return;
        e.target.closest('.learner-row').remove();
        refresh();
    });
    refresh();
})();
</script>
@endsection
