<?php

namespace App\Modules\Hub\Http\Controllers;

use App\Modules\Geo\Contracts\VisitorLocation;
use App\Modules\Hub\Models\NewsItem;
use App\Modules\Hub\Services\Radio;
use App\Modules\Hub\Services\Rates;
use App\Modules\Radio\Contracts\Stations;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class HubController
{
    /** /news and /news/{category} */
    public function news(?string $category = null): View
    {
        abort_if($category !== null && ! isset(NewsItem::CATEGORIES[$category]), 404);

        if ($category !== null) {
            $stories = NewsItem::query()->where('category', $category)->latest('published_at')->limit(48)->get();
        } else {
            // Front page: the newest few from every section, so one busy feed does not crowd out the rest.
            $stories = new Collection;
            foreach (array_keys(NewsItem::CATEGORIES) as $key) {
                $stories = $stories->merge(NewsItem::query()->where('category', $key)->latest('published_at')->limit($key === 'top' ? 8 : 4)->get());
            }
            $stories = $stories->unique('url_hash')->sortByDesc(fn (NewsItem $s) => $s->published_at->timestamp ?? 0)->values();
        }

        return view('hub::news', ['stories' => $stories, 'category' => $category, 'categories' => NewsItem::CATEGORIES]);
    }

    public function money(Rates $rates, VisitorLocation $location): View
    {
        $home = $location->city()?->currency() ?? 'USD';

        return view('hub::money', [
            'home' => $home,
            'usd' => $rates->for('USD'),
            'cad' => $rates->for('CAD'),
        ]);
    }

    public function radio(Radio $radio, Stations $desk): View
    {
        return view('hub::radio', ['stations' => $radio->stations(), 'presenters' => $desk->presenters(), 'shows' => $desk->today()]);
    }
}
