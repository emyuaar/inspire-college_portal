@extends('layouts.partner')

@section('title', 'Group Enrolments')
@section('active-page', 'groups')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Group enrolments</h1>
        <p class="mt-1 text-sm text-slate-600 max-w-3xl">
            Enrol several learners on one course together at the group price ICOL has agreed with you.
            Enter all the learners at once; each learner is then paid for separately, in full, from their own page.
        </p>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="text-base font-bold text-slate-900 mb-3">Courses with a group price</h2>
        @if($groupCourses->isEmpty())
            <p class="text-sm text-slate-500">No group prices yet. Email {{ config('partner.support_email') }} if you plan to enrol a group of learners on one course.</p>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($groupCourses as [$course, $assignment])
                    <div class="py-3 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="font-semibold text-slate-800">{{ $course->title }}</div>
                            <div class="text-xs text-slate-500">£{{ number_format((float) $assignment->group_price, 2) }} per learner &middot; at least {{ max(2, (int) $assignment->group_min_size) }} learners</div>
                        </div>
                        <a href="{{ route('partner.groups.create', ['course' => $course->id]) }}" class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-xs font-bold hover:opacity-90">Enrol a group</a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 border-b">
                    <tr class="text-[11px] font-bold text-slate-500 uppercase tracking-wide">
                        <th class="px-5 py-3">Group</th>
                        <th class="px-5 py-3">Course</th>
                        <th class="px-5 py-3 text-right">Learners</th>
                        <th class="px-5 py-3 text-right">Price per learner</th>
                        <th class="px-5 py-3">Submitted</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($groups as $g)
                        <tr>
                            <td class="px-5 py-3 font-semibold"><a href="{{ route('partner.groups.show', $g->id) }}" class="text-ds-navy hover:underline">{{ $g->label() }}</a></td>
                            <td class="px-5 py-3 text-slate-700">{{ $courses[$g->course_id]->title ?? 'Course #' . $g->course_id }}</td>
                            <td class="px-5 py-3 text-right">{{ $g->activeEnrolments()->count() }}</td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">£{{ number_format((float) $g->price_per_learner, 2) }}</td>
                            <td class="px-5 py-3 text-slate-600 whitespace-nowrap">{{ $g->created_at?->format('j M Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">No group enrolments yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
