<?php

namespace App\Modules\Trust\Actions;

use App\Models\User;
use App\Modules\Trust\Contracts\SmsSender;
use App\Modules\Trust\Models\PhoneVerification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Phone verification by SMS code (master plan, section 5: "phone verified" badge).
 * US and Canadian numbers only (both use +1).
 */
class VerifyPhone
{
    public const CODE_TTL_MINUTES = 10;

    public function __construct(private readonly SmsSender $sms) {}

    /**
     * "(214) 555-0147", "214.555.0147", "+1 214 555 0147" => "+12145550147"; null if not a valid +1 number.
     */
    public static function normalise(string $input): ?string
    {
        $digits = preg_replace('/\D+/', '', $input) ?? '';
        if (strlen($digits) === 11 && str_starts_with($digits, '1')) {
            $digits = substr($digits, 1);
        }

        // North American numbering plan: area code and exchange start with 2-9.
        return preg_match('/^[2-9]\d{2}[2-9]\d{6}$/', $digits) === 1 ? '+1'.$digits : null;
    }

    /**
     * @throws ValidationException
     */
    public function sendCode(User $user, string $phoneInput): string
    {
        $phone = self::normalise($phoneInput);
        if ($phone === null) {
            throw ValidationException::withMessages(['phone' => __('Enter a US or Canadian mobile number, e.g. (214) 555-0147.')]);
        }

        foreach (["phone-code:user:{$user->id}" => [3, 600], "phone-code:phone:{$phone}" => [3, 600], "phone-code:day:{$user->id}" => [10, 86400]] as $key => [$max, $decay]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw ValidationException::withMessages(['phone' => __('Too many codes requested. Try again in :minutes minutes.', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)])]);
            }
            RateLimiter::hit($key, $decay);
        }

        $code = (string) random_int(100000, 999999);

        PhoneVerification::query()->create([
            'user_id' => $user->id,
            'phone' => $phone,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
        ]);

        $this->sms->send($phone, __(':code is your FunAsia verification code. It expires in :minutes minutes. Never share it with anyone.', [
            'code' => $code,
            'minutes' => self::CODE_TTL_MINUTES,
        ]));

        return $phone;
    }

    /**
     * @throws ValidationException
     */
    public function confirm(User $user, string $code): void
    {
        $verification = PhoneVerification::query()
            ->where('user_id', $user->id)
            ->whereNull('verified_at')
            ->latest('id')
            ->first();

        if ($verification === null || ! $verification->isUsable()) {
            throw ValidationException::withMessages(['code' => __('This code has expired. Send a new one.')]);
        }

        $verification->increment('attempts');

        if (! Hash::check(preg_replace('/\D+/', '', $code) ?? '', $verification->code_hash)) {
            $left = PhoneVerification::MAX_ATTEMPTS - $verification->attempts;
            throw ValidationException::withMessages(['code' => $left > 0
                ? trans_choice('That code is not right. :count try left.|That code is not right. :count tries left.', $left)
                : __('Too many wrong codes. Send a new one.')]);
        }

        $verification->update(['verified_at' => now()]);
        $user->forceFill(['phone' => $verification->phone, 'phone_verified_at' => now()])->save();
    }
}
