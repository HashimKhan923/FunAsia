<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Contracts\Credits;
use App\Modules\Billing\Models\Credit;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/** A member's boost credits: granted by packs, Plus and rewards; spent oldest-expiring first. */
class Wallet implements Credits
{
    public function give(int $userId, string $product, int $quantity, string $source): void
    {
        $this->grant($userId, $product, $quantity, $source, now()->addMonths((int) config('funasia.billing.credit_months', 12)));
    }

    public function balance(int $userId, string $product): int
    {
        return $this->balances($userId)[$product] ?? 0;
    }

    /** @return array<string, int> product => usable credits */
    public function balances(int $userId): array
    {
        return Credit::query()->usable()->where('user_id', $userId)
            ->selectRaw('product, SUM(remaining) AS n')->groupBy('product')
            ->pluck('n', 'product')->map(fn ($n) => (int) $n)->all();
    }

    public function grant(int $userId, string $product, int $quantity, string $source, CarbonInterface $expiresAt, ?int $purchaseId = null): Credit
    {
        return Credit::query()->create([
            'user_id' => $userId,
            'product' => $product,
            'remaining' => $quantity,
            'source' => $source,
            'purchase_id' => $purchaseId,
            'expires_at' => $expiresAt,
        ]);
    }

    /** Spend one credit; false when there is none. */
    public function spend(int $userId, string $product): bool
    {
        return DB::transaction(function () use ($userId, $product) {
            $credit = Credit::query()->usable()->where('user_id', $userId)->where('product', $product)
                ->orderBy('expires_at')->lockForUpdate()->first();
            if ($credit === null) {
                return false;
            }
            $credit->decrement('remaining');

            return true;
        });
    }

    public function hasEverHad(int $userId, string $source): bool
    {
        return Credit::query()->where('user_id', $userId)->where('source', $source)->exists();
    }
}
