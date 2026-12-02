<?php

namespace App\Modules\Listings\Notifications;

use App\Modules\Listings\Enums\RejectionReason;
use App\Modules\Listings\Models\Listing;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ListingRejected extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Listing $listing,
        public readonly RejectionReason $reason,
        public readonly ?string $note = null,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject(__('Your ad was not approved: :title', ['title' => $this->listing->title]))
            ->line(__('We could not publish your ad ":title".', ['title' => $this->listing->title]))
            ->line($this->reason->ownerMessage());

        if ($this->note !== null && $this->note !== '') {
            $mail->line(__('Note from our team: :note', ['note' => $this->note]));
        }

        return $mail
            ->action(__('Post a new ad'), route('listings.create'))
            ->line(__('If you think this is a mistake, reply to this email.'));
    }
}
