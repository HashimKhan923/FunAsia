<?php

namespace App\Modules\Listings\Notifications;

use App\Modules\Listings\Models\Listing;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ListingApproved extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Listing $listing,
        public readonly string $url,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Your ad is live: :title', ['title' => $this->listing->title]))
            ->greeting(__('Good news!'))
            ->line(__('Your ad ":title" has been approved and is now live on :app.', ['title' => $this->listing->title, 'app' => config('app.name')]))
            ->action(__('View your ad'), $this->url)
            ->line(__('It stays up until :date. You can mark it as sold any time from My listings.', ['date' => $this->listing->expires_at?->isoFormat('LL')]));
    }
}
