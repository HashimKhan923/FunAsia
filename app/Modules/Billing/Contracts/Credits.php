<?php

namespace App\Modules\Billing\Contracts;

/** A member's credits (boosts and professional posting credits), for other modules. */
interface Credits
{
    public function balance(int $userId, string $product): int;

    /** Spend one; false when there is none. */
    public function spend(int $userId, string $product): bool;

    /** Give credits, e.g. a refund for a lead confirmed as spam. */
    public function give(int $userId, string $product, int $quantity, string $source): void;
}
