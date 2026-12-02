<?php

namespace App\Modules\Businesses\Services;

use App\Models\User;
use App\Support\Privacy\PersonalDataSource;
use Illuminate\Support\Facades\DB;

class BusinessesPersonalData implements PersonalDataSource
{
    public function section(): string
    {
        return 'businesses';
    }

    public function export(User $user): array
    {
        return [
            'owned' => DB::table('businesses')->where('owner_id', $user->id)->orderBy('id')
                ->get(['id', 'name', 'category', 'description', 'phone', 'website', 'address', 'hours', 'offer', 'plan', 'created_at'])
                ->map(fn ($r) => (array) $r)->all(),
            'claims' => DB::table('business_claims')->where('user_id', $user->id)->orderBy('id')
                ->get(['business_id', 'role', 'evidence', 'status', 'created_at'])
                ->map(fn ($r) => (array) $r)->all(),
        ];
    }
}
