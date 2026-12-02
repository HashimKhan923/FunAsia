<?php

namespace App\Modules\Trust\Services;

use App\Modules\Trust\Contracts\BlockList;
use App\Modules\Trust\Contracts\ReportInbox;
use App\Modules\Trust\Enums\ReportReason;
use App\Modules\Trust\Enums\ReportStatus;
use App\Modules\Trust\Enums\ReportSubject;
use App\Modules\Trust\Models\Report;
use Illuminate\Support\Facades\DB;

/**
 * Database-backed blocks and reports.
 */
class TrustServices implements BlockList, ReportInbox
{
    public function between(int $userA, int $userB): bool
    {
        return DB::table('blocks')
            ->where(fn ($q) => $q->where('blocker_id', $userA)->where('blocked_id', $userB))
            ->orWhere(fn ($q) => $q->where('blocker_id', $userB)->where('blocked_id', $userA))
            ->exists();
    }

    public function hasBlocked(int $blockerId, int $blockedId): bool
    {
        return DB::table('blocks')->where('blocker_id', $blockerId)->where('blocked_id', $blockedId)->exists();
    }

    public function block(int $blockerId, int $blockedId): void
    {
        if ($blockerId === $blockedId) {
            return;
        }

        DB::table('blocks')->insertOrIgnore(['blocker_id' => $blockerId, 'blocked_id' => $blockedId, 'created_at' => now()]);
    }

    public function unblock(int $blockerId, int $blockedId): void
    {
        DB::table('blocks')->where('blocker_id', $blockerId)->where('blocked_id', $blockedId)->delete();
    }

    public function file(int $reporterId, ReportSubject $type, int $subjectId, ?int $subjectUserId, ReportReason $reason, ?string $details = null): void
    {
        Report::query()->updateOrCreate(
            ['reporter_id' => $reporterId, 'subject_type' => $type, 'subject_id' => $subjectId],
            [
                'subject_user_id' => $subjectUserId,
                'reason' => $reason,
                'details' => $details !== null ? mb_substr(trim($details), 0, 2000) : null,
                // A repeat report re-opens the case.
                'status' => ReportStatus::Open,
                'resolution' => null,
                'resolved_by' => null,
                'resolved_at' => null,
            ],
        );
    }
}
