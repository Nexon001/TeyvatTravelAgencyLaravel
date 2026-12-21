<?php

namespace App\Http\Controllers;

use App\Http\Requests\RequestCancellationRequest;
use App\Mail\BookingDeskNoticeMail;
use App\Models\Booking;
use App\Services\BookingNotifier;
use App\Services\NationCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

/** A customer's own bookings, and the request to cancel one. */
class MyBookingsController extends Controller
{
    public function index(Request $request, NationCatalog $catalog): View
    {
        $bookings = $request->user()->bookings()
            ->with('demoPayment')
            // Show booking history, including cancellations. Unverified bookings are not yet confirmed.
            ->where('status', '!=', Booking::STATUS_UNVERIFIED)
            ->orderByDesc('check_in')
            ->orderByDesc('id')
            ->get();

        return view('my-bookings', [
            'bookings' => $bookings,
            'nationNames' => collect($catalog->slugs())->mapWithKeys(fn (string $slug) => [$slug => $catalog->name($slug)])->all(),
        ]);
    }

    public function requestCancellation(RequestCancellationRequest $request, Booking $booking): RedirectResponse
    {
        // A customer can only touch their own bookings. A 404 (not 403) does not reveal that the reference exists.
        abort_unless($booking->user_id !== null && (int) $booking->user_id === (int) $request->user()->id, 404);

        if ($booking->canCancelPendingDirectly() && $booking->cancelPendingByCustomer($request->validated('reason'))) {
            app(BookingNotifier::class)->tell($booking, 'customer_cancelled');

            return back()->with('my_bookings_status', 'Your pending booking was cancelled and its seats were released.');
        }

        if (! $booking->requestCancellation($request->validated('reason'))) {
            return back()->with('my_bookings_error', 'This booking can no longer be cancelled online. Please contact our desk.');
        }

        try {
            Mail::to(config('agency.desk_email'))->send(new BookingDeskNoticeMail($booking, 'Cancellation requested'));
        } catch (Throwable $e) {
            // The request is saved and shows in the Director's list; the heads-up email is a courtesy.
            report($e);
        }

        return back()->with('my_bookings_status', 'We sent your cancellation request to the Director. Your seats stay held until it is answered.');
    }
}
