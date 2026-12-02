<?php

namespace App\Modules\Listings\Exceptions;

use App\Modules\Listings\Enums\ListingStatus;
use DomainException;

class InvalidStatusTransition extends DomainException
{
    public static function between(ListingStatus $from, ListingStatus $to): self
    {
        return new self("A listing cannot move from [{$from->value}] to [{$to->value}].");
    }
}
