<?php

namespace App\Modules\Legal\Livewire;

use App\Models\User;
use App\Support\Privacy\PersonalData;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Settings → Privacy: download my data, email consent, deletion (research doc: privacy centre). */
#[Title('Privacy settings')]
class PrivacySettings extends Component
{
    public bool $marketing = false;

    public function mount(): void
    {
        $this->marketing = $this->user()->marketing_opt_in_at !== null;
    }

    /** CASL: express consent, recorded with the time it was given; withdrawn just as easily. */
    public function updatedMarketing(bool $value): void
    {
        $this->user()->forceFill(['marketing_opt_in_at' => $value ? now() : null])->save();
        $this->dispatch('saved');
    }

    public function download(): ?StreamedResponse
    {
        $user = $this->user();
        $key = "privacy-export:{$user->id}";
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('download', __('You can download your data 5 times an hour.'));

            return null;
        }
        RateLimiter::hit($key, 3600);

        $json = json_encode(PersonalData::export($user), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return response()->streamDownload(fn () => print ($json), 'funasia-my-data-'.now()->format('Y-m-d').'.json', ['Content-Type' => 'application/json']);
    }

    public function render(): View
    {
        return view('legal::privacy-settings', ['user' => $this->user()]);
    }

    private function user(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
