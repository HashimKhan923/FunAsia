<?php

namespace App\Modules\Trust\Http\Controllers;

use App\Modules\Listings\Contracts\ListingDirectory;
use App\Modules\Trust\Contracts\ReportInbox;
use App\Modules\Trust\Enums\ReportReason;
use App\Modules\Trust\Enums\ReportSubject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportController
{
    /** "Report this ad" from an ad page. */
    public function storeListing(Request $request, int $listing, ListingDirectory $listings, ReportInbox $reports): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', Rule::enum(ReportReason::class)],
            'details' => ['nullable', 'string', 'max:2000'],
        ]);

        $summary = $listings->summary($listing);
        abort_if($summary === null, 404);
        abort_if($summary->ownerId === $request->user()?->id, 422, __('You cannot report your own ad.'));

        $reports->file(
            (int) $request->user()?->id,
            ReportSubject::Listing,
            $summary->id,
            $summary->ownerId,
            ReportReason::from($data['reason']),
            $data['details'] ?? null,
        );

        return back()->with('status', __('Thanks for reporting. Our team will review this ad within a few hours.'));
    }
}
