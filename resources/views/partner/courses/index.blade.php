@extends('layouts.partner')

@section('title', 'My Assigned Courses')
@section('active-page', 'courses')

@section('content')
    <div class="space-y-8 pb-12">
        {{-- Header Section --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <h1 class="text-3xl font-black text-slate-900 tracking-tight">Course Catalogue</h1>
                <p class="text-slate-500 mt-2 font-medium flex items-center gap-2">
                    <i class="fa-solid fa-graduation-cap text-ds-pink"></i>
                    Your assigned courses and exclusive partner pricing.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                 {{-- Search Header --}}
                 <form action="{{ route('partner.courses.index') }}" method="GET" class="relative group w-full sm:w-auto">
                    <input type="text" name="search" value="{{ $search }}" 
                        placeholder="Search courses..."
                        class="pl-10 pr-4 py-2.5 w-full sm:w-64 bg-white border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-ds-pink/20 focus:border-ds-pink transition-all shadow-sm">
                    <i class="fa-solid fa-search absolute left-4 top-3 text-slate-400 group-focus-within:text-ds-pink transition-colors"></i>
                 </form>

                 <a href="{{ route('partner.learners.create') }}"
                    class="inline-flex items-center gap-2 px-5 py-2.5 bg-ds-navy hover:bg-slate-800 text-white rounded-xl transition-all shadow-md hover:shadow-lg font-bold text-sm">
                    <i class="fa-solid fa-user-plus"></i>
                    Enroll New Learner
                </a>
            </div>
        </div>

        @if($courses->count() > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                @foreach($courses as $course)
                    <div class="group bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col h-full">
                        
                        {{-- Course Image & Badges --}}
                        <div class="relative aspect-[16/10] overflow-hidden bg-slate-100">
                            @if($course->image)
                                @php 
                                    $imgSrc = str_starts_with($course->image, 'http') ? $course->image : rtrim(config('app.website_url'), '/') . '/storage/' . ltrim($course->image, '/');
                                @endphp
                                <img src="{{ $imgSrc }}" 
                                     alt="{{ $course->title }}" 
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            @else
                                <div class="w-full h-full flex items-center justify-center bg-slate-100">
                                    <i class="fa-solid fa-building-columns text-4xl text-slate-200"></i>
                                </div>
                            @endif

                            {{-- Category Overlay --}}
                            @if($course->category)
                            <div class="absolute top-4 left-4">
                                <span class="px-3 py-1 bg-white/90 backdrop-blur text-[10px] font-black text-ds-navy uppercase tracking-widest rounded-full shadow-sm">
                                    {{ $course->category->name }}
                                </span>
                            </div>
                            @endif

                            {{-- Pricing Badges Overlay --}}
                            <div class="absolute bottom-4 left-4 flex gap-2">
                                @if($course->allow_two)
                                    <span class="px-2.5 py-1 bg-cyan-500 text-white text-[9px] font-black uppercase rounded shadow-sm">2 Months</span>
                                @endif
                                @if($course->allow_three)
                                    <span class="px-2.5 py-1 bg-indigo-500 text-white text-[9px] font-black uppercase rounded shadow-sm">3 Months</span>
                                @endif
                                @if($course->installment_plan['available'])
                                    <span class="px-2.5 py-1 bg-emerald-500 text-white text-[9px] font-black uppercase rounded shadow-sm">
                                        Installments Available
                                    </span>
                                @endif
                                @if($course->full_plan['available'])
                                    <span class="px-2.5 py-1 bg-blue-500 text-white text-[9px] font-black uppercase rounded shadow-sm">
                                        Full Pay Ready
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- Card Header --}}
                        <div class="p-6 pb-0">
                            <h3 class="font-black text-lg text-slate-800 leading-tight line-clamp-2 min-h-[3rem] group-hover:text-ds-pink transition-colors">
                                {{ $course->title }}
                            </h3>
                            @if(!empty($course->excerpt))
                                <p class="text-xs text-slate-500 mt-2 line-clamp-2">{{ $course->excerpt }}</p>
                            @endif
                        </div>

                        {{-- Card Body: Pricing --}}
                        <div class="p-6 space-y-5 flex-1">
                            
                            {{-- Pricing Grid --}}
                            <div class="space-y-3">
                                {{-- Full Payment Row --}}
                                <div class="flex justify-between items-center p-3 rounded-2xl bg-slate-50 border border-slate-100 group/row hover:bg-blue-50/50 transition-colors">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-white flex items-center justify-center text-blue-500 shadow-sm">
                                            <i class="fa-solid fa-credit-card text-xs"></i>
                                        </div>
                                        <span class="text-xs font-bold text-slate-600">Full Price</span>
                                    </div>
                                    @if($course->full_plan['available'])
                                        <span class="font-black text-slate-900">£{{ number_format($course->full_plan['amount'], 2) }}</span>
                                    @else
                                        <span class="text-[10px] text-slate-400 font-bold uppercase italic">Restricted</span>
                                    @endif
                                </div>

                                {{-- Installment Row --}}
                                @if($course->installment_plan['available'])
                                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-4 group/inst hover:bg-emerald-50/30 transition-colors">
                                    <div class="flex justify-between items-center">
                                        <div class="flex items-center gap-3">
                                            <div class="w-8 h-8 rounded-full bg-white flex items-center justify-center text-emerald-500 shadow-sm">
                                                <i class="fa-solid fa-calendar-check text-xs"></i>
                                            </div>
                                            <span class="text-xs font-bold text-slate-600">Installments</span>
                                        </div>
                                        <span class="text-[10px] font-black text-emerald-600 uppercase tracking-widest bg-emerald-50 px-2 py-0.5 rounded">Enabled</span>
                                    </div>

                                    <div class="grid grid-cols-2 gap-4 pt-4 border-t border-slate-200/60">
                                        <div>
                                            <span class="block text-[10px] font-bold text-slate-400 uppercase">Initial payment</span>
                                            <span class="text-sm font-black text-slate-800">£{{ number_format($course->installment_plan['deposit'], 2) }}</span>
                                        </div>
                                        <div class="text-right">
                                            <span class="block text-[10px] font-bold text-slate-400 uppercase">Plan</span>
                                            <span class="text-sm font-black text-slate-800">£{{ number_format($course->installment_plan['monthly_amount'], 2) }} <span class="text-[10px] font-bold text-slate-400">/mo</span></span>
                                            {{-- e.g. "then 3 monthly payments" (it said "4 MONTHS" for an initial payment + 3 monthly, 26 Nov 2026) --}}
                                            <span class="block text-[10px] font-bold text-emerald-600 uppercase">then {{ $course->installment_plan['months'] }} monthly {{ $course->installment_plan['months'] == 1 ? 'payment' : 'payments' }}</span>
                                        </div>
                                    </div>
                                </div>
                                @endif
                            </div>

                            {{-- The assignment notes are ICOL's internal notes (labelled so in the CRM): never shown to partners (26 Nov 2026). --}}
                        </div>

                        @if($course->group_price)
                            <div style="margin-left:1.5rem;margin-right:1.5rem" class="mb-4 p-3 rounded-xl bg-indigo-50 border border-indigo-100 flex items-center justify-between gap-3">
                                <div class="text-xs text-indigo-800">
                                    <span class="font-bold">Group price</span> for {{ $course->group_min_size }}+ learners enrolled together
                                    <span class="block text-sm font-black">£{{ number_format((float) $course->group_price, 2) }} per learner</span>
                                </div>
                                <a href="{{ route('partner.groups.create', ['course' => $course->id]) }}" class="shrink-0 px-3 py-2 rounded-lg bg-indigo-600 text-white text-xs font-bold hover:opacity-90">Enrol a group</a>
                            </div>
                        @endif

                        {{-- Footer Actions --}}
                        <div class="p-6 pt-0 mt-auto flex items-center gap-2">
                             <a href="{{ route('partner.learners.create') }}?course_id={{ $course->id }}" 
                                class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-ds-pink text-white rounded-xl text-xs font-black shadow-lg shadow-pink-200 hover:bg-pink-700 hover:shadow-xl transition-all">
                                <i class="fa-solid fa-plus-circle"></i>
                                Enroll Now
                            </a>
                            <a href="{{ rtrim(config('app.website_url'), '/') }}/courses/{{ $course->category->slug ?? 'health-and-social-care-management' }}/{{ $course->slug }}" target="_blank"
                               class="px-4 py-2.5 bg-slate-100 text-slate-600 rounded-xl text-xs font-black hover:bg-slate-200 transition-colors">
                               Details
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-center py-20 bg-white rounded-[2rem] border border-slate-100 shadow-sm flex flex-col items-center">
                <div class="w-24 h-24 rounded-full bg-slate-50 flex items-center justify-center mb-6">
                    <i class="fa-solid fa-swatchbook text-4xl text-slate-300"></i>
                </div>
                <h3 class="text-2xl font-black text-slate-900">Catalogue Empty</h3>
                <p class="text-slate-500 max-w-sm mx-auto mt-3 font-medium">
                    {{ $search ? 'No courses match your search criteria. Try a different term or clear the filter.' : 'You currently have no courses assigned to your account.' }}
                </p>
                @if($search)
                <a href="{{ route('partner.courses.index') }}" class="mt-8 px-6 py-2 bg-slate-900 text-white rounded-xl text-sm font-bold shadow-lg">
                    Clear Search
                </a>
                @endif
            </div>
        @endif
    </div>

    </div>
@endsection
