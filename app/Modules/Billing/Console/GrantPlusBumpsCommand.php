<?php

namespace App\Modules\Billing\Console;

use App\Models\User;
use App\Modules\Billing\Actions\GrantPlusBumps;
use Illuminate\Console\Command;

class GrantPlusBumpsCommand extends Command
{
    protected $signature = 'billing:plus-bumps';

    protected $description = 'Give FunAsia Plus members and pro-pack holders this month’s credits';

    public function handle(GrantPlusBumps $grant): int
    {
        $granted = 0;
        User::query()->where(fn ($q) => $q->where('plus_until', '>', now())->orWhere('pro_until', '>', now()))
            ->chunkById(500, function ($users) use ($grant, &$granted) {
                foreach ($users as $user) {
                    $granted += (int) $grant->forUser($user) + (int) $grant->proCreditsFor($user);
                }
            });
        $this->info("{$granted} monthly credit grants.");

        return self::SUCCESS;
    }
}
