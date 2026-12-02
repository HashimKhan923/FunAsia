<?php

namespace App\Support\Sitemap;

/** One module's URLs for /sitemap.xml, registered with the container tag SitemapSource::TAG. */
interface SitemapSource
{
    public const TAG = 'sitemap.sources';

    /** @return iterable<array{loc: string, lastmod?: string|null}> */
    public function urls(): iterable;
}
