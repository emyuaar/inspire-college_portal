<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Crm\Enrolment;
use App\Models\Crm\EnrolmentStatus;
use App\Models\Crm\PartnerAssignedCourse;
use App\Models\Crm\PartnerEnrolmentGroup;
use App\Models\Crm\PartnerLearner;
use App\Models\Website\Course;
use App\Services\PartnerCoursePricingService;
use App\Services\PartnerOrderScheduler;
use App\Support\PartnerCourseAvailability;
use App\Support\PartnerLearnerFee;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Group enrolments (28 Nov 2026). A partner enrols a group of learners on ONE course at the group price ICOL set for
 * them (CRM: group price + minimum group size, e.g. 5). All learners' details are entered together; nothing is created
 * unless at least the minimum number of complete learners is sent. Each learner is then paid for separately, in full,
 * through the usual learner page (payment proof; card payment removed 30 Nov 2026), exactly like a single enrolment.
 * Learners can be added to a group later only when ICOL admissions allow it (CRM: extra places on the group).
 */
class GroupEnrolmentController extends Controller
{
    public const MAX_GROUP = 50;

    public function __construct(private PartnerCoursePricingService $pricing, private PartnerOrderScheduler $scheduler)
    {
    }

    /** Learner fields: the same rules as adding a single learner (PartnerLearnerController::store). */
    private static function learnerRules(string $prefix): array
    {
        return [
            "{$prefix}first_name" => 'required|string|max:60',
            "{$prefix}middle_name" => 'nullable|string|max:60',
            "{$prefix}sur_name" => 'required|string|max:60',
            "{$prefix}email_address" => 'required|email',
            "{$prefix}contact_number" => 'required|string|max:50',
            "{$prefix}dob" => 'required|date',
            "{$prefix}gender" => 'required|string|max:20',
            "{$prefix}address_line_1" => 'required|string|max:255',
            "{$prefix}address_line_2" => 'nullable|string|max:255',
            "{$prefix}city" => 'required|string|max:100',
            "{$prefix}state" => 'nullable|string|max:100',
            "{$prefix}country" => 'required|string|max:100',
            "{$prefix}zip_code" => 'required|string|max:30',
        ];
    }

    public function index()
    {
        $partner = Auth::user();
        $groups = PartnerEnrolmentGroup::where('partner_id', $partner->id)->latest()->get();
        $courses = Course::whereIn('id', $groups->pluck('course_id'))->get()->keyBy('id');
        $groupCourses = $this->groupCourses((int) $partner->id);

        return view('partner.groups.index', compact('groups', 'courses', 'groupCourses'));
    }

    public function create(Request $request)
    {
        $partner = Auth::user();
        [$course, $assignment] = $this->groupAssignment((int) $partner->id, (int) $request->query('course'));
        $quote = $this->pricing->groupQuote($course, $assignment, (int) $partner->id);

        return view('partner.groups.create', [
            'course' => $course, 'assignment' => $assignment, 'quote' => $quote,
            'minSize' => max(2, (int) $assignment->group_min_size), 'groupCourses' => $this->groupCourses((int) $partner->id),
            'feeBounds' => PartnerLearnerFee::ready() ? PartnerLearnerFee::bounds($assignment, (float) $quote['final_course_fee']) : null,
        ]);
    }

