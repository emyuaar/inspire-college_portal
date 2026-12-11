<?php

namespace App\Http\Middleware;

use App\Support\LearnerActivity;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records learner portal activity after the page has been served (11 Dec 2026). Only successful requests by a
 * learner (not a partner/organisation account) count; a form that came back with errors is not a submission.
 */
class RecordLearnerActivity
{
    /** Route name => [event, subject type, route parameter]. */
    private const ROUTES = [
        'portal.learner.dashboard' => ['dashboard_view', null, null],
        'portal.learner.course.show' => ['course_view', 'enrolment', 'enrolment'],
        'portal.learner.lessons.show' => ['lesson_view', 'lesson', 'lesson'],
        'portal.learner.secure_doc.view' => ['lesson_view', 'lesson', 'lesson'], // where a document lesson opens
        'portal.learner.lesson.file.download' => ['lesson_file', 'lesson', 'lesson'],
        'portal.learner.lesson.file.inline' => ['lesson_file', 'lesson', 'lesson'],
        'portal.learner.assignment.brief.download' => ['assignment_brief', 'assignment_file', 'brief'],
        'portal.learner.assignment.brief.inline' => ['assignment_brief', 'assignment_file', 'brief'],
        'portal.learner.assignment.brief.local' => ['assignment_brief', 'assignment_file', 'brief'],
        'portal.learner.assignment.submit' => ['assignment_submit', 'assignment', 'assignment'],
        'portal.learner.submission.view' => ['submission_view', 'submission', 'submission'],
        'portal.learner.submission.inline' => ['submission_view', 'submission', 'submission'],
        'portal.learner.assignment.grading.download' => ['grade_file', 'assignment', 'assignment'],
        'portal.profile.personal.update' => ['profile_update', null, null],
        'portal.profile.rpl.update' => ['profile_update', null, null],
        'portal.profile.disability.update' => ['profile_update', null, null],
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            $name = $request->route()?->getName();
            $map = $name ? (self::ROUTES[$name] ?? null) : null;
            $user = $request->user();
            if (!$map || !$user || $response->getStatusCode() >= 400) {
                return $response;
            }
            if (method_exists($user, 'isOrganization') && $user->isOrganization()) {
                return $response;
            }
            // A page view that was sent somewhere else in the portal (blocked course, unpaid instalment, no access) did
            // not show the page. A redirect to another site (a lesson file on SharePoint) did deliver it.
            if ($request->isMethod('get') && $response->isRedirection()) {
                $to = parse_url((string) $response->headers->get('Location'), PHP_URL_HOST);
                if (!$to || $to === $request->getHost()) {
                    return $response;
                }
            }
            // A POST that bounced back with validation errors did not save anything.
            if ($request->isMethod('post') && $request->hasSession() && $request->session()->has('errors')) {
                return $response;
            }

            [$event, $type, $param] = $map;
            $subject = $param ? $request->route($param) : null;
            [$id, $title, $course] = $this->describe($subject);
            if ($event === 'profile_update') {
                $title = str_contains($name, 'rpl') ? 'RPL information' : (str_contains($name, 'disability') ? 'Disability information' : 'Personal information');
            }

            LearnerActivity::record((int) $user->id, $event, $type, $id, $title, $course, $request);
        } catch (\Throwable $e) {
            // Logging must never change what the learner sees.
        }

        return $response;
    }

    /** @return array{0: ?int, 1: ?string, 2: ?string} id, title, course title */
    private function describe(mixed $subject): array
    {
        if (!is_object($subject)) {
            return [is_numeric($subject) ? (int) $subject : null, null, null];
        }

        $id = isset($subject->id) ? (int) $subject->id : null;
        $title = $subject->title ?? $subject->document_title ?? $subject->file_name ?? null;
        $course = null;

        $class = class_basename($subject);
        if ($class === 'Enrolment') {
            $course = rescue(fn () => $subject->course?->title, null, false);
            $title = $course;
        } elseif ($class === 'AssignmentFile') {
            $title = rescue(fn () => \App\Models\Assignment::find($subject->assignment_id)?->title, null, false) ?? $title;
        } elseif ($class === 'AssignmentSubmission') {
            $title = rescue(fn () => \App\Models\Assignment::find($subject->assignment_id)?->title, null, false);
        }

        if ($course === null && isset($subject->course_id)) {
            $course = rescue(fn () => \Illuminate\Support\Facades\DB::connection('mysql_website')->table('courses')
                ->where('id', $subject->course_id)->value('title'), null, false);
        }

        return [$id, $title !== null ? (string) $title : null, $course !== null ? (string) $course : null];
    }
}
