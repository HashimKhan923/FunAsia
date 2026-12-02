<?php

use App\Modules\Hub\Http\Controllers\HubController;
use App\Modules\Hub\Http\Controllers\PodcastController;
use App\Modules\Hub\Models\NewsItem;
use Illuminate\Support\Facades\Route;

Route::get('news/{category?}', [HubController::class, 'news'])
    ->where('category', implode('|', array_keys(NewsItem::CATEGORIES)))
    ->name('hub.news');

Route::get('money', [HubController::class, 'money'])->name('hub.money');
Route::get('radio', [HubController::class, 'radio'])->name('hub.radio');
Route::get('podcasts', [PodcastController::class, 'index'])->name('hub.podcasts');
Route::get('podcasts/{podcast:slug}', [PodcastController::class, 'show'])->name('hub.podcast');
