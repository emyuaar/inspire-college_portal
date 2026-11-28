<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A group enrolment (28 Nov 2026): a partner enrolled min_size or more learners on one course together at the group
 * price (price_per_learner, fixed when submitted). Each learner is paid for separately, in full. extra_slots = learners
 * ICOL admissions have allowed the partner to add to the group later (set in the CRM).
 */
class PartnerEnrolmentGroup extends Model
{
    protected $connection = 'mysql_crm';
    protected $table = 'partner_enrolment_groups';

    protected $fillable = ['partner_id', 'course_id', 'assigned_course_id', 'price_per_learner', 'min_size', 'extra_slots', 'reference', 'notes'];

    public function enrolments(): HasMany
    {
        return $this->hasMany(Enrolment::class, 'partner_enrolment_group_id');
    }

    public function course()
    {
        return $this->belongsTo(\App\Models\Website\Course::class, 'course_id');
    }

    /** Learners still in the group: enrolments not deleted and not denied. */
    public function activeEnrolments()
    {
        $denied = EnrolmentStatus::where('status', 'denied')->value('id');

        return $this->enrolments()->when($denied, fn ($q) => $q->where('status_id', '!=', $denied));
    }

    public function label(): string
    {
        return $this->reference ?: 'Group #' . $this->id;
    }
}
