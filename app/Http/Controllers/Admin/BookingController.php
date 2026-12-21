<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DecisionNoteRequest;
use App\Http\Requests\Admin\RescheduleBookingRequest;
use App\Models\Booking;
use App\Models\Departure;
use App\Services\BookingNotifier;
use App\Services\NationCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** One booking: everything about it, and what the Director can do with it. */
class BookingController extends Controller
{
    public function __construct(private BookingNotifier $notifier) {}

    public function show(Booking $booking, NationCatalog $catalog): View
    {
        $booking->load(['events.user', 'user', 'departure.itinerary', 'demoPayment']);

        // Other departures of the same itinerary this booking could move to.
        $alternatives = collect();

        if ($booking->departure !== null && in_array($booking->status, [Booking::STATUS_PENDING, Booking::STATUS_CONFIRMED], true)) {
            $alternatives = Departure::query()
                ->where('itinerary_id', $booking->itinerary_id)
                ->upcoming()
                ->withSeatsTaken()
                ->orderBy('departure_date')
                ->get()
                ->each(fn (Departure $departure) => $departure->setRelation('itinerary', $booking->departure->itinerary))
                ->filter(fn (Departure $departure) => $departure->id !== $booking->departure_id && $departure->seatsLeft() >= $booking->travelers)
                ->values();
        }

        return view('admin.bookings.show', [
            'booking' => $booking,
            'alternatives' => $alternatives,
            'nationName' => ($booking->nation ? $catalog->name($booking->nation) : null) ?? 'Teyvat',
        ]);
    }

    public function confirm(Request $request, Booking $booking): RedirectResponse
    {
        if (! $booking->confirmByDirector($request->user())) {
            return $this->failed($booking, 'This booking is not waiting for confirmation.');
        }

        return $this->done($booking, 'Booking confirmed.', 'confirmed');
    }

    public function approveCancellation(DecisionNoteRequest $request, Booking $booking): RedirectResponse
    {
        $note = $request->validated('note');

        if (! $booking->approveCancellation($request->user(), $note)) {
            return $this->failed($booking, 'This booking has no cancellation request to approve.');
        }

        return $this->done($booking, 'Cancellation approved. The seats are free again.', 'cancellation_approved', $note);
    }

    public function declineCancellation(DecisionNoteRequest $request, Booking $booking): RedirectResponse
    {
        $note = $request->validated('note');

        if (! $booking->rejectCancellation($request->user(), $note)) {
            return $this->failed($booking, 'This booking has no cancellation request to decline.');
        }

        return $this->done($booking, 'Cancellation declined. The booking stays as it was.', 'cancellation_declined', $note);
    }

    public function cancel(DecisionNoteRequest $request, Booking $booking): RedirectResponse
    {
        $note = $request->validated('note');

        if (! $booking->cancelByDirector($request->user(), $note)) {
            return $this->failed($booking, 'This booking can no longer be cancelled.');
        }

        return $this->done($booking, 'Booking cancelled. The seats are free again.', 'cancelled', $note);
    }

    public function reschedule(RescheduleBookingRequest $request, Booking $booking): RedirectResponse
    {
        $target = Departure::query()->find($request->validated('departure_id'));

        if ($target === null) {
            return $this->failed($booking, 'That departure does not exist.');
        }

        $problem = $booking->moveToDeparture($target, $request->user(), $request->validated('note'));

        if ($problem !== null) {
            return $this->failed($booking, $problem);
        }

        return $this->done($booking, 'Booking moved to the new departure.', 'rescheduled', $request->validated('note'));
    }

    /** Tells the traveller by email and goes back to the booking. A failed email never undoes the decision. */
    private function done(Booking $booking, string $message, string $kind, ?string $note = null): RedirectResponse
    {
        $sent = $this->notifier->tell($booking, $kind, $note);

        return redirect()->route('admin.bookings.show', $booking)->with('admin_status', $message.($sent
            ? ' The traveller was emailed.'
            : ' The email to the traveller could not be sent, so please contact them yourself.'));
    }

    private function failed(Booking $booking, string $message): RedirectResponse
    {
        return redirect()->route('admin.bookings.show', $booking)->with('admin_error', $message);
    }
}
