<?php

namespace App\Modules\Trust\Models;

use App\Models\User;
use App\Modules\Trust\Enums\ReportReason;
use App\Modules\Trust\Enums\ReportStatus;
use App\Modules\Trust\Enums\ReportSubject;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property ReportSubject $subject_type
 * @property ReportReason $reason
 * @property ReportStatus $status
 * @property CarbonInterface|null $resolved_at
 * @property CarbonInterface $created_at
 */
class Report extends Model
{
    protected $fillable = [
        'reporter_id', 'subject_type', 'subject_id', 'subject_user_id', 'reason', 'details',
        'status', 'resolution', 'resolved_by', 'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'subject_type' => ReportSubject::class,
            'reason' => ReportReason::class,
            'status' => ReportStatus::class,
            'resolved_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    /** @return BelongsTo<User, $this> */
    public function subjectUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'subject_user_id');
    }

    /** Past the review target (master plan, section 9: reports reviewed within 4 hours). */
    public function isOverdue(): bool
    {
        return $this->status === ReportStatus::Open
            && $this->created_at->lt(now()->subHours((int) config('funasia.listings.review_sla_hours')));
    }
}
