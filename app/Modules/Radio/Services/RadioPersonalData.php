<?php

namespace App\Modules\Radio\Services;

use App\Models\User;
use App\Modules\Radio\Models\RadioCampaign;
use App\Support\Privacy\PersonalDataSource;

class RadioPersonalData implements PersonalDataSource
{
    public function section(): string
    {
        return 'radio_ads';
    }

    public function export(User $user): array
    {
        return RadioCampaign::query()->where('user_id', $user->id)->orderBy('id')
            ->get(['id', 'business_name', 'phone', 'website', 'package', 'weeks', 'script', 'starts_on', 'ends_on', 'status', 'amount_cents', 'currency'])
            ->map(fn (RadioCampaign $c) => $c->toArray())->values()->all();
    }
}
