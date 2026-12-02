<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * The visitor's interface language: their choice (session + cookie), else the best
 * match from the browser's Accept-Language, else English.
 */
final class Locale
{
    public const COOKIE = 'fa_locale';

    /** @return array<string, array{name: string, native: string, rtl?: bool}> */
    public static function all(): array
    {
        return config('funasia.locales');
    }

    public static function isSupported(?string $code): bool
    {
        return is_string($code) && isset(self::all()[$code]);
    }

    public static function isRtl(?string $code = null): bool
    {
        return (bool) (self::all()[$code ?? app()->getLocale()]['rtl'] ?? false);
    }

    public static function resolve(Request $request): string
    {
        $chosen = ($request->hasSession() ? $request->session()->get(self::COOKIE) : null) ?? $request->cookie(self::COOKIE);
        if (self::isSupported($chosen)) {
            return $chosen;
        }

        foreach ($request->getLanguages() as $language) {
            $code = strtolower(substr($language, 0, 2));
            if (self::isSupported($code)) {
                return $code;
            }
        }

        return 'en';
    }

    public static function remember(Request $request, string $code): void
    {
        if ($request->hasSession()) {
            $request->session()->put(self::COOKIE, $code);
        }
        Cookie::queue(self::COOKIE, $code, 60 * 24 * 365);
    }
}
