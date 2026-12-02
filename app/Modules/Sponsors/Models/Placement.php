<?php

namespace App\Modules\Sponsors\Models;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * @property list<string>|null $countries
 * @property list<int>|null $metro_ids
 * @property CarbonInterface $starts_on
 * @property CarbonInterface|null $ends_on
 */
class Placement extends Model
{
    public const KINDS = ['sponsor' => 'Sponsorship', 'ad' => 'Ad', 'partner' => 'Partner (affiliate) link'];

    protected $fillable = [
        'slot', 'kind', 'advertiser', 'headline', 'body', 'image_path', 'cta_label', 'url',
        'countries', 'metro_ids', 'starts_on', 'ends_on', 'weight', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'countries' => 'array',
            'metro_ids' => 'array',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Running today, in this country / hub (null = anywhere).
     *
     * @param  Builder<Placement>  $query
     */
    public function scopeShowing(Builder $query, string $slot, ?string $country, ?int $metroId): void
    {
        $today = now()->toDateString();
        $query->where('slot', $slot)->where('is_active', true)
            ->where('starts_on', '<=', $today)
            ->where(fn (Builder $q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', $today))
            ->where(fn (Builder $q) => $q->whereNull('countries')->when($country, fn (Builder $c, string $code) => $c->orWhereJsonContains('countries', $code)))
            ->where(fn (Builder $q) => $q->whereNull('metro_ids')->when($metroId, fn (Builder $m, int $id) => $m->orWhereJsonContains('metro_ids', $id)));
    }

    /** The label shown with it: paid content is always marked. */
    public function disclosure(): string
    {
        return $this->kind === 'partner' ? __('Partner link · FunAsia may earn a fee') : __('Sponsored');
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }

    public function clickUrl(): string
    {
        return route('sponsors.go', $this);
    }

    /** A QR code for radio, flyers and shop windows; scans go through /go/{id}, so they are counted. */
    public function qrSvg(int $size = 600): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($size, 2), new SvgImageBackEnd));

        return $writer->writeString($this->clickUrl());
    }

    public function ctr(): string
    {
        return $this->impressions > 0 ? number_format($this->clicks / $this->impressions * 100, 1).'%' : '—';
    }
}
