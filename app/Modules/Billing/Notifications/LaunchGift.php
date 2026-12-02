<?php

namespace App\Modules\Billing\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The launch offer: sent when a member's first ad goes live in a new hub. */
class LaunchGift extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $bumps, public readonly int $plusDays) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Your ad is live, and a launch gift is waiting'))
            ->line(__('Thanks for being one of the first to post in your city. You get :bumps free bumps and :days days of FunAsia Plus.', ['bumps' => $this->bumps, 'days' => $this->plusDays]))
            ->line(__('Plus means 25 live ads, longer-lasting ads and a highlight on every ad. Nothing renews: it simply ends after :days days.', ['days' => $this->plusDays]))
            ->action(__('See my ads'), route('dashboard'));
    }
}
