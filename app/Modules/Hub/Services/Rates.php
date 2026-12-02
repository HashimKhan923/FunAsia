<?php

namespace App\Modules\Hub\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Reference exchange rates and the gold price.
 *
 * Source: fawazahmed0/exchange-api, CC0, no key, updated daily; it also carries gold (XAU).
 * These are reference rates, not quotes: banks and transfer services add a margin.
 */
class Rates
{
    /** Shown against the US or Canadian dollar (whichever is not the base). */
    public const CURRENCIES = [
        'USD' => 'US dollar', 'CAD' => 'Canadian dollar', 'EUR' => 'Euro', 'GBP' => 'British pound',
        'MXN' => 'Mexican peso', 'JPY' => 'Japanese yen', 'CNY' => 'Chinese yuan',
    ];

    public const GRAMS_PER_TROY_OUNCE = 31.1034768;

    private const SOURCES = [
        'https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@latest/v1/currencies/%s.json',
        'https://latest.currency-api.pages.dev/v1/currencies/%s.json', // the provider's documented fallback
    ];

    /**
     * @return array{base: string, date: string, rates: array<string, float>, gold_per_ounce: float|null, gold_per_gram: float|null}|null
     */
    public function for(string $base): ?array
    {
        $base = strtolower($base) === 'cad' ? 'cad' : 'usd';

        return Cache::remember("hub.rates.{$base}", now()->addHour(), function () use ($base) {
            foreach (self::SOURCES as $source) {
                try {
                    $json = Http::timeout(10)->get(sprintf($source, $base))->throw()->json();
                    $table = $json[$base] ?? null;
                    if (! is_array($table)) {
                        continue;
                    }

                    $rates = [];
                    foreach (array_keys(self::CURRENCIES) as $code) {
                        if ($code !== strtoupper($base) && is_numeric($table[strtolower($code)] ?? null)) {
                            $rates[$code] = (float) $table[strtolower($code)];
                        }
                    }

                    // XAU is ounces of gold per 1 unit of the base currency.
                    $xau = is_numeric($table['xau'] ?? null) && (float) $table['xau'] > 0 ? (float) $table['xau'] : null;
                    $perOunce = $xau !== null ? 1 / $xau : null;

                    return [
                        'base' => strtoupper($base),
                        'date' => (string) ($json['date'] ?? now()->toDateString()),
                        'rates' => $rates,
                        'gold_per_ounce' => $perOunce,
                        'gold_per_gram' => $perOunce !== null ? $perOunce / self::GRAMS_PER_TROY_OUNCE : null,
                    ];
                } catch (Throwable) {
                    continue;
                }
            }

            return null;
        });
    }
}
