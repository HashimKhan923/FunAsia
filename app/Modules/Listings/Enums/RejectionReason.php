<?php

namespace App\Modules\Listings\Enums;

/**
 * Why a moderator took an ad down. The owner sees ownerMessage().
 */
enum RejectionReason: string
{
    case Discriminatory = 'discriminatory';
    case Scam = 'scam';
    case Prohibited = 'prohibited';
    case Duplicate = 'duplicate';
    case WrongCategory = 'wrong_category';
    case Incomplete = 'incomplete';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Discriminatory => __('Discriminatory wording'),
            self::Scam => __('Suspected scam'),
            self::Prohibited => __('Prohibited item or service'),
            self::Duplicate => __('Duplicate ad'),
            self::WrongCategory => __('Wrong category'),
            self::Incomplete => __('Missing or unclear details'),
            self::Other => __('Other'),
        };
    }

    public function ownerMessage(): string
    {
        return match ($this) {
            self::Discriminatory => __('Ads cannot state a preference for or against people based on race, national origin, religion, family status or citizenship. Shared rooms may state a gender preference for roommates.'),
            self::Scam => __('The ad matched patterns we see in scams, such as asking for payment before a viewing.'),
            self::Prohibited => __('This item or service is not allowed on FunAsia.'),
            self::Duplicate => __('You already have a similar ad. Please keep one ad per item.'),
            self::WrongCategory => __('Please post this ad again in the right category so people can find it.'),
            self::Incomplete => __('The ad was missing details people need. Please post it again with a clear description.'),
            self::Other => __('The ad did not meet our posting rules.'),
        };
    }

    /** @return array<string, string> value => label, for select inputs */
    public static function options(): array
    {
        return array_column(array_map(fn (self $r) => ['v' => $r->value, 'l' => $r->label()], self::cases()), 'l', 'v');
    }
}
