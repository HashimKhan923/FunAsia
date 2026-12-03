<?php

namespace App\Modules\Radio\Http\Controllers;

use App\Models\User;
use App\Modules\Billing\Contracts\PaymentGateway;
use App\Modules\Geo\Contracts\VisitorLocation;
use App\Modules\Radio\Models\RadioCampaign;
use App\Modules\Radio\Models\RadioStation;
use App\Modules\Radio\Services\RadioDesk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RadioAdController
{
    /** /advertise: what a voice ad is, how it works and what it costs. */
    public function info(VisitorLocation $location): View
    {
        return view('radio::advertise', ['currency' => self::currency($location)]);
    }

    /** /my/radio-ads */
    public function index(Request $request, PaymentGateway $gateway): View
    {
        return view('radio::index', [
            'campaigns' => RadioCampaign::query()->where('user_id', $request->user()?->id)->with(['station', 'airings'])->withSum('airings', 'spots')->latest('id')->paginate(10),
            'payments' => $gateway->isAvailable(),
        ]);
    }

    public function create(Request $request, VisitorLocation $location): View
    {
        $package = (string) $request->query('package');

        return $this->form(new RadioCampaign([
            'package' => array_key_exists($package, (array) config('funasia.billing.radio.packages')) ? $package : 'standard',
            'weeks' => 4,
            'voice' => 'upload',
        ]), self::currency($location));
    }

    public function store(Request $request, VisitorLocation $location): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $this->fill($request, new RadioCampaign(['user_id' => $user->id, 'currency' => self::currency($location)]));

        return redirect()->route('radio-ads.index')->with('status', __('Thanks! Our radio team will check your ad. You only pay once it is approved.'));
    }

    /** Only while the team is reviewing it or has asked for changes. */
    public function edit(Request $request, RadioCampaign $campaign): View
    {
        $this->authorizeEdit($request, $campaign);

        return $this->form($campaign, $campaign->currency);
    }

    public function update(Request $request, RadioCampaign $campaign): RedirectResponse
    {
        $this->authorizeEdit($request, $campaign);
        $this->fill($request, $campaign);

        return redirect()->route('radio-ads.index')->with('status', __('Sent back to our radio team for review.'));
    }

    /** The recording: for its owner and staff always, for everyone while it is on air. */
    public function audio(Request $request, RadioCampaign $campaign): BinaryFileResponse
    {
        $user = $request->user();
        $allowed = $campaign->isOnAir() || ($user instanceof User && ($user->id === $campaign->user_id || $user->isAdminOrAbove()));
        abort_unless($allowed && $campaign->audio_path !== null && Storage::disk(RadioCampaign::DISK)->exists($campaign->audio_path), 404);

        return response()->file(Storage::disk(RadioCampaign::DISK)->path($campaign->audio_path), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /** The web player finished this ad. */
    public function played(RadioCampaign $campaign): Response
    {
        if ($campaign->isOnAir()) {
            RadioCampaign::query()->whereKey($campaign->id)->toBase()->increment('web_plays');
        }

        return response()->noContent();
    }

    private function form(RadioCampaign $campaign, string $currency): View
    {
        return view('radio::form', [
            'campaign' => $campaign,
            'currency' => $currency,
            'stations' => RadioStation::query()->where('is_active', true)->orderBy('sort')->get(),
        ]);
    }

    private function fill(Request $request, RadioCampaign $campaign): void
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'website' => ['nullable', 'url:https,http', 'max:300'],
            'radio_station_id' => ['nullable', Rule::exists('radio_stations', 'id')->where('is_active', true)],
            'package' => ['required', Rule::in(array_keys((array) config('funasia.billing.radio.packages')))],
            'weeks' => ['required', 'integer', 'between:1,12'],
            'starts_on' => ['required', 'date', 'after:today', 'before:+6 months'],
            'voice' => ['required', Rule::in(['upload', 'studio'])],
            'audio' => [Rule::requiredIf($request->input('voice') === 'upload' && $campaign->audio_path === null), 'nullable', 'file', 'extensions:mp3,wav,m4a', 'mimetypes:audio/mpeg,audio/wav,audio/x-wav,audio/mp4,audio/x-m4a,video/mp4', 'max:'.(int) config('funasia.billing.radio.max_upload_kb')],
            'script' => ['required_if:voice,studio', 'nullable', 'string', 'max:1500'],
            'rights' => ['accepted'],
        ], ['rights.accepted' => __('Please confirm that you may use the voice, music and claims in this ad.')]);

        $starts = Date::parse($data['starts_on'])->startOfDay();
        $old = $campaign->audio_path;
        unset($data['audio'], $data['rights']);
        $campaign->fill([
            ...$data,
            'radio_station_id' => $data['radio_station_id'] ?? null,
            'starts_on' => $starts,
            'ends_on' => $starts->copy()->addWeeks((int) $data['weeks'])->subDay(),
            'spots_per_week' => (int) config("funasia.billing.radio.packages.{$data['package']}.spots"),
            'amount_cents' => RadioDesk::price($data['package'], (int) $data['weeks'], $data['voice'], $campaign->currency),
            'status' => RadioCampaign::REVIEW,
        ]);
        if ($request->hasFile('audio')) {
            $campaign->audio_path = $request->file('audio')->store('radio-ads', RadioCampaign::DISK) ?: null;
            if ($old) {
                Storage::disk(RadioCampaign::DISK)->delete($old);
            }
        }
        $campaign->save();
    }

    private function authorizeEdit(Request $request, RadioCampaign $campaign): void
    {
        abort_unless($campaign->user_id === $request->user()?->id, 404);
        abort_unless($campaign->canBeEdited(), 403);
    }

    private static function currency(VisitorLocation $location): string
    {
        return $location->city()?->countryCode === 'CA' ? 'CAD' : 'USD';
    }
}
