<?php

namespace App\Modules\Messaging\Enums;

enum OfferStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Declined = 'declined';
    case Withdrawn = 'withdrawn'; // replaced by a newer offer or taken back

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Waiting for reply'),
            self::Accepted => __('Accepted'),
            self::Declined => __('Declined'),
            self::Withdrawn => __('Withdrawn'),
        };
    }
}
