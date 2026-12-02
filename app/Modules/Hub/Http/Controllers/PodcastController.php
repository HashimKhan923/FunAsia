<?php

namespace App\Modules\Hub\Http\Controllers;

use App\Modules\Hub\Models\Podcast;
use App\Modules\Hub\Models\PodcastEpisode;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PodcastController
{
    /** /podcasts?group=…: shows grouped as tabs, plus the newest episodes across them. */
    public function index(Request $request): View
    {
        $groups = config('funasia.podcasts.groups');
        $group = $request->validate(['group' => ['nullable', Rule::in(array_keys($groups))]])['group'] ?? null;

        $podcasts = Podcast::query()->visible()
            ->when($group, fn ($q, string $g) => $q->where('group', $g))
            ->orderBy('group')->orderBy('position')
            ->get();

        $latest = PodcastEpisode::query()->with('podcast')
            ->whereIn('podcast_id', $podcasts->modelKeys())
            ->latest('published_at')
            ->limit(8)
            ->get();

        return view('hub::podcasts.index', [
            'groups' => $groups,
            'group' => $group,
            'podcasts' => $podcasts->groupBy('group'),
            'latest' => $latest,
        ]);
    }

    /** /podcasts/{slug}: one show and its recent episodes. */
    public function show(Podcast $podcast): View
    {
        abort_if($podcast->is_hidden, 404);

        return view('hub::podcasts.show', [
            'podcast' => $podcast,
            'episodes' => $podcast->episodes()->limit(30)->get(),
        ]);
    }
}
