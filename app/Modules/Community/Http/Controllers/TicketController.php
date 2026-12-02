<?php

namespace App\Modules\Community\Http\Controllers;

use App\Models\User;
use App\Modules\Billing\Contracts\Payouts;
use App\Modules\Community\Contracts\Tickets;
use App\Modules\Community\Models\Ticket;
use App\Modules\Community\Models\TicketOrder;
use App\Modules\Community\Models\TicketType;
use App\Modules\Listings\Contracts\ListingDirectory;
use App\Modules\Listings\Data\ListingSummary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Event ticketing (earning strategy, step 4). Organisers add ticket types to their
 * event ads; paid tickets go through Stripe Connect so the money reaches the
 * organiser directly and FunAsia keeps a small buyer fee. QR codes for check-in.
 */
class TicketController
{
    /** /tickets/organiser: payouts status, ticket types per event, and check-in. */
    public function organiser(Request $request, Payouts $payouts, ListingDirectory $listings): View
    {
        $user = $this->user($request);
        $types = TicketType::query()->where('organiser_id', $user->id)->latest()->get();
        $events = $listings->summaries(array_values(array_unique($types->map(fn (TicketType $t) => $t->listing_id)->all())));

        $selected = null;
        if ($request->filled('listing')) {
            $selected = $this->ownEvent($listings, (int) $request->query('listing'), $user);
            $events[$selected->id] = $selected;
        }

        return view('community::tickets.organiser', [
            'ready' => $payouts->isReady($user->id),
            'connectUrl' => $payouts->onboardingUrl(),
            'groups' => $types->groupBy('listing_id'),
            'events' => $events,
            'selected' => $selected,
        ]);
    }

    /** POST /tickets/types: add a ticket type to one of my event ads. */
    public function storeType(Request $request, Payouts $payouts, ListingDirectory $listings): RedirectResponse
    {
        $user = $this->user($request);
        $data = $request->validate([
            'listing_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:60'],
            'price' => ['required', 'numeric', 'min:0', 'max:5000'],
            'quantity' => ['required', 'integer', 'min:1', 'max:20000'],
        ]);
        $event = $this->ownEvent($listings, (int) $data['listing_id'], $user);
        $cents = (int) round((float) $data['price'] * 100);

        if ($cents > 0 && ! $payouts->isReady($user->id)) {
            return back()->withInput()->with('status', __('Set up payouts first to sell paid tickets. Free tickets work straight away.'));
        }

        TicketType::query()->create([
            'listing_id' => $event->id,
            'organiser_id' => $user->id,
            'name' => $data['name'],
            'price_cents' => $cents,
            'currency' => in_array($event->currency, ['USD', 'CAD'], true) ? $event->currency : 'USD',
            'quantity' => (int) $data['quantity'],
        ]);

