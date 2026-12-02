<?php

namespace App\Modules\Trust\Enums;

/**
 * Warning signs the scam shield looks for in ads and chat (master plan, section 5).
 */
enum ScamSignal: string
{
    case PayBeforeViewing = 'pay_before_viewing';
    case Overpayment = 'overpayment';
    case Abroad = 'abroad';
    case OffPlatform = 'off_platform';
    case ContactShared = 'contact_shared';

    /** Shown to the person receiving the message. */
    public function advice(): string
    {
        return match ($this) {
            self::PayBeforeViewing => __('Never pay a deposit by Zelle, gift card, wire or crypto before you have seen the room or item in person.'),
            self::Overpayment => __('Be careful: overpaying and asking for the difference back is a common scam.'),
            self::Abroad => __('Sellers or landlords who say they are abroad and will mail keys are a common scam.'),
            self::OffPlatform => __('Moving to WhatsApp or Telegram right away removes FunAsia\'s scam warnings. Stay here until you have met.'),
            self::ContactShared => __('A phone number or email was shared. Only share yours when you are ready.'),
        };
    }

    public function isSerious(): bool
    {
        return in_array($this, [self::PayBeforeViewing, self::Overpayment, self::Abroad], true);
    }
}
