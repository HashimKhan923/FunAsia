<?php

namespace App\Modules\Sponsors\Http\Controllers;

use App\Modules\Sponsors\Models\Placement;
use Illuminate\Http\RedirectResponse;

/** /go/{placement}: counts the click, then sends the visitor to the advertiser. */
class GoController
{
    public function __invoke(Placement $placement): RedirectResponse
    {
        abort_unless($placement->is_active, 404);
        $placement->increment('clicks');

        return redirect()->away($placement->url);
    }
}
