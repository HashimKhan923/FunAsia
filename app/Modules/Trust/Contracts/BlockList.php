<?php

namespace App\Modules\Trust\Contracts;

/**
 * Who has blocked whom. Messaging asks this before letting anyone send.
 */
interface BlockList
{
    /** True when either person has blocked the other. */
    public function between(int $userA, int $userB): bool;

    public function hasBlocked(int $blockerId, int $blockedId): bool;

    public function block(int $blockerId, int $blockedId): void;

    public function unblock(int $blockerId, int $blockedId): void;
}
