{{-- One learner's fields (group enrolments, 28 Nov 2026). $prefix '' = plain names; 'learners[3]' = learners[3][first_name]. --}}
@php
    $n = fn ($f) => $prefix === '' ? $f : $prefix . '[' . $f . ']';
    $v = fn ($f) => $values[$f] ?? '';
    $in = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:ring-ds-navy';
    $lb = 'block text-xs font-semibold text-slate-700 mb-1';
@endphp
<div class="grid grid-cols-1 md:grid-cols-3 gap-3">
    <div><label class="{{ $lb }}">First name <span class="text-red-500">*</span></label><input type="text" name="{{ $n('first_name') }}" value="{{ $v('first_name') }}" required maxlength="60" class="{{ $in }}"></div>
    <div><label class="{{ $lb }}">Middle name</label><input type="text" name="{{ $n('middle_name') }}" value="{{ $v('middle_name') }}" maxlength="60" class="{{ $in }}"></div>
    <div><label class="{{ $lb }}">Last name <span class="text-red-500">*</span></label><input type="text" name="{{ $n('sur_name') }}" value="{{ $v('sur_name') }}" required maxlength="60" class="{{ $in }}"></div>
    <div><label class="{{ $lb }}">Personal email <span class="text-red-500">*</span></label><input type="email" name="{{ $n('email_address') }}" value="{{ $v('email_address') }}" required class="{{ $in }}"></div>
    <div><label class="{{ $lb }}">Contact number <span class="text-red-500">*</span></label><input type="text" name="{{ $n('contact_number') }}" value="{{ $v('contact_number') }}" required maxlength="50" class="{{ $in }}"></div>
    <div class="grid grid-cols-2 gap-3">
        <div><label class="{{ $lb }}">Date of birth <span class="text-red-500">*</span></label><input type="date" name="{{ $n('dob') }}" value="{{ $v('dob') }}" required class="{{ $in }}"></div>
        <div><label class="{{ $lb }}">Gender <span class="text-red-500">*</span></label>
            <select name="{{ $n('gender') }}" required class="{{ $in }}">
                <option value="">Select</option>
                @foreach(['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $k => $l)
                    <option value="{{ $k }}" @selected($v('gender') === $k)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="md:col-span-2"><label class="{{ $lb }}">Address line 1 <span class="text-red-500">*</span></label><input type="text" name="{{ $n('address_line_1') }}" value="{{ $v('address_line_1') }}" required maxlength="255" class="{{ $in }}"></div>
    <div><label class="{{ $lb }}">Address line 2</label><input type="text" name="{{ $n('address_line_2') }}" value="{{ $v('address_line_2') }}" maxlength="255" class="{{ $in }}"></div>
    <div><label class="{{ $lb }}">City <span class="text-red-500">*</span></label><input type="text" name="{{ $n('city') }}" value="{{ $v('city') }}" required maxlength="100" class="{{ $in }}"></div>
    <div><label class="{{ $lb }}">State / county</label><input type="text" name="{{ $n('state') }}" value="{{ $v('state') }}" maxlength="100" class="{{ $in }}"></div>
    <div class="grid grid-cols-2 gap-3">
        <div><label class="{{ $lb }}">Country <span class="text-red-500">*</span></label><input type="text" name="{{ $n('country') }}" value="{{ $v('country') }}" required maxlength="100" class="{{ $in }}"></div>
        <div><label class="{{ $lb }}">Postcode <span class="text-red-500">*</span></label><input type="text" name="{{ $n('zip_code') }}" value="{{ $v('zip_code') }}" required maxlength="30" class="{{ $in }}"></div>
    </div>
    {{-- Fee the partner charges this learner (30 Nov 2026): from the group price up to the CRM cap. --}}
    @if(!empty($feeBounds))
        <div>
            <label class="{{ $lb }}">Fee you charge this learner (£) <span class="text-red-500">*</span></label>
            <input type="number" name="{{ $n('learner_fee') }}" value="{{ $v('learner_fee') }}" required step="0.01"
                min="{{ number_format($feeBounds['min'], 2, '.', '') }}" @if($feeBounds['max'] !== null) max="{{ number_format($feeBounds['max'], 2, '.', '') }}" @endif
                placeholder="e.g. {{ number_format($feeBounds['min'], 2, '.', '') }}" class="{{ $in }}">
            <p class="mt-1 text-[11px] text-slate-500">At least £{{ number_format($feeBounds['min'], 2) }}@if($feeBounds['max'] !== null), at most £{{ number_format($feeBounds['max'], 2) }}@endif</p>
        </div>
    @endif
</div>
