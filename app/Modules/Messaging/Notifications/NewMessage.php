<?php

namespace App\Modules\Messaging\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * "You have a new message" email. The message text is not included, so nothing
 * private sits in inboxes; the reader opens FunAsia to see it.
 */
class NewMessage extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $conversationId,
        public readonly string $listingTitle,
        public readonly bool $isOffer = false,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->isOffer
                ? __('New offer on ":title"', ['title' => $this->listingTitle])
                : __('New message about ":title"', ['title' => $this->listingTitle]))
            ->line($this->isOffer
                ? __('Someone made an offer on your ad ":title".', ['title' => $this->listingTitle])
                : __('You have a new message about ":title".', ['title' => $this->listingTitle]))
            ->action(__('Open your inbox'), route('inbox', ['conversation' => $this->conversationId]))
            ->line(__('Reply on FunAsia: your phone number and email stay private.'));
    }
}
