<?php

namespace App\Modules\Listings\Http\Controllers;

use App\Models\User;
use App\Modules\Listings\Models\Listing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** "Save" (heart) on ads, and the Saved page. Owners see how many people saved their ad. */
class SavedListingController
{
    public function index(Request $request): View
    {
        $ids = DB::table('listing_saves')->where('user_id', $this->user($request)->id)->latest('created_at')->pluck('listing_id');

        return view('listings::saved', [
            'listings' => Listing::query()->live()->with('coverPhoto')->whereIn('id', $ids)->get()
                ->sortBy(fn (Listing $l) => $ids->search($l->id))->values(),
        ]);
    }

    public function toggle(Request $request, Listing $listing): JsonResponse|RedirectResponse
    {
        $user = $this->user($request);
        abort_unless($listing->status->isPublic(), 404);

        $key = ['listing_id' => $listing->id, 'user_id' => $user->id];
        $saved = DB::table('listing_saves')->where($key)->delete() === 0;
        if ($saved) {
            DB::table('listing_saves')->insert($key + ['created_at' => now()]);
        }

        return $request->expectsJson() ? response()->json(['saved' => $saved]) : back();
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
