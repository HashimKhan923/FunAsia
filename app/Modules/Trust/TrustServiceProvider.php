<?php

namespace App\Modules\Trust;

use App\Modules\ModuleServiceProvider;
use App\Modules\Trust\Contracts\BlockList;
use App\Modules\Trust\Contracts\ReportInbox;
use App\Modules\Trust\Contracts\SmsSender;
use App\Modules\Trust\Livewire\PhoneSettings;
use App\Modules\Trust\Models\Report;
use App\Modules\Trust\Policies\ReportPolicy;
use App\Modules\Trust\Services\Sms;
use App\Modules\Trust\Services\TrustPersonalData;
use App\Modules\Trust\Services\TrustServices;
use App\Support\Privacy\PersonalData;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

class TrustServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->tag([TrustPersonalData::class], PersonalData::TAG);
        $this->app->singleton(TrustServices::class);
        $this->app->bind(BlockList::class, TrustServices::class);
        $this->app->bind(ReportInbox::class, TrustServices::class);
        $this->app->bind(SmsSender::class, fn () => Sms::driver());
    }

    protected function bootModule(): void
    {
        Gate::policy(Report::class, ReportPolicy::class);
        Livewire::component('trust.phone-settings', PhoneSettings::class);
    }
}
