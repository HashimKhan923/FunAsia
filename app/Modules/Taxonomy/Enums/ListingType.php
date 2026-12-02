<?php

namespace App\Modules\Taxonomy\Enums;

/**
 * What kind of thing a category holds. Decides listing behaviour (master plan, section 8).
 */
enum ListingType: string
{
    case Goods = 'goods';
    case Housing = 'housing';
    case Job = 'job';
    case Service = 'service';
    case Event = 'event';

    /** Days before a live listing auto-expires, unless its category overrides it. */
    public function defaultExpiryDays(): int
    {
        return match ($this) {
            self::Goods => 30,
            self::Housing => 30,
            self::Job => 45,
            self::Service => 90,
            self::Event => 120,
        };
    }

    /** Whether the public map shows an approximate location instead of the exact point. */
    public function hidesExactLocation(): bool
    {
        return in_array($this, [self::Goods, self::Housing], true);
    }
}
