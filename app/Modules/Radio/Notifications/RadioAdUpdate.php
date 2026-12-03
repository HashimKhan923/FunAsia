<?php

namespace App\Modules\Radio\Notifications;

use App\Modules\Radio\Models\RadioCampaign;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the advertiser their voice ad moved on (approved, changes, booked, not approved). */
class RadioAdUpdate extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly RadioCampaign $campaign) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject(__('Your radio ad: :status', ['status' => $this->campaign->stageLabel()]))
            ->line(__('The radio ad for :business is now: :status.', ['business' => $this->campaign->business_name, 'status' => $this->campaign->stageLabel()]));
        if ($this->campaign->staff_note) {
            $mail->line(__('Note from our team: :note', ['note' => $this->campaign->staff_note]));
        }

        return $mail->action(__('See my radio ads'), route('radio-ads.index'));
    }
}
