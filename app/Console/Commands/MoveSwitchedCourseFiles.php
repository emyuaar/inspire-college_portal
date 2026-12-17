<?php

namespace App\Console\Commands;

use App\Services\SharePointService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * After a CRM course switch (17 Dec 2026) the learner's submitted work that matched a unit in the new course points at
 * the new course's assignment, but the files still sit in the old course's SharePoint folder. This moves each file to
 * {new course}/DS_ID_xxxxx/{unit}/{assignment}/ and updates the stored path and link (portal + CRM grade sheet).
 * Only learners with a course switch on their CRM order are looked at. Dry run unless --apply.
 */
class MoveSwitchedCourseFiles extends Command
{
    protected $signature = 'submissions:move-switched-files {--learner= : Only this learner id} {--apply : Move the files (otherwise only list them)}';

    protected $description = 'Move SharePoint files of work carried over by a CRM course switch into the new course folder';

    public function handle(SharePointService $sp): int
    {
        $apply = (bool) $this->option('apply');
        $orders = DB::connection('mysql_crm')->table('orders')->where('plan_meta', 'like', '%course_switches%')
            ->when($this->option('learner'), fn ($q, $id) => $q->where('learner_id', (int) $id))
            ->get(['id', 'learner_id', 'plan_meta']);

        $todo = [];
        foreach ($orders as $order) {
            foreach ((json_decode((string) $order->plan_meta, true)['course_switches'] ?? []) as $switch) {
                foreach (($switch['moved_assignments'] ?? []) as $to) {
                    $todo[(int) $order->learner_id][(int) $to] = true;
                }
            }
        }
        if (!$todo) {
            $this->info('No switched work to move.');

            return self::SUCCESS;
        }

        $portal = DB::connection('mysql_portal');
        $moved = $skipped = $failed = 0;
        foreach ($todo as $learnerId => $assignmentIds) {
            // Same names as the upload (LearnerCourseController), so the folders match exactly.
            $assignments = \App\Models\Assignment::with(['course', 'module'])->whereIn('id', array_keys($assignmentIds))->get();

            foreach ($assignments as $a) {
                $parts = [
                    $sp->safeName($a->course?->title ?? 'Course'),
                    'DS_ID_' . str_pad((string) $learnerId, 5, '0', STR_PAD_LEFT),
                    $sp->safeName($a->module?->title ?? 'Module'),
                    $sp->safeName($a->title),
                ];
                $target = implode('/', $parts);
                $subIds = $portal->table('assignment_submissions')->where('learner_id', $learnerId)->where('assignment_id', $a->id)->pluck('id');
                $files = collect()
                    ->merge($portal->table('assignment_submissions')->whereIn('id', $subIds)->whereNotNull('sharepoint_item_id')->get(['id', 'sharepoint_item_id', 'sharepoint_path'])->map(fn ($r) => ['table' => 'assignment_submissions'] + (array) $r))
                    ->merge($portal->table('assignment_submission_files')->whereIn('assignment_submission_id', $subIds)->whereNotNull('sharepoint_item_id')->get(['id', 'sharepoint_item_id', 'sharepoint_path'])->map(fn ($r) => ['table' => 'assignment_submission_files'] + (array) $r));

                foreach ($files->groupBy('sharepoint_item_id') as $itemId => $rows) {
                    $path = (string) $rows->first()['sharepoint_path'];
                    if (dirname($path) === $target) {
                        $skipped++;
                        continue;
                    }
                    $this->line(($apply ? 'Moving' : 'Would move') . " learner {$learnerId}: {$path}  ->  {$target}/");
                    if (!$apply) {
                        continue;
                    }
                    try {
                        $folder = '';
                        foreach ($parts as $part) {
                            $folder = $sp->ensureFolder($folder, $part);
                        }
                        $item = $sp->moveItem($itemId, $target);
                        $newPath = $target . '/' . ($item['name'] ?? basename($path));
                        foreach ($rows as $row) {
                            $portal->table($row['table'])->where('id', $row['id'])->update(['sharepoint_path' => $newPath, 'sharepoint_url' => $item['webUrl'] ?? null, 'updated_at' => now()]);
                        }
                        DB::connection('mysql_crm')->table('grade_sheet_cells')->whereIn('last_submission_portal_id', $rows->where('table', 'assignment_submissions')->pluck('id'))
                            ->update(['last_submission_sharepoint_url' => $item['webUrl'] ?? null]);
                        $moved++;
                    } catch (\Throwable $e) {
                        $failed++;
                        $this->error("  failed: {$e->getMessage()}");
                        report($e);
                    }
                }
            }
        }

        $this->info($apply ? "Moved {$moved} file(s), {$skipped} already in place, {$failed} failed." : "Dry run: nothing moved ({$skipped} already in place). Run again with --apply to move them.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
