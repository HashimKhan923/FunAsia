<?php

namespace App\Filament\Concerns;

use App\Models\User;

/** An admin screen (money, directory, members): admins and super admins, not moderators. */
trait AdminOnly
{
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isAdminOrAbove();
    }
}
