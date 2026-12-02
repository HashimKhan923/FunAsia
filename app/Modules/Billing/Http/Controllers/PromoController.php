<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Models\User;
use App\Modules\Billing\Models\PromoCode;
use App\Modules\Billing\Services\Wallet;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** "Listen and earn": codes read out on FunAsia radio unlock free credits. */
class PromoController
{
    public function show(Request $request): View
    {
        return view('billing::redeem', ['code' => strtoupper((string) $request->query('code', ''))]);
    }

    public function redeem(Request $request, Wallet $wallet): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $data = $request->validate(['code' => ['required', 'string', 'max:30']]);

        $result = DB::transaction(function () use ($data, $user, $wallet) {
            $promo = PromoCode::query()->where('code', strtoupper(trim($data['code'])))->lockForUpdate()->first();
            if ($promo === null || ! $promo->isRunning()) {
                return 'invalid';
            }
            try {
                $promo->redemptions()->create(['user_id' => $user->id]);
            } catch (UniqueConstraintViolationException) {
                return 'used';
            }
            $promo->increment('uses');
            $wallet->grant($user->id, $promo->product, $promo->quantity, 'promo', now()->addDays($promo->credit_days));

            return $promo;
        });

        if ($result === 'invalid' || $result === 'used') {
            return back()->withInput()->withErrors(['code' => $result === 'used'
                ? __('You have already used this code.')
                : __('That code is not valid, or it has ended.')]);
        }

        return redirect()->route('billing.index')->with('status', trans_choice(
            'Code accepted: :count free :product credit added.|Code accepted: :count free :product credits added.',
            $result->quantity,
            ['product' => strtolower(__((string) config("funasia.billing.boosts.{$result->product}.label", $result->product)))],
        ));
    }
}
