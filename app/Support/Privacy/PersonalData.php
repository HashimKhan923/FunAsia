<?php

namespace App\Support\Privacy;

use App\Models\User;

/** Collects every module's PersonalDataSource into one export. */
final class PersonalData
{
    public const TAG = 'privacy.personal-data';

    /** @return array<string, mixed> */
    public static function export(User $user): array
    {
        $data = [
            'exported_at' => now()->toIso8601String(),
            'account' => [
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'phone' => $user->phone,
                'phone_verified_at' => $user->phone_verified_at?->toIso8601String(),
                'marketing_emails_since' => $user->marketing_opt_in_at?->toIso8601String(),
                'created_at' => $user->created_at?->toIso8601String(),
            ],
        ];

        /** @var iterable<PersonalDataSource> $sources */
        $sources = app()->tagged(self::TAG);
        foreach ($sources as $source) {
            $data[$source->section()] = $source->export($user);
        }

        return $data;
    }
}
