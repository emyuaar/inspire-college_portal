<?php

namespace App\Console\Commands;

use App\Support\DemoMode;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Demo partner portal (17 Dec 2026): (re)builds the three demo databases.
 *  1. empties them;
 *  2. copies every table's structure from the live databases (config demo.source);
 *  3. copies the data of reference tables only (courses, prices, lessons, statuses). Learners, partners, staff,
 *     orders, emails and enquiries are never copied;
 *  4. creates the demo partner login and a "Demo Admissions" CRM user that the demo approvals are made by.
 * Then (scripts/demo/reset.sh): CRM demo:assign-courses, portal demo:seed, CRM demo:approve-proofs --seed.
 *
 * Refuses unless DEMO_MODE is on and every database it writes to has "demo" in its name.
 */
class DemoBuild extends Command
{
    protected $signature = 'demo:build {--force : Do not ask for confirmation}';

    protected $description = 'Demo portal: rebuild the demo databases from the live structure and reference data';

    /** Tables whose rows are copied. Everything else gets its structure only. */
    private const COPY = [
        'mysql_crm' => [
            'accreditations', 'assessment_statuses', 'categories', 'course_pricing_groups', 'course_pricing_plans',
            'course_units', 'courses', 'crm_error_codes', 'crm_lms_assignment_maps', 'departments', 'durations',
            'enrolment_progress_status', 'enrolment_status', 'grade_statuses', 'grading_scale_items', 'grading_scales',
            'instalment_plan_configs', 'iqa_sampling_statuses', 'learner_onboarding_statuses', 'migrations',
            'order_status', 'partner_fee_structure', 'partner_level_prices', 'payment_plans', 'permissions',
            'role_permissions', 'roles', 'timezone_conversions', 'website_installment_settings',
        ],
        'mysql_portal' => [
            'assignment_files', 'assignment_submission_statuses', 'course_optional_groups', 'lms_assignments',
            'lms_course_modules', 'lms_lessons', 'migrations', 'roles', 'user_status',
        ],
        'mysql_website' => [
            'accreditations', 'campaign_category', 'campaigns', 'category_discounts', 'course_categories',
            'course_content', 'course_faqs', 'course_price_tables', 'course_promotions', 'course_statuses', 'courses',
            'cpd_course_contents', 'cpd_topics', 'migrations', 'othm_snapshots', 'promotional_campaigns', 'promotions',
            'qualifications', 'site_settings', 'study_programme_types',
        ],
    ];

    public function handle(): int
    {
        try {
            DemoMode::assertSafe();
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $sources = config('demo.source', []);
        foreach (DemoMode::CONNECTIONS as $connection) {
            if (empty($sources[$connection])) {
                $this->error("DEMO_SOURCE_* is missing for {$connection}. Nothing was changed.");

                return self::FAILURE;
            }
        }
        if (! config('demo.partner.password')) {
            $this->error('DEMO_PARTNER_PASSWORD is not set. Nothing was changed.');

            return self::FAILURE;
        }

        foreach (DemoMode::CONNECTIONS as $connection) {
            $this->line("{$connection}: " . DB::connection($connection)->getDatabaseName() . ' <- ' . $sources[$connection]);
        }
        if (! $this->option('force') && ! $this->confirm('Empty these demo databases and rebuild them?')) {
            return self::SUCCESS;
        }

        foreach (DemoMode::CONNECTIONS as $connection) {
            $this->rebuild($connection, $sources[$connection]);
        }

        // Files uploaded in the demo (payment proofs, receipts) go with the data.
        foreach (['proofs', 'partner_receipts', 'learner_documents'] as $dir) {
            Storage::disk('local')->deleteDirectory($dir);
        }

        $partnerId = $this->createPartner();
        $this->createDemoStaff();

        $this->info("Done. Demo partner #{$partnerId}: " . config('demo.partner.email'));

        return self::SUCCESS;
    }

    private function rebuild(string $connection, string $source): void
    {
        $db = DB::connection($connection);
        $target = $db->getDatabaseName();
        $db->statement('SET FOREIGN_KEY_CHECKS=0');

        foreach ($db->select("SELECT table_name AS t FROM information_schema.tables WHERE table_schema = ? AND table_type = 'BASE TABLE'", [$target]) as $row) {
            $db->statement('DROP TABLE IF EXISTS `' . $row->t . '`');
        }

        $tables = array_map(fn ($r) => $r->t, $db->select("SELECT table_name AS t FROM information_schema.tables WHERE table_schema = ? AND table_type = 'BASE TABLE' ORDER BY table_name", [$source]));
        $copied = 0;
        foreach ($tables as $table) {
            $db->statement("CREATE TABLE `{$table}` LIKE `{$source}`.`{$table}`");
            if (in_array($table, self::COPY[$connection], true)) {
                $db->statement("INSERT INTO `{$table}` SELECT * FROM `{$source}`.`{$table}`");
                $copied++;
            }
        }

        $db->statement('SET FOREIGN_KEY_CHECKS=1');
        $this->line("  {$target}: " . count($tables) . " tables, data copied for {$copied}");
    }

    private function createPartner(): int
    {
        $p = config('demo.partner');
        $portal = DB::connection('mysql_portal');
        // Demo accounts are numbered from 900000, so the college addresses activated demo learners get
        // (ICOL<id>@inspirecollegeoflearning.com) can't look like a real learner's. Nothing is ever sent to them.
        $portal->statement('ALTER TABLE `users` AUTO_INCREMENT = 900000');
        $id = $portal->table('users')->insertGetId([
            'org_id' => 0,
            'first_name' => $p['first_name'],
            'sur_name' => $p['last_name'],
            'email_address' => $p['email'],
            'password' => Hash::make($p['password']),
            'password_set_at' => now(),
            'status_id' => 2,
            'crm_approved' => 1,
            'crm_approved_at' => now(),
            'contact' => '+44 20 0000 0000',
            'created_at' => now()->subMonths(2),
            'updated_at' => now(),
        ]);
        $portal->table('users')->where('id', $id)->update(['org_id' => $id]);

        DB::connection('mysql_crm')->table('partner_profiles')->insert([
            'partner_id' => $id,
            'trading_name' => $p['company'],
            'phone' => '+44 20 0000 0000',
            'website' => 'https://example.com',
            'notes' => 'Demo partner for walkthroughs. Not a real organisation.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    /** The CRM user the demo approvals and ticket replies are made by. Its password is random and never used. */
    private function createDemoStaff(): void
    {
        $crm = DB::connection('mysql_crm');
        $roleId = $crm->table('roles')->where('name', 'Admissions')->value('id') ?? $crm->table('roles')->value('id');
        $id = $crm->table('users')->insertGetId([
            'name' => 'ICOL Admissions (demo)',
            'email' => 'admissions.demo@example.invalid',
            'role_id' => $roleId,
            'password' => Hash::make(Str::random(40)),
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        if ($roleId) {
            $crm->table('user_roles')->insert(['user_id' => $id, 'role_id' => $roleId, 'created_at' => now(), 'updated_at' => now()]);
        }
    }
}
