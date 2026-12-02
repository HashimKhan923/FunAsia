<?php

namespace App\Modules\Trust\Livewire;

use App\Models\User;
use App\Modules\Trust\Actions\VerifyPhone;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Settings → Phone: verify a mobile number for the "Phone verified" badge.
 */
#[Title('Phone settings')]
class PhoneSettings extends Component
{
    public string $phone = '';

    public string $code = '';

    /** The number a code was just sent to, in E.164. */
    public ?string $pendingPhone = null;

    public function sendCode(VerifyPhone $verify): void
    {
        $this->validate(['phone' => ['required', 'string', 'max:25']], [], ['phone' => __('phone number')]);

        $this->pendingPhone = $verify->sendCode($this->user(), $this->phone);
        $this->reset('code');
    }

    public function confirm(VerifyPhone $verify): void
    {
        $this->validate(['code' => ['required', 'string', 'max:10']], [], ['code' => __('code')]);

        $verify->confirm($this->user(), $this->code);

        $this->reset('code', 'phone', 'pendingPhone');
        $this->dispatch('phone-verified');
    }

    public function changeNumber(): void
    {
        $this->reset('code', 'pendingPhone');
    }

    public function render(): View
    {
        return view('trust::phone-settings', ['user' => $this->user()]);
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
