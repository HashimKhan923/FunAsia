<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Billing\Actions\Fulfil;
use App\Modules\Billing\Models\Purchase;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** POST /stripe/webhook. Signed by Stripe (Stripe-Signature header); CSRF-exempt. */
class StripeWebhookController
{
    private const TOLERANCE_SECONDS = 300;

    public function __invoke(Request $request, Fulfil $fulfil): Response
    {
        $payload = $request->getContent();
        if (! $this->signatureIsValid($payload, (string) $request->header('Stripe-Signature'))) {
            return response('Invalid signature', 400);
        }

        $event = json_decode($payload, true);
        $object = $event['data']['object'] ?? [];

        match ($event['type'] ?? '') {
            'checkout.session.completed' => $this->completed($object, $fulfil),
            'invoice.paid' => $this->invoicePaid($object, $fulfil),
            'customer.subscription.deleted' => isset($object['id']) ? $fulfil->ended((string) $object['id']) : null,
            default => null,
        };

        return response('ok');
    }

    /** @param array<string, mixed> $session */
    private function completed(array $session, Fulfil $fulfil): void
    {
        $purchase = Purchase::query()->find((int) ($session['metadata']['purchase_id'] ?? 0));
        if ($purchase === null || ($session['mode'] ?? '') === 'payment' && ($session['payment_status'] ?? '') !== 'paid') {
            return;
        }

        $fulfil->paid($purchase, isset($session['subscription']) ? (string) $session['subscription'] : null);
    }

    /**
     * Monthly renewals ("subscription_cycle"); the first invoice is handled by checkout.
     *
     * @param  array<string, mixed>  $invoice
     */
    private function invoicePaid(array $invoice, Fulfil $fulfil): void
    {
        $end = $invoice['lines']['data'][0]['period']['end'] ?? null;
        if (($invoice['billing_reason'] ?? '') !== 'subscription_cycle' || ! isset($invoice['subscription']) || ! is_numeric($end)) {
            return;
        }

        $fulfil->renewed((string) $invoice['subscription'], Carbon::createFromTimestamp((int) $end));
    }

    /** Stripe's scheme: HMAC-SHA256 of "{timestamp}.{payload}" with the endpoint secret. */
    private function signatureIsValid(string $payload, string $header): bool
    {
        $secret = (string) config('funasia.billing.stripe.webhook_secret');
        if ($secret === '' || $header === '') {
            return false;
        }

        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($key === 't') {
                $timestamp = (int) $value;
            } elseif ($key === 'v1') {
                $signatures[] = $value;
            }
        }
        if ($timestamp === null || abs(time() - $timestamp) > self::TOLERANCE_SECONDS) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);
        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }
}
