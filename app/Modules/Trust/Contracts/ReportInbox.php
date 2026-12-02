<?php

namespace App\Modules\Trust\Contracts;

use App\Modules\Trust\Enums\ReportReason;
use App\Modules\Trust\Enums\ReportSubject;

/**
 * Where any module files a report for the moderators.
 */
interface ReportInbox
{
    /**
     * Files a report, or updates the reporter's existing report on the same thing.
     *
     * @param  int|null  $subjectUserId  the person being reported (ad owner, message sender)
     */
    public function file(int $reporterId, ReportSubject $type, int $subjectId, ?int $subjectUserId, ReportReason $reason, ?string $details = null): void;
}
