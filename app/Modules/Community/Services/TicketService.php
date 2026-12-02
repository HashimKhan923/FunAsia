<?php

namespace App\Modules\Community\Services;

use App\Modules\Community\Contracts\Tickets;
use App\Modules\Community\Models\Ticket;
use App\Modules\Community\Models\TicketOrder;
use App\Modules\Community\Notifications\TicketsIssued;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TicketService implements Tickets
{
    public function pendingOrder(int $orderId): ?array
    {
        $order = TicketOrder::query()->with('ticketType')->find($orderId);
        if ($order === null || $order->status !== 'pending') {
            return null;
        }

        return [
            'buyer_id' => $order->buyer_id,
            'organiser_id' => $order->ticketType->organiser_id,
            'total_cents' => $order->subtotal_cents + $order->fee_cents,
            'fee_cents' => $order->fee_cents,
            'currency' => $order->currency,
            'label' => $order->quantity.' × '.$order->ticketType->name,
        ];
    }

    public function issue(int $orderId, ?int $purchaseId = null): void
    {
        DB::transaction(function () use ($orderId, $purchaseId) {
            $order = TicketOrder::query()->with('ticketType')->lockForUpdate()->find($orderId);
            if ($order === null || $order->status === 'paid') {
                return;
            }

            $order->update(['status' => 'paid', 'paid_at' => now(), 'purchase_id' => $purchaseId]);
            $order->ticketType->increment('sold', $order->quantity);
            for ($i = 0; $i < $order->quantity; $i++) {
                do {
                    $code = Str::upper(Str::random(10));
                } while (Ticket::query()->where('code', $code)->exists());
                $order->tickets()->create(['code' => $code]);
            }

            DB::afterCommit(fn () => $order->buyer?->notify(new TicketsIssued($order)));
        });
    }
}
