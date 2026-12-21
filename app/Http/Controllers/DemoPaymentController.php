<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\BookingPaymentController;
use App\Models\Booking;
use App\Services\PayMongoPayments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** A local presentation checkout. No payment provider or card details are involved. */
class DemoPaymentController extends Controller
{
    public function showCheckout(Booking $booking): View
    {
        return view('payment-checkout', ['booking' => $booking]);
    }

    public function checkout(Request $request, Booking $booking, BookingPaymentController $payments, PayMongoPayments $payMongo): RedirectResponse
    {
        $data = $request->validate(['provider' => ['required', Rule::in(['demo', 'paymongo'])]]);

        return $data['provider'] === 'demo'
            ? $this->store($request, $booking)
            : $payments->create($booking, $payMongo);
    }

    private function checkAccess(Request $request, Booking $booking): void
    {
        abort_unless(config('booking.demo_payments'), 404);
        if ($request->routeIs('admin.*')) {
            // The admin route group already restricts access to administrators.
            return;
        }
        abort_unless($booking->user_id !== null && (int) $booking->user_id === (int) $request->user()->id, 404);
    }

    public function show(Request $request, Booking $booking): View
    {
        $this->checkAccess($request, $booking);
        $admin = $request->routeIs('admin.*');

        return view('demo-payment', [
            'booking' => $booking,
            'admin' => $admin,
            'submitUrl' => route($admin ? 'admin.bookings.demo-payment.store' : 'my-bookings.demo-payment.store', $booking),
        ]);
    }

    public function store(Request $request, Booking $booking): RedirectResponse
    {
        $this->checkAccess($request, $booking);
        $data = $request->validate([
            'method' => ['required', Rule::in(['visa', 'mastercard', 'gcash'])],
            'outcome' => ['required', Rule::in(['success', 'declined'])],
        ]);

        $recorded = DB::transaction(function () use ($booking, $data): bool {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            if (! $booking->canStartDemoPayment()) {
                return false;
            }
            $success = $data['outcome'] === 'success';
            $booking->payments()->create([
                'reference_no' => 'DEMO-'.Str::ulid(),
                'amount' => $booking->total_price,
                'payment_date' => now(),
                'payment_status' => $success ? 'simulated' : 'demo_failed',
                'payment_method' => $data['method'],
                'mode' => 'demo',
            ]);
            $booking->record($success ? 'demo_payment_simulated' : 'demo_payment_declined', null, strtoupper($data['method']));

            return true;
        });

        if (! $recorded) {
            return back()->with('demo_status', 'This booking is not available for a demo payment.');
        }
        if ($data['outcome'] === 'declined') {
            return back()->with('demo_status', 'Demo payment declined. You can try again.');
        }
        if ($request->routeIs('admin.*')) {
            return redirect()->route('admin.bookings.show', $booking)
                ->with('admin_status', 'Demo payment successful. No real money was charged.');
        }

        return redirect(route('my-bookings').'#booking-'.$booking->reference)
            ->with('my_bookings_status', 'Demo payment successful. No real money was charged.');
    }
}
