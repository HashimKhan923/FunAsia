<?php

namespace App\Modules\Community\Notifications;

use App\Modules\Community\Models\TicketOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketsIssued extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly TicketOrder $order) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(trans_choice('Your ticket is ready|Your :count tickets are ready', $this->order->quantity))
            ->line(__(':label. Show the QR code at the door.', ['label' => $this->order->quantity.' × '.$this->order->ticketType->name]))
            ->action(__('My tickets'), route('tickets.mine'));
    }
}
