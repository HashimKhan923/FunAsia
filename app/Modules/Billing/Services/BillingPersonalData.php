<?php

namespace App\Modules\Billing\Services;

use App\Models\User;
use App\Support\Privacy\PersonalDataSource;
use Illuminate\Support\Facades\DB;

/** Purchases. Card details are held by Stripe, never by FunAsia. */
class BillingPersonalData implements PersonalDataSource
{
    public function section(): string
    {
        return 'purchases';
    }

    public function export(User $user): array
    {
        return DB::table('purchases')->where('user_id', $user->id)->where('status', '!=', 'pending')->orderBy('id')
            ->get(['kind', 'product', 'subject_label', 'amount_cents', 'currency', 'status', 'paid_at', 'renews_at', 'canceled_at'])
            ->map(fn ($r) => (array) $r)->all();
    }
}
