<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CancelDepartureRequest;
use App\Http\Requests\Admin\MoveTravelersRequest;
use App\Http\Requests\Admin\StoreDepartureRequest;
use App\Http\Requests\Admin\UpdateDepartureRequest;
use App\Models\Departure;
use App\Services\BookingNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Scheduling departures, and deciding what happens to a departure that has too few travellers. */
class DepartureController extends Controller
{
    public function __construct(private BookingNotifier $notifier) {}

    public function store(StoreDepartureRequest $request): RedirectResponse
    {
        $departure = Departure::query()->create([...$request->validated(), 'status' => Departure::STATUS_OPEN]);

        return redirect()->route('admin.dashboard', ['tab' => 'departures'])
            ->with('admin_status', 'Departure added: '.$departure->departs_on.'.');
    }

    public function show(Departure $departure): View
    {
        $departure->load('itinerary');

        $bookings = $departure->activeBookings();
        $travelers = (int) $bookings->sum('travelers');

        // Other open departures of the same itinerary with room for everyone on this one.
        $targets = Departure::query()
            ->where('itinerary_id', $departure->itinerary_id)
            ->where('id', '!=', $departure->id)
            ->upcoming()
            ->withSeatsTaken()
            ->orderBy('departure_date')
            ->get()
            ->each(fn (Departure $other) => $other->setRelation('itinerary', $departure->itinerary))
            ->filter(fn (Departure $other) => $other->seatsLeft() >= $travelers)
            ->values();

        return view('admin.departures.show', [
            'departure' => $departure,
            'bookings' => $bookings,
            'travelers' => $travelers,
            'targets' => $targets,
        ]);
    }

    public function update(UpdateDepartureRequest $request, Departure $departure): RedirectResponse
    {
        $departure->update($request->validated());

        return redirect()->route('admin.departures.show', $departure)->with('admin_status', 'Departure saved.');
    }

    /** Stops new bookings without touching the ones already made (the departure can be opened again). */
    public function close(Departure $departure): RedirectResponse
    {
        if ($departure->status !== Departure::STATUS_OPEN) {
            return redirect()->route('admin.departures.show', $departure)->with('admin_error', 'Only an open departure can be closed.');
        }

        $departure->update(['status' => Departure::STATUS_CLOSED]);

        return redirect()->route('admin.departures.show', $departure)->with('admin_status', 'Bookings closed for this departure.');
    }

    public function reopen(Departure $departure): RedirectResponse
    {
        if ($departure->status !== Departure::STATUS_CLOSED) {
            return redirect()->route('admin.departures.show', $departure)->with('admin_error', 'Only a closed departure can be opened again.');
        }

        $departure->update(['status' => Departure::STATUS_OPEN]);

        return redirect()->route('admin.departures.show', $departure)->with('admin_status', 'Bookings are open again.');
    }

    /** Cancels the departure and every booking on it, and emails the travellers. */
    public function cancel(CancelDepartureRequest $request, Departure $departure): RedirectResponse
    {
        if ($departure->status === Departure::STATUS_CANCELLED) {
            return redirect()->route('admin.departures.show', $departure)->with('admin_error', 'This departure is already cancelled.');
        }

        $note = $request->validated('note');
        $bookings = $departure->cancelWithBookings($request->user(), $note);

        $failed = $bookings->reject(fn ($booking) => $this->notifier->tell($booking, 'cancelled', trim('The departure was cancelled. '.$note)))->count();

        return redirect()->route('admin.departures.show', $departure)->with('admin_status', 'Departure cancelled'
            .($bookings->isEmpty() ? '.' : ', with '.$bookings->count().' '.($bookings->count() === 1 ? 'booking' : 'bookings').'.')
            .($failed > 0 ? ' '.$failed.' traveller emails could not be sent, so please contact them yourself.' : ($bookings->isEmpty() ? '' : ' The travellers were emailed.')));
    }

    /** Moves everyone on this departure to another one, and emails the travellers. */
    public function move(MoveTravelersRequest $request, Departure $departure): RedirectResponse
    {
        $target = Departure::query()->find($request->validated('target_id'));

        if ($target === null) {
            return redirect()->route('admin.departures.show', $departure)->with('admin_error', 'That departure does not exist.');
        }

        $note = $request->validated('note');
        $result = $departure->moveBookingsTo($target, $request->user(), $note);

        if (is_string($result)) {
            return redirect()->route('admin.departures.show', $departure)->with('admin_error', $result);
        }

        $failed = $result->reject(fn ($booking) => $this->notifier->tell($booking, 'rescheduled', $note))->count();

        return redirect()->route('admin.departures.show', $departure)->with('admin_status', 'Moved '.$result->count().' '.($result->count() === 1 ? 'booking' : 'bookings').' to '.$target->departs_on.'.'
            .($failed > 0 ? ' '.$failed.' traveller emails could not be sent, so please contact them yourself.' : ' The travellers were emailed.'));
    }
}
