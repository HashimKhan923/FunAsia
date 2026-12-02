<?php

namespace App\Modules\Billing\Notifications;

use App\Modules\Billing\Models\Purchase;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class GuaranteeCredit extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Purchase $purchase, public readonly int $messages) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('A free Featured week, on us'))
            ->line(__('Your Featured week for “:ad” brought :count new messages, fewer than we promise.', ['ad' => $this->purchase->subject_label, 'count' => $this->messages]))
            ->line(__('So the next Featured week is free. Use it on this ad or any other.'))
            ->action(__('My listings'), route('dashboard'));
    }
}
