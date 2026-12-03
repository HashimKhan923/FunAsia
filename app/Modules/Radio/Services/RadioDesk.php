<?php

namespace App\Modules\Radio\Services;

use App\Modules\Radio\Contracts\RadioAds;
use App\Modules\Radio\Contracts\Stations;
use App\Modules\Radio\Models\RadioCampaign;
use App\Modules\Radio\Models\RadioShow;
use App\Modules\Radio\Models\RadioStation;
use App\Modules\Radio\Notifications\RadioAdUpdate;

class RadioDesk implements RadioAds, Stations
{
    public function active(): array
    {
        $list = [];
        foreach (RadioStation::query()->where('is_active', true)->orderBy('sort')->orderBy('id')->get() as $s) {
            $list[] = ['id' => 'station-'.$s->id, 'name' => $s->name, 'stream' => $s->stream, 'logo' => $s->logoUrl(), 'genre' => $s->genre, 'description' => $s->description];
        }

        return $list;
    }

    public function adForPlayer(): ?array
    {
        $ad = RadioCampaign::query()->onAir()->inRandomOrder()->first();

        return $ad === null ? null : [
            'name' => $ad->business_name,
            'url' => $ad->website,
            'stream' => route('radio-ads.audio', $ad),
            'played' => route('radio-ads.played', $ad),
        ];
    }

    public function presenters(): array
    {
        $list = [];
        $shows = RadioShow::query()->where('is_active', true)->whereNotNull('photo_path')->whereNotNull('host')
            ->whereHas('station', fn ($q) => $q->where('is_active', true))->get()
            ->sortBy(fn (RadioShow $s) => [$s->isOnAir() ? 0 : 1, (int) ($s->days[0] ?? 8), $s->starts_at]);
        foreach ($shows as $show) {
            $list[] = [
                'title' => $show->title, 'host' => (string) $show->host, 'photo' => (string) $show->photoUrl(),
                'days' => $show->daysLabel(), 'time' => $show->timeLabel(), 'zone' => now($show->timezone)->format('T'), 'on_air' => $show->isOnAir(),
            ];
        }

        return $list;
    }

    public function today(): array
    {
        $list = [];
        $shows = RadioShow::query()->where('is_active', true)->whereHas('station', fn ($q) => $q->where('is_active', true))->with('station')->orderBy('starts_at')->get();
        foreach ($shows as $show) {
            if (! $show->airsOn(now($show->timezone)->dayOfWeekIso) && ! $show->isOnAir()) {
                continue;
            }
            $list[] = [
                'title' => $show->title, 'host' => $show->host, 'station' => (string) $show->station?->name,
                'time' => $show->timeLabel(),
                'zone' => now($show->timezone)->format('T'), 'on_air' => $show->isOnAir(), 'description' => $show->description,
            ];
        }

        return $list;
    }

    /** Price in cents: weekly rate × weeks, plus the studio fee when FunAsia records the voice. */
    public static function price(string $package, int $weeks, string $voice, string $currency): int
    {
        return (int) config("funasia.billing.radio.packages.{$package}.price.{$currency}") * $weeks
            + ($voice === 'studio' ? (int) config("funasia.billing.radio.studio_fee.{$currency}") : 0);
    }

    public function awaitingPayment(int $campaignId): ?array
    {
        $c = RadioCampaign::query()->where('status', RadioCampaign::APPROVED)->find($campaignId);

        return $c === null ? null : [
            'owner_id' => $c->user_id, 'label' => $c->business_name, 'package' => $c->package,
            'amount_cents' => $c->amount_cents, 'currency' => $c->currency,
        ];
    }

    public function markPaid(int $campaignId): void
    {
        $c = RadioCampaign::query()->findOrFail($campaignId);
        if ($c->paid_at !== null) {
            return;
        }
        // Paid after the planned start: the customer still gets every week they bought.
        if ($c->starts_on->lt(now()->startOfDay())) {
            $c->starts_on = now()->startOfDay();
            $c->ends_on = now()->startOfDay()->addWeeks($c->weeks)->subDay();
        }
        $c->forceFill(['status' => RadioCampaign::BOOKED, 'paid_at' => now()])->save();
        $c->user?->notify(new RadioAdUpdate($c));
    }

    public function refunded(int $campaignId): void
    {
        RadioCampaign::query()->whereKey($campaignId)->update(['status' => RadioCampaign::STOPPED]);
    }
}
