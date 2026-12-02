<?php

namespace App\Modules\Trust\Enums;

enum ReportReason: string
{
    case Scam = 'scam';
    case Prohibited = 'prohibited';
    case Discriminatory = 'discriminatory';
    case Spam = 'spam';
    case Offensive = 'offensive';
    case Harassment = 'harassment';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Scam => __('Scam or fraud'),
            self::Prohibited => __('Prohibited item or service'),
            self::Discriminatory => __('Discriminatory'),
            self::Spam => __('Spam or duplicate'),
            self::Offensive => __('Offensive content'),
            self::Harassment => __('Harassment or threats'),
            self::Other => __('Something else'),
        };
    }

    /** Scams and harassment go to the top of the queue. */
    public function isUrgent(): bool
    {
        return in_array($this, [self::Scam, self::Harassment, self::Prohibited], true);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
