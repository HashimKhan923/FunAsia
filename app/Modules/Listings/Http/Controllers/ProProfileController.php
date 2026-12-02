<?php

namespace App\Modules\Listings\Http\Controllers;

use App\Models\User;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ProProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** /pro/{slug}: company, landlord and dealer pages; /pro-profile: the owner's editor. */
class ProProfileController
{
    public function show(string $slug): View
    {
        $profile = ProProfile::query()->with('user')->where('slug', $slug)->firstOrFail();
        abort_unless($profile->isPublic(), 404);

        return view('listings::pro.show', [
            'profile' => $profile,
            'listings' => Listing::query()->live()->with('coverPhoto')->where('user_id', $profile->user_id)->latest('published_at')->paginate(24),
        ]);
    }

    public function edit(Request $request): View
    {
        $user = $this->proUser($request);

        return view('listings::pro.edit', [
            'profile' => ProProfile::query()->firstOrNew(['user_id' => $user->id], ['name' => $user->name]),
            'plan' => $user->activeProPlan(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $this->proUser($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'about' => ['nullable', 'string', 'max:3000'],
            'website' => ['nullable', 'url:https,http', 'max:300'],
            'phone' => ['nullable', 'string', 'max:30'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $profile = ProProfile::query()->firstOrNew(['user_id' => $user->id]);
        if (! $profile->exists || $profile->name !== $data['name']) {
            $base = Str::limit(Str::slug($data['name']), 120, '') ?: 'business';
            $slug = $base;
            for ($i = 2; ProProfile::query()->where('slug', $slug)->whereKeyNot($profile->id)->exists(); $i++) {
                $slug = $base.'-'.$i;
            }
            $profile->slug = $slug;
        }
        if ($request->hasFile('logo')) {
            if ($profile->logo_path) {
                Storage::disk('public')->delete($profile->logo_path);
            }
            $profile->logo_path = $request->file('logo')->store('pro-logos', 'public') ?: null;
        }
        $profile->fill(Arr::except($data, ['logo']))->save();

        return redirect()->to($profile->url())->with('status', __('Saved.'));
    }

    private function proUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        abort_if($user->activeProPlan() === null, 403, __('Company, landlord and dealer pages come with a pro pack.'));

        return $user;
    }
}
