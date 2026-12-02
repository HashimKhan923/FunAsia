<?php

namespace App\Modules\Community\Services;

use App\Models\User;
use App\Support\Privacy\PersonalDataSource;
use Illuminate\Support\Facades\DB;

class CommunityPersonalData implements PersonalDataSource
{
    public function section(): string
    {
        return 'community';
    }

    public function export(User $user): array
    {
        $rows = fn (string $table, array $columns) => DB::table($table)->where('user_id', $user->id)->orderBy('id')->get($columns)->map(fn ($r) => (array) $r)->all();

        return [
            'questions' => $rows('questions', ['id', 'topic', 'title', 'body', 'created_at']),
            'answers' => $rows('answers', ['id', 'question_id', 'body', 'created_at']),
            'event_rsvps' => $rows('event_rsvps', ['listing_id', 'status', 'guests', 'created_at']),
            'helpful_votes' => DB::table('answer_votes')->where('user_id', $user->id)->pluck('answer_id')->all(),
            'ticket_orders' => DB::table('ticket_orders')->where('buyer_id', $user->id)->where('status', 'paid')->orderBy('id')
                ->get(['id', 'ticket_type_id', 'quantity', 'subtotal_cents', 'fee_cents', 'currency', 'paid_at'])->map(fn ($r) => (array) $r)->all(),
            'ticket_types_sold' => DB::table('ticket_types')->where('organiser_id', $user->id)->orderBy('id')
                ->get(['id', 'listing_id', 'name', 'price_cents', 'currency', 'quantity', 'sold'])->map(fn ($r) => (array) $r)->all(),
        ];
    }
}
