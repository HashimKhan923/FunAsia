<?php

namespace App\Modules\Listings\Notifications;

use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\SavedSearch;
use App\Modules\Listings\Support\ListingPresenter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Daily digest for one saved search. Every email carries a one-click unsubscribe. */
class NewListingsAlert extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param Collection<int, Listing> $listings */
    public function __construct(
        public readonly SavedSearch $search,
        public readonly Collection $listings,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $presenter = app(ListingPresenter::class);
        $mail = (new MailMessage)
            ->subject(trans_choice(':count new ad for “:label”|:count new ads for “:label”', $this->listings->count(), ['label' => $this->search->label]))
            ->greeting(__('New on FunAsia'))
            ->line(__('Matching your alert “:label”:', ['label' => $this->search->label]));

        foreach ($this->listings as $listing) {
            $price = $listing->formattedPrice();
            $mail->line('• ['.$listing->title.']('.$presenter->url($listing).')'.($price ? ' – '.$price : '').' · '.$presenter->placeName($listing));
        }

        return $mail
            ->action(__('See all results'), $this->search->url())
            ->line(__('You get this because you set an alert on FunAsia. [Stop this alert](:url) or [manage alerts](:manage).', [
                'url' => $this->search->unsubscribeUrl(),
                'manage' => route('alerts.index'),
            ]));
    }
}
