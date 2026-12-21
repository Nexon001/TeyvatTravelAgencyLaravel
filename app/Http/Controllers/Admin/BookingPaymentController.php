<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingNotifier;
use App\Services\PayMongoPayments;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class BookingPaymentController extends Controller
{
    public function quote(Request $request, Booking $booking, BookingNotifier $notifier): RedirectResponse
    {
        $data = $request->validate(['unit_price' => ['required', 'integer', 'min:1', 'max:1000000']]);
        $quoted = DB::transaction(function () use ($booking, $data, $request): ?Booking {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            if (! $booking->is_custom || ! in_array($booking->status, [Booking::STATUS_PENDING, Booking::STATUS_CONFIRMED], true)
                || $booking->paid_at || $booking->paymongo_link_id || $booking->paymongo_checkout_id) {
                return null;
            }

            $booking->forceFill([
                'unit_price' => (int) $data['unit_price'],
                'total_price' => (int) $data['unit_price'] * $booking->travelers,
            ])->save();
            $booking->record('quote_updated', $request->user(), 'PHP '.number_format($booking->total_price));

            return $booking;
        });

        if (! $quoted) {
            return back()->with('admin_error', 'Only unpaid custom bookings without a checkout can be quoted.');
        }

        $notified = $notifier->tell($quoted, 'quote_ready');

        return back()->with($notified ? 'admin_status' : 'admin_error', $notified
            ? 'Quote saved and emailed to the traveller.'
            : 'Quote saved, but the email could not be sent.');
    }

    public function record(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'method' => ['required', Rule::in(Booking::MANUAL_PAYMENT_MODES)],
            'receipt' => ['required', 'string', 'max:180'],
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);

        $recorded = DB::transaction(function () use ($booking, $data, $request): bool {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            $paymentId = 'manual:'.$data['method'].':'.$data['receipt'];

            if ($booking->status !== Booking::STATUS_CONFIRMED || ! $booking->total_price
                || $booking->paid_at || $booking->paymongo_link_id || $booking->paymongo_checkout_id
                || Booking::query()->where('payment_id', $paymentId)->exists()) {
                return false;
            }

            $booking->forceFill([
                'payment_mode' => $data['method'],
                'payment_id' => $paymentId,
                'paid_amount' => $booking->total_price * 100,
                'paid_at' => Carbon::parse($data['paid_on'], config('agency.timezone'))->utc(),
            ])->save();
            $booking->record('payment_recorded', $request->user(), $data['method'].' receipt '.$data['receipt']);

            return true;
        });

        return back()->with($recorded ? 'admin_status' : 'admin_error', $recorded
            ? 'Full payment recorded.'
            : 'Payment could not be recorded. Check the booking status, checkout and receipt reference.');
    }

    public function create(Booking $booking, PayMongoPayments $payments): RedirectResponse
    {
        try {
            $payments->createLink($booking);
        } catch (RuntimeException $e) {
            return back()->with('admin_error', $e->getMessage());
        } catch (Throwable) {
            return back()->with('admin_error', 'Could not create the link. Check PayMongo before retrying.');
        }

        return back()->with('admin_status', 'PayMongo checkout link created.');
    }

    public function refresh(Booking $booking, PayMongoPayments $payments): RedirectResponse
    {
        try {
            $paid = $payments->refresh($booking);
        } catch (RuntimeException $e) {
            return back()->with('admin_error', $e->getMessage());
        } catch (Throwable) {
            return back()->with('admin_error', 'Could not refresh the payment from PayMongo.');
        }

        return back()->with('admin_status', $paid ? 'Payment recorded as paid.' : 'No paid transaction found yet.');
    }
}