    public function store(Request $request)
    {
        $partner = Auth::user();
        [$course, $assignment] = $this->groupAssignment((int) $partner->id, (int) $request->input('course_id'));
        $min = max(2, (int) $assignment->group_min_size);

        $request->validate(['learners' => "required|array|min:{$min}|max:" . self::MAX_GROUP] + self::learnerRules('learners.*.'), [
            'learners.min' => "A group enrolment needs at least {$min} learners, all entered together.",
            'learners.*.*.required' => 'Fill in every required field for each learner.',
        ]);
        $learners = array_values($request->input('learners'));
        $this->assertDistinctEmails($learners);

        $quote = $this->pricing->groupQuote($course, $assignment, (int) $partner->id);
        if ($blocked = PartnerCourseAvailability::reason($course, (float) $quote['final_course_fee'])) {
            return back()->withInput()->with('error', $blocked);
        }

        // Fee the partner charges each learner (30 Nov 2026): from the group price up to the CRM cap.
        foreach ($learners as $i => $row) {
            $learners[$i]['learner_fee'] = PartnerLearnerFee::fromInput($row['learner_fee'] ?? null, $assignment, (float) $quote['final_course_fee'], "learners.{$i}.learner_fee", 'learner '.($i + 1));
        }

        $group = DB::connection('mysql_crm')->transaction(function () use ($partner, $course, $assignment, $quote, $learners) {
            $group = PartnerEnrolmentGroup::create([
                'partner_id' => $partner->id, 'course_id' => $course->id, 'assigned_course_id' => $assignment->id,
                'price_per_learner' => $quote['final_course_fee'], 'min_size' => max(2, (int) $assignment->group_min_size),
            ]);
            $group->update(['reference' => 'G' . str_pad((string) $group->id, 4, '0', STR_PAD_LEFT)]);
            foreach ($learners as $row) {
                $this->enrolLearner((int) $partner->id, $group, $assignment, $quote, $row);
            }

            return $group;
        });

        return redirect()->route('partner.groups.show', $group->id)
            ->with('success', count($learners) . ' learners enrolled together as ' . $group->label() . ' at £' . $quote['final_course_fee'] . ' each. Pay for each learner from their page.');
    }

    public function show($groupId)
    {
        $partner = Auth::user();
        $group = PartnerEnrolmentGroup::where('partner_id', $partner->id)->findOrFail($groupId);
        $course = Course::find($group->course_id);
        $enrolments = $group->enrolments()->with('partnerLearner')->orderBy('id')->get();
        $orders = \App\Models\Crm\Order::whereIn('enrolment_id', $enrolments->pluck('id'))->get()->keyBy('enrolment_id');
        $deposits = \App\Models\Partner\PartnerLearnerInstallment::whereIn('enrolment_id', $enrolments->pluck('id'))->where('installment_no', 0)->get()->keyBy('enrolment_id');

        $assignment = PartnerAssignedCourse::where('partner_id', $partner->id)->where('course_id', $group->course_id)->where('status', 'active')->first();
        $feeBounds = $assignment && PartnerLearnerFee::ready() ? PartnerLearnerFee::bounds($assignment, (float) $group->price_per_learner) : null;

        return view('partner.groups.show', compact('group', 'course', 'enrolments', 'orders', 'deposits', 'feeBounds'));
    }

    /** One more learner, only while ICOL admissions have allowed extra places on this group (CRM). */
    public function addLearner(Request $request, $groupId)
    {
        $partner = Auth::user();
        $group = PartnerEnrolmentGroup::where('partner_id', $partner->id)->findOrFail($groupId);
        $data = $request->validate(self::learnerRules(''));
        $existing = $group->enrolments()->with('partnerLearner')->get()->map(fn ($e) => mb_strtolower((string) $e->partnerLearner?->personal_email))->filter()->all();
        if (in_array(mb_strtolower($data['email_address']), $existing, true)) {
            throw ValidationException::withMessages(['email_address' => 'A learner with this email is already in the group.']);
        }

        [$course, $assignment] = $this->groupAssignment((int) $partner->id, (int) $group->course_id, false);
        // The price the group was submitted at, not today's group price.
        $quote = $this->pricing->groupQuote($course, $assignment, (int) $partner->id, (string) $group->price_per_learner);
        $data['learner_fee'] = PartnerLearnerFee::fromInput($request->input('learner_fee'), $assignment, (float) $quote['final_course_fee']);

        DB::connection('mysql_crm')->transaction(function () use ($partner, $group, $assignment, $quote, $data) {
            $locked = PartnerEnrolmentGroup::whereKey($group->id)->lockForUpdate()->first();
            if ((int) $locked->extra_slots < 1) {
                throw ValidationException::withMessages(['first_name' => 'No more places on this group. Ask ICOL admissions to allow another learner.']);
            }
            $this->enrolLearner((int) $partner->id, $locked, $assignment, $quote, $data);
            $locked->decrement('extra_slots');
        });

        return redirect()->route('partner.groups.show', $group->id)->with('success', 'Learner added to ' . $group->label() . ' at £' . $quote['final_course_fee'] . '.');
    }

