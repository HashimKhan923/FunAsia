<?php

namespace App\Modules\Messaging\Services;

use App\Models\User;
use App\Support\Privacy\PersonalDataSource;
use Illuminate\Support\Facades\DB;

/** Messages the user sent. Other people's messages are their data, so they are left out. */
class MessagingPersonalData implements PersonalDataSource
{
    public function section(): string
    {
        return 'messages_sent';
    }

    public function export(User $user): array
    {
        return DB::table('messages')
            ->where('sender_id', $user->id)
            ->orderBy('id')
            ->get(['conversation_id', 'type', 'body', 'offer_cents', 'offer_status', 'created_at'])
            ->map(fn ($m) => (array) $m)
            ->all();
    }
}
