<?php

namespace App\Modules\Messaging\Models;

use App\Modules\Messaging\Enums\MessageType;
use App\Modules\Messaging\Enums\OfferStatus;
use App\Modules\Trust\Enums\ScamSignal;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property MessageType $type
 * @property OfferStatus|null $offer_status
 * @property list<string>|null $warnings ScamSignal values found in this message
 * @property CarbonInterface $created_at
 */
class Message extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['conversation_id', 'sender_id', 'type', 'body', 'offer_cents', 'offer_status', 'warnings'];

    protected function casts(): array
    {
        return [
            'type' => MessageType::class,
            'offer_status' => OfferStatus::class,
            'offer_cents' => 'integer',
            'warnings' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Conversation, $this> */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /** @return list<ScamSignal> */
    public function scamSignals(): array
    {
        return array_values(array_filter(array_map(fn (string $value) => ScamSignal::tryFrom($value), $this->warnings ?? [])));
    }
}