    // ---------------------------------------------------------------------------------------------------------------

    /** Creates the learner, the enrolment (in the group) and its order + payment schedule: the same code as single enrolments. */
    private function enrolLearner(int $partnerId, PartnerEnrolmentGroup $group, PartnerAssignedCourse $assignment, array $quote, array $row): Enrolment
    {
        $learner = PartnerLearner::create([
            'partner_id' => $partnerId,
            'first_name' => $row['first_name'],
            'middle_name' => $row['middle_name'] ?? '',
            'last_name' => $row['sur_name'],
            'personal_email' => $row['email_address'],
            'phone' => $row['contact_number'],
            'dob' => $row['dob'],
            'gender' => $row['gender'],
            'address_line_1' => $row['address_line_1'],
            'address_line_2' => $row['address_line_2'] ?? '',
            'city' => $row['city'],
            'state' => $row['state'] ?? '',
            'country' => $row['country'],
            'zip_code' => $row['zip_code'],
            'payment_status' => 'pending',
            'activation_status' => 'pending',
            'enrolment_status' => 'pending_payment',
            'account_status' => 'pending',
            'created_by_partner_id' => $partnerId,
        ]);

        $status = EnrolmentStatus::firstOrCreate(['status' => 'pending-payment']);
        $enrolment = Enrolment::create([
            'course_id' => $group->course_id,
            'partner_id' => $partnerId,
            'partner_enrolment_group_id' => $group->id,
            'status_id' => $status->id,
            'partner_learner_id' => $learner->id,
            'learner_id' => 0,
        ] + (isset($row['learner_fee']) ? ['partner_learner_fee' => $row['learner_fee']] : []));
        $this->scheduler->schedule($partnerId, $enrolment, 'group_full', $assignment, $quote);

        return $enrolment;
    }

    /** The partner's active assignment for this course, with a group price. @return array{0: Course, 1: PartnerAssignedCourse} */
    private function groupAssignment(int $partnerId, int $courseId, bool $needsGroupPrice = true): array
    {
        $assignment = PartnerAssignedCourse::where('partner_id', $partnerId)->where('course_id', $courseId)->where('status', 'active')->first();
        $course = $courseId ? Course::find($courseId) : null;
        if (!$assignment || !$course) {
            abort(404, 'This course is not offered to you.');
        }
        if ($needsGroupPrice && !((float) $assignment->group_price > 0)) {
            abort(404, 'Group enrolment is not available for this course.');
        }

        return [$course, $assignment];
    }

    /** Courses this partner can enrol a group on: [course, assignment]. */
    private function groupCourses(int $partnerId)
    {
        $assignments = PartnerAssignedCourse::where('partner_id', $partnerId)->where('status', 'active')->where('group_price', '>', 0)->get();
        $courses = Course::whereIn('id', $assignments->pluck('course_id'))->get()->keyBy('id');

        return $assignments->filter(fn ($a) => $courses->has($a->course_id))->map(fn ($a) => [$courses[$a->course_id], $a])->values();
    }

    private function assertDistinctEmails(array $learners): void
    {
        $seen = [];
        foreach ($learners as $i => $row) {
            $email = mb_strtolower(trim((string) ($row['email_address'] ?? '')));
            if ($email !== '' && isset($seen[$email])) {
                throw ValidationException::withMessages(["learners.{$i}.email_address" => 'Learner ' . ($i + 1) . ' has the same email as learner ' . ($seen[$email] + 1) . '. Each learner needs their own email.']);
            }
            $seen[$email] = $i;
        }
    }
}
