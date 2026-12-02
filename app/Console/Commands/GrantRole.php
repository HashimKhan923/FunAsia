<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class GrantRole extends Command
{
    protected $signature = 'funasia:grant-role {email : The user\'s email address} {role : super-admin, admin or moderator} {--revoke : Remove the role instead}';

    protected $description = 'Give a user a staff role (super-admin, admin or moderator), or take it away';

    public function handle(): int
    {
        $role = (string) $this->argument('role');
        if (! in_array($role, User::STAFF_ROLES, true)) {
            $this->components->error('Role must be "super-admin", "admin" or "moderator".');

            return self::FAILURE;
        }

        $user = User::query()->where('email', $this->argument('email'))->first();
        if ($user === null) {
            $this->components->error('No user with that email address.');

            return self::FAILURE;
        }

        if ($this->option('revoke')) {
            $user->removeRole($role);
            $this->components->info("Removed [{$role}] from {$user->email}.");
        } else {
            $user->assignRole($role);
            $this->components->info("{$user->email} is now [{$role}]. They can sign in at /admin.");
        }

        return self::SUCCESS;
    }
}
