<?php

namespace App\Modules\Businesses\Notifications;

use App\Modules\Businesses\Models\Business;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the requester which business took their request, so they know who will call. */
class BusinessInterested extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Business $business) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__(':business wants to help with your request', ['business' => $this->business->name]))
            ->line(__(':business saw your request on FunAsia and will contact you soon.', ['business' => $this->business->name]))
            ->line($this->business->phone ? __('Their phone: :phone', ['phone' => $this->business->phone]) : '')
            ->action(__('See their page'), $this->business->url())
            ->line(__('At most 3 businesses can take a request. Never pay anyone before you have met them or seen a written quote.'));
    }
}
