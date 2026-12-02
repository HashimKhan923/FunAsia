<?php

namespace App\Http\Controllers;

use App\Support\Sitemap\SitemapSource;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/** /sitemap.xml for search engines, cached for an hour. */
class SitemapController
{
    /** The sitemap protocol allows 50,000 URLs per file. */
    private const MAX = 50000;

    public function __invoke(): Response
    {
        $xml = Cache::remember('sitemap.xml', now()->addHour(), function () {
            $static = ['home', 'businesses.index', 'community.events', 'community.festivals', 'ask.index', 'hub.news', 'hub.money',
                'hub.radio', 'hub.podcasts', 'guides.settle-in', 'guides.students', 'guides.travel', 'billing.pricing',
                'legal.terms', 'legal.privacy', 'legal.community-guidelines', 'legal.copyright'];

            $urls = array_map(fn (string $name) => ['loc' => route($name)], $static);

            /** @var iterable<SitemapSource> $sources */
            $sources = app()->tagged(SitemapSource::TAG);
            foreach ($sources as $source) {
                foreach ($source->urls() as $url) {
                    $urls[] = $url;
                    if (count($urls) >= self::MAX) {
                        break 2;
                    }
                }
            }

            $out = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
            foreach ($urls as $url) {
                $out .= '<url><loc>'.e($url['loc']).'</loc>'.(! empty($url['lastmod']) ? '<lastmod>'.e($url['lastmod']).'</lastmod>' : '')."</url>\n";
            }

            return $out.'</urlset>';
        });

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}
