<?php

namespace App\Modules\Legal\Support;

use Illuminate\Support\Str;

/**
 * A legal page written in Markdown (app/Modules/Legal/content/{name}.md), with
 * :operator, :email and friends filled from config('funasia.legal').
 */
final class Document
{
    /** @return array{intro: string, sections: list<array{id: string, title: string, html: string}>} */
    public static function load(string $name): array
    {
        $markdown = (string) file_get_contents(dirname(__DIR__)."/content/{$name}.md");
        $legal = config('funasia.legal');
        $markdown = strtr($markdown, [
            ':operator' => e($legal['operator']),
            ':privacy_email' => e($legal['privacy_email']),
            ':officer' => e($legal['privacy_officer']),
            ':dmca_agent' => e($legal['dmca_agent']).'  ',
            ':dmca_address' => e($legal['dmca_address']).'  ',
            ':email' => e($legal['email']),
        ]);

        $chunks = preg_split('/^## /m', $markdown) ?: [];
        $render = fn (string $md) => Str::markdown(trim($md), ['html_input' => 'strip', 'allow_unsafe_links' => false]);

        $sections = [];
        foreach (array_slice($chunks, 1) as $chunk) {
            [$title, $body] = array_pad(explode("\n", $chunk, 2), 2, '');
            $sections[] = ['id' => Str::slug($title), 'title' => trim($title), 'html' => $render($body)];
        }

        return ['intro' => $render($chunks[0] ?? ''), 'sections' => $sections];
    }
}
