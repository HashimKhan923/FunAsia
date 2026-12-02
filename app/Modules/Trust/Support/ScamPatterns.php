<?php

namespace App\Modules\Trust\Support;

use App\Modules\Trust\Enums\ScamSignal;

/**
 * Pattern checks shared by the ad pre-screen and the chat scam shield.
 * Pure text matching, no database: safe to use from any module.
 */
final class ScamPatterns
{
    private const PAYMENT = 'zelle|cash\s*app|venmo|paypal\s+friends|western\s+union|money\s*gram|gift\s*cards?|wire\s+transfer|crypto|bitcoin|usdt';

    private const PRESSURE = 'before|first|advance|upfront|deposit|hold|reserve';

    /** @var array<string, list<string>> */
    private const PATTERNS = [
        'pay_before_viewing' => [
            '/\b(?:'.self::PAYMENT.')\b.{0,80}\b(?:'.self::PRESSURE.')\b/isu',
            '/\b(?:'.self::PRESSURE.')\b.{0,80}\b(?:'.self::PAYMENT.')\b/isu',
        ],
        'overpayment' => [
            '/\b(?:overpa(?:y|id)|send\s+(?:back|the\s+(?:rest|difference|extra))|refund\s+the\s+(?:difference|extra))\b/iu',
        ],
        'abroad' => [
            '/\b(?:i\s+am|i\'m|we\s+are|we\'re)\s+(?:currently\s+)?(?:out\s+of\s+(?:the\s+)?(?:country|state|town)|abroad|overseas)\b/iu',
            '/\bmail\s+(?:you\s+)?the\s+keys\b/iu',
        ],
        'off_platform' => [
            '/\b(?:whats\s*app|telegram|signal\s+app|wechat)\b/iu',
        ],
        'contact_shared' => [
            '/(?:\+?1[\s.-]?)?\(?\b[2-9]\d{2}\)?[\s.-]?\d{3}[\s.-]?\d{4}\b/u',
            '/\b[\w.+-]+@[\w-]+\.[\w.]+\b/u',
        ],
    ];

    /**
     * @return list<ScamSignal> serious signals first
     */
    public static function detect(string $text): array
    {
        $found = [];

        foreach (self::PATTERNS as $code => $patterns) {
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $text) === 1) {
                    $found[] = ScamSignal::from($code);

                    break;
                }
            }
        }

        usort($found, fn (ScamSignal $a, ScamSignal $b) => (int) $b->isSerious() <=> (int) $a->isSerious());

        return $found;
    }
}
