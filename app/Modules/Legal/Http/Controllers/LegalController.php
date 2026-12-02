<?php

namespace App\Modules\Legal\Http\Controllers;

use App\Modules\Legal\Models\CopyrightNotice;
use App\Modules\Legal\Support\Document;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class LegalController
{
    private const PAGES = [
        'terms' => 'Terms of use',
        'privacy' => 'Privacy policy',
        'community-guidelines' => 'Community guidelines',
        'copyright' => 'Copyright',
    ];

    public function show(Request $request): View
    {
        $name = (string) $request->route()?->getName();
        $page = substr($name, strlen('legal.'));

        return view('legal::page', [
            'page' => $page,
            'title' => __(self::PAGES[$page]),
            'document' => Document::load($page),
            'pages' => self::PAGES,
        ]);
    }

    /** DMCA notice (17 U.S.C. § 512(c)(3)). */
    public function storeCopyright(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:300'],
            'work' => ['required', 'string', 'min:10', 'max:1000'],
            'urls' => ['required', 'string', 'max:5000', 'regex:/funasia|localhost|127\.0\.0\.1|https?:\/\//i'],
            'good_faith' => ['accepted'],
            'accurate' => ['accepted'],
            'signature' => ['required', 'string', 'max:120'],
        ], [
            'good_faith.accepted' => __('Please confirm the good-faith statement.'),
            'accurate.accepted' => __('Please confirm the accuracy statement.'),
        ]);

        CopyrightNotice::query()->create([
            ...Arr::except($data, ['good_faith', 'accurate']),
            'ip' => $request->ip(),
        ]);

        return back()->with('status', __('Thanks. We received your notice and will act on it within one business day.'));
    }
}