        return redirect()->route('tickets.organiser')->with('status', __('Tickets are on sale on your event page.'));
    }

    /** POST /tickets/types/{type}/toggle: pause or resume sales. */
    public function toggleType(Request $request, TicketType $type): RedirectResponse
    {
        abort_unless($type->organiser_id === $this->user($request)->id, 403);
        $type->update(['is_active' => ! $type->is_active]);

        return back()->with('status', $type->is_active ? __('Sales resumed.') : __('Sales paused.'));
    }

    /** /tickets/types/{type}/attendees: who bought, and who is checked in. */
    public function attendees(Request $request, TicketType $type): View
    {
        abort_unless($type->organiser_id === $this->user($request)->id, 403);

        return view('community::tickets.attendees', [
            'type' => $type,
            'orders' => $type->orders()->where('status', 'paid')->with(['buyer', 'tickets'])->latest('paid_at')->get(),
        ]);
    }

    /** POST /tickets/order: hold tickets for the buyer. Free ones are issued at once. */
    public function order(Request $request, Tickets $tickets): RedirectResponse
    {
        $user = $this->user($request);
        $data = $request->validate([
            'ticket_type_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.(int) config('funasia.billing.tickets.max_per_order', 10)],
        ]);

        $order = DB::transaction(function () use ($data, $user) {
            $type = TicketType::query()->lockForUpdate()->find((int) $data['ticket_type_id']);
            if ($type === null || ! $type->is_active || $type->remaining() < (int) $data['quantity']) {
                return null;
            }
            $quantity = (int) $data['quantity'];

            return TicketOrder::query()->create([
                'ticket_type_id' => $type->id,
                'buyer_id' => $user->id,
                'quantity' => $quantity,
                'subtotal_cents' => $type->price_cents * $quantity,
                'fee_cents' => $type->feeFor($quantity),
                'currency' => $type->currency,
            ]);
        });

        if ($order === null) {
            return back()->with('status', __('Sorry, there are not enough tickets left.'));
        }
        if ($order->subtotal_cents === 0) {
            $tickets->issue($order->id);

            return redirect()->route('tickets.mine')->with('status', __('You are in! Your tickets are below.'));
        }

        return redirect()->route('tickets.confirm', $order);
    }

    /** /tickets/order/{order}: the price breakdown before paying. */
    public function confirm(Request $request, TicketOrder $order, ListingDirectory $listings): View|RedirectResponse
    {
        abort_unless($order->buyer_id === $this->user($request)->id, 404);
        if ($order->status === 'paid') {
            return redirect()->route('tickets.mine');
        }

        return view('community::tickets.confirm', [
            'order' => $order->load('ticketType'),
            'event' => $listings->summary($order->ticketType->listing_id),
        ]);
    }

    /** /tickets: my tickets with QR codes. */
    public function mine(Request $request, ListingDirectory $listings): View
    {
        $orders = TicketOrder::query()
            ->where('buyer_id', $this->user($request)->id)
            ->where('status', 'paid')
            ->with(['ticketType', 'tickets'])
            ->latest('paid_at')
            ->get();

        return view('community::tickets.mine', [
            'orders' => $orders,
            'events' => $listings->summaries(array_values(array_unique($orders->map(fn (TicketOrder $o) => $o->ticketType->listing_id)->all()))),
        ]);
    }

    /** /tickets/check/{code}: what the organiser sees after scanning a QR code. */
    public function check(Request $request, string $code, ListingDirectory $listings): View
    {
        $ticket = $this->organiserTicket($request, $code);

        return view('community::tickets.check', [
            'ticket' => $ticket,
            'event' => $listings->summary($ticket->order->ticketType->listing_id),
        ]);
    }

    /** POST /tickets/check/{code}: let them in (once). */
    public function checkIn(Request $request, string $code): RedirectResponse
    {
        $ticket = $this->organiserTicket($request, $code);
        if ($ticket->checked_in_at !== null) {
            return back()->with('status', __('Already checked in at :time.', ['time' => $ticket->checked_in_at->format('g:i A')]));
        }
        $ticket->update(['checked_in_at' => now()]);

        return back()->with('status', __('Checked in. Enjoy the event!'));
    }

    /** POST /tickets/lookup: type a code instead of scanning. */
    public function lookup(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:16']]);

        return redirect()->route('tickets.check', strtoupper(trim($data['code'])));
    }

    private function organiserTicket(Request $request, string $code): Ticket
    {
        $ticket = Ticket::query()->where('code', strtoupper($code))->with('order.ticketType', 'order.buyer')->first();
        // Only the organiser may see or check in a ticket; for anyone else it does not exist.
        abort_if($ticket === null || $ticket->order->ticketType->organiser_id !== $this->user($request)->id, 404);

        return $ticket;
    }

    private function ownEvent(ListingDirectory $listings, int $listingId, User $user): ListingSummary
    {
        $event = $listings->summary($listingId);
        abort_if($event === null || $event->ownerId !== $user->id, 403);
        abort_unless($event->isLive && str_starts_with((string) $event->categoryPath, 'events'), 422, __('Tickets can only be sold for live event ads.'));

        return $event;
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
