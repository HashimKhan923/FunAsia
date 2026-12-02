<?php

namespace App\Modules\Community\Services;

use App\Modules\Community\Models\Question;
use App\Support\Sitemap\SitemapSource;

/** Questions with at least one answer (unanswered ones are thin pages). */
class CommunitySitemap implements SitemapSource
{
    public function urls(): iterable
    {
        foreach (Question::query()->visible()->where('answers_count', '>', 0)->orderBy('id')->cursor() as $question) {
            yield ['loc' => $question->url(), 'lastmod' => $question->updated_at?->toAtomString()];
        }
    }
}
