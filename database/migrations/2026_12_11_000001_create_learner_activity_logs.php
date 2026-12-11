<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What each learner does in the portal (logins, course and lesson opens, files, assignment submissions), with time,
 * IP address and browser. Evidence for payment disputes (chargebacks) and for admissions; staff read it in the CRM
 * (learner > Portal activity). 11 Dec 2026.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('learner_activity_logs')) {
            return;
        }

        Schema::create('learner_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('event', 40);
            $table->string('subject_type', 40)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('title', 255)->nullable();
            $table->string('course_title', 255)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learner_activity_logs');
    }
};
