<?php

namespace App\Modules\Listings\Enums;

/**
 * Warning signs the automatic pre-screen raises for a moderator.
 * They are prompts for a human decision, never automatic rejections.
 */
enum ScreeningFlag: string
{
    case Discriminatory = 'discriminatory';
    case Scam = 'scam';
    case Prohibited = 'prohibited';
    case ContactInText = 'contact_in_text';
    case NoPhotos = 'no_photos';

    public function label(): string
    {
        return match ($this) {
            self::Discriminatory => __('Possible discriminatory wording'),
            self::Scam => __('Possible scam pattern'),
            self::Prohibited => __('Possibly prohibited item or service'),
            self::ContactInText => __('Phone or email in the text'),
            self::NoPhotos => __('No photos'),
        };
    }

    /** What the moderator should check. */
    public function guidance(): string
    {
        return match ($this) {
            self::Discriminatory => __('Fair housing and employment law bar preferences by race, national origin, religion, family status or citizenship. Shared-room roommate ads may state a gender preference.'),
            self::Scam => __('Look for requests to pay by Zelle, gift card or wire before a viewing, or overpayment refunds.'),
            self::Prohibited => __('No adult services, dating, drugs or weapons (FOSTA-SESTA and site rules).'),
            self::ContactInText => __('Contact details should go through in-app chat. Usually fine to approve, but check for spam.'),
            self::NoPhotos => __('Allowed, but check the ad is genuine and complete.'),
        };
    }

    /** Higher first in the queue. */
    public function severity(): int
    {
        return match ($this) {
            self::Discriminatory, self::Scam, self::Prohibited => 3,
            self::ContactInText => 1,
            self::NoPhotos => 0,
        };
    }

    public function color(): string
    {
        return match ($this->severity()) {
            3 => 'danger',
            1 => 'warning',
            default => 'gray',
        };
    }
}
