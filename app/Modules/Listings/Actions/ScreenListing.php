<?php

namespace App\Modules\Listings\Actions;

use App\Modules\Listings\Enums\ScreeningFlag;
use App\Modules\Listings\Models\Listing;
use App\Modules\Taxonomy\Enums\ListingType;
use App\Modules\Trust\Enums\ScamSignal;
use App\Modules\Trust\Support\ScamPatterns;

/**
 * Automatic pre-screen run when an ad is submitted for review (master plan, section 9).
 *
 * It only raises flags for a moderator. Patterns are deliberately broad: a false
 * flag costs a moderator a few seconds; a missed one can be a legal problem.
 */
class ScreenListing
{
    /** People groups that must not be preferred or excluded in housing and job ads. */
    private const GROUPS = 'indians?|desis?|hindus?|muslims?|sikhs?|christians?|jains?|pakistanis?|bangladeshis?|nepalis?|sri ?lankans?'
        .'|gujaratis?|punjabis?|telugus?|tamils?|bengalis?|marathis?|malayalis?|kannadigas?|south indians?|north indians?'
        .'|whites?|blacks?|asians?|hispanics?|latinos?|americans?|brahmins?|vegetarians? families';

    private const DISCRIMINATORY = [
        '/\b(?:only|just|strictly)\s+(?:for\s+)?(?:'.self::GROUPS.')\b/iu',
        '/\b(?:'.self::GROUPS.')\s+(?:only|preferred|prefered|wanted)\b/iu',
        '/\bno\s+(?:kids|children|families|couples|pregnant|'.self::GROUPS.')\b/iu',
        '/\b(?:green\s*card|gc|us\s+citizens?|citizens?)(?:\s+holders?)?\s+only\b/iu',
        '/\b(?:same\s+(?:caste|community|religion))\b/iu',
    ];

    private const PROHIBITED = [
        '/\b(?:escort|hook\s*up|dating|sugar\s+(?:daddy|baby)|body\s+rub|happy\s+ending|adult\s+massage)\b/iu',
        '/\b(?:weed|marijuana|thc|cbd\s+gumm|edibles|cocaine|pills\s+for\s+sale)\b/iu',
        '/\b(?:guns?|firearms?|pistol|rifle|ammo|ammunition)\b/iu',
    ];

    private const CONTACT = [
        '/(?:\+?1[\s.-]?)?\(?\b\d{3}\)?[\s.-]?\d{3}[\s.-]?\d{4}\b/u',   // US/Canada phone numbers
        '/\b[\w.+-]+@[\w-]+\.[\w.]+\b/u',                              // email addresses
    ];

    /**
     * @return list<ScreeningFlag> most severe first
     */
    public function handle(Listing $listing): array
    {
        $text = $listing->title."\n".$listing->description."\n".implode("\n", array_filter(
            array_map(fn ($value) => is_string($value) ? $value : null, $listing->details ?? []),
        ));

        $flags = [];

        if (in_array($listing->type, [ListingType::Housing, ListingType::Job], true) && $this->matches($text, self::DISCRIMINATORY)) {
            $flags[] = ScreeningFlag::Discriminatory;
        }
        // Shared with the chat scam shield, so ads and messages catch the same patterns.
        if (array_filter(ScamPatterns::detect($text), fn (ScamSignal $signal) => $signal->isSerious()) !== []) {
            $flags[] = ScreeningFlag::Scam;
        }
        if ($this->matches($text, self::PROHIBITED)) {
            $flags[] = ScreeningFlag::Prohibited;
        }
        if ($this->matches($text, self::CONTACT)) {
            $flags[] = ScreeningFlag::ContactInText;
        }
        if (in_array($listing->type, [ListingType::Goods, ListingType::Housing], true) && ! $listing->photos()->exists()) {
            $flags[] = ScreeningFlag::NoPhotos;
        }

        usort($flags, fn (ScreeningFlag $a, ScreeningFlag $b) => $b->severity() <=> $a->severity());

        return $flags;
    }

    /**
     * @param  list<string>  $patterns
     */
    private function matches(string $text, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text) === 1) {
                return true;
            }
        }

        return false;
    }
}
