<?php

namespace App\Modules\Guides\Support;

use Illuminate\Support\Str;

/**
 * Editorial guides written in Markdown in app/Modules/Guides/content/{locale}/{name}.md,
 * falling back to English. Each `## Heading` becomes a step with an anchor.
 */
final class Guide
{
    /** @return list<array{id: string, title: string, html: string}> */
    public static function sections(string $name): array
    {
        $markdown = self::source($name);
        if ($markdown === null) {
            return [];
        }

        $sections = [];
        foreach (preg_split('/^## /m', $markdown) ?: [] as $i => $chunk) {
            if ($i === 0 || trim($chunk) === '') {
                continue; // anything before the first heading is ignored
            }
            [$title, $body] = array_pad(explode("\n", $chunk, 2), 2, '');
            $sections[] = [
                'id' => Str::slug($title) ?: 'step-'.$i,
                'title' => trim($title),
                'html' => Str::markdown(trim($body), ['html_input' => 'strip', 'allow_unsafe_links' => false]),
            ];
        }

        return $sections;
    }

    private static function source(string $name): ?string
    {
        foreach (array_unique([app()->getLocale(), 'en']) as $locale) {
            $path = dirname(__DIR__)."/content/{$locale}/{$name}.md";
            if (is_file($path)) {
                return (string) file_get_contents($path);
            }
        }

        return null;
    }
}
