<?php

namespace App\Modules\Messaging;

use App\Modules\Messaging\Contracts\Inbox;
use App\Modules\Messaging\Livewire\InboxPage;
use App\Modules\Messaging\Services\EloquentInbox;
use App\Modules\Messaging\Services\MessagingPersonalData;
use App\Modules\ModuleServiceProvider;
use App\Support\Privacy\PersonalData;
use Livewire\Livewire;

class MessagingServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->tag([MessagingPersonalData::class], PersonalData::TAG);
        $this->app->bind(Inbox::class, EloquentInbox::class);
    }

    protected function bootModule(): void
    {
        Livewire::component('messaging.inbox', InboxPage::class);
    }
}
