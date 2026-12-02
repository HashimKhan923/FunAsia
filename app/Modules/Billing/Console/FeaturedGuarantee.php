<?php

namespace App\Modules\Billing\Console;

use App\Modules\Billing\Models\Purchase;
use App\Modules\Billing\Notifications\GuaranteeCredit;
use App\Modules\Billing\Services\Wallet;
use App\Modules\Messaging\Contracts\Inbox;
use Illuminate\Console\Command;

/**
 * The Featured results guarantee: a paid Featured week that brought fewer than
 * `guarantee_min_messages` new chats earns a free Featured week.
 */
class FeaturedGuarantee extends Command
{
    protected $signature = 'billing:featured-guarantee';

    protected $description = 'Give a free Featured week for paid Featured weeks that brought too few messages';

    public function handle(Inbox $inbox, Wallet $wallet): int
    {
        $min = (int) config('funasia.billing.guarantee_min_messages', 3);
        $credited = 0;

        Purchase::query()->with('user')
            ->where('kind', 'boost')->where('product', 'feature')->where('status', Purchase::PAID)
            ->whereNull('guarantee_checked_at')->where('applied_at', '<=', now()->subDays(7))
            ->chunkById(200, function ($purchases) use ($inbox, $wallet, $min, &$credited) {
                foreach ($purchases as $purchase) {
                    $from = $purchase->applied_at;
                    $messages = $inbox->conversationCounts([$purchase->subject_id], $from, $from?->copy()->addDays(7))[$purchase->subject_id] ?? 0;

                    if ($messages < $min) {
                        $wallet->grant($purchase->user_id, 'feature', 1, 'guarantee', now()->addMonths((int) config('funasia.billing.credit_months', 12)), $purchase->id);
                        $purchase->user?->notify(new GuaranteeCredit($purchase, $messages));
                        $credited++;
                    }
                    $purchase->update(['guarantee_checked_at' => now()]);
                }
            });

        $this->info("{$credited} free Featured weeks given.");

        return self::SUCCESS;
    }
}
