<?php

namespace App\Modules\Trust\Policies;

use App\Models\User;
use App\Modules\Trust\Models\Report;

class ReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('moderate listings');
    }

    public function view(User $user, Report $report): bool
    {
        return $user->hasPermissionTo('moderate listings');
    }

    public function update(User $user, Report $report): bool
    {
        return $user->hasPermissionTo('moderate listings');
    }
}
