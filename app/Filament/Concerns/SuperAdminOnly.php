<?php

namespace App\Filament\Concerns;

use App\Models\User;

/** A super admin screen: site settings, the activity log. */
trait SuperAdminOnly
{
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperAdmin();
    }
}
