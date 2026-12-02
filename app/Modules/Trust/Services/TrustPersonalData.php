<?php

namespace App\Modules\Trust\Services;

use App\Models\User;
use App\Support\Privacy\PersonalDataSource;
use Illuminate\Support\Facades\DB;

/** Reports the user filed and people they blocked. Reports about them stay confidential. */
class TrustPersonalData implements PersonalDataSource
{
    public function section(): string
    {
        return 'safety';
    }

    public function export(User $user): array
    {
        return [
            'reports_filed' => DB::table('reports')->where('reporter_id', $user->id)->orderBy('id')
                ->get(['subject_type', 'subject_id', 'reason', 'details', 'status', 'created_at'])
                ->map(fn ($r) => (array) $r)->all(),
            'blocked_user_ids' => DB::table('blocks')->where('blocker_id', $user->id)->pluck('blocked_id')->all(),
        ];
    }
}
