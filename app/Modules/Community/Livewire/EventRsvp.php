<?php

namespace App\Modules\Community\Livewire;

use App\Modules\Community\Models\EventRsvp as Rsvp;
use App\Modules\Listings\Contracts\ListingDirectory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * "Going" / "Interested" buttons on an event ad (<livewire:community.event-rsvp :listing-id="…" />).
 *
 * @property-read array{going: int, interested: int} $counts
 * @property-read ?Rsvp $mine
 */
class EventRsvp extends Component
{
    #[Locked]
    public int $listingId;

    public int $guests = 0;

    public function mount(int $listingId): void
    {
        $this->listingId = $listingId;
        $this->guests = (int) ($this->mine->guests ?? 0);
    }

    /** @return array{going: int, interested: int} */
    #[Computed]
    public function counts(): array
    {
        $rows = Rsvp::query()->where('listing_id', $this->listingId)
            ->selectRaw('status, COUNT(*) AS people, SUM(guests) AS extra')
            ->groupBy('status')->get()->keyBy('status');

        return [
            'going' => (int) ($rows[Rsvp::GOING]->people ?? 0) + (int) ($rows[Rsvp::GOING]->extra ?? 0),
            'interested' => (int) ($rows[Rsvp::INTERESTED]->people ?? 0),
        ];
    }

    #[Computed]
    public function mine(): ?Rsvp
    {
        $id = Auth::id();

        return $id === null ? null : Rsvp::query()->where('listing_id', $this->listingId)->where('user_id', $id)->first();
    }

    public function respond(string $status): mixed
    {
        if (! Auth::check()) {
            return $this->redirectRoute('login', navigate: false);
        }
        abort_unless(in_array($status, [Rsvp::GOING, Rsvp::INTERESTED], true), 422);

        $summary = app(ListingDirectory::class)->summary($this->listingId);
        abort_if($summary === null || ! $summary->isLive, 404);

        if ($this->mine?->status === $status) {
            $this->mine->delete(); // tapping the active button again undoes it
            $this->guests = 0;
        } else {
            Rsvp::query()->updateOrCreate(
                ['listing_id' => $this->listingId, 'user_id' => Auth::id()],
                ['status' => $status, 'guests' => $status === Rsvp::GOING ? max(0, min(9, $this->guests)) : 0],
            );
        }

        unset($this->mine, $this->counts);

        return null;
    }

    public function updatedGuests(): void
    {
        $this->guests = max(0, min(9, $this->guests));
        if ($this->mine?->status === Rsvp::GOING) {
            $this->mine->update(['guests' => $this->guests]);
            unset($this->counts);
        }
    }

    public function render(): View
    {
        return view('community::livewire.event-rsvp');
    }
}
