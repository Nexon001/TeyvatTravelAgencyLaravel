<?php

namespace App\Services;

use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** PayMongo-hosted checkout and on-demand payment reconciliation. */
class PayMongoPayments
{
    private const BASE = 'https://api.paymongo.com/v1';

    private function client()
    {
        $key = config('services.paymongo.key');
        if (! is_string($key) || $key === '') {
            throw new RuntimeException('PayMongo is not configured.');
        }

        return Http::withBasicAuth($key, '')->acceptJson()->timeout(15);
    }

    public function createLink(Booking $booking): void
    {
        DB::transaction(function () use ($booking) {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            if ($booking->status !== Booking::STATUS_CONFIRMED || ! $booking->total_price || $booking->total_price < 1) {
                throw new RuntimeException('Only confirmed bookings with a price can be paid.');
            }
            if ($booking->paid_at || $booking->paymongo_link_id || $booking->paymongo_checkout_id) {
                throw new RuntimeException('This booking already has a payment link.');
            }

            $amount = $booking->total_price * 100;
            if ($amount > 999999999) {
                throw new RuntimeException('The booking exceeds PayMongo’s payment link limit.');
            }

            $mode = config('services.paymongo.mode');
            $key = config('services.paymongo.key');
            if (! in_array($mode, ['test', 'live'], true) || ! is_string($key) || ! str_starts_with($key, 'sk_'.$mode.'_')) {
                throw new RuntimeException('Set a PayMongo secret key matching PAYMONGO_MODE.');
            }

            $session = $this->client()->post('https://api.paymongo.com/v2/checkout_sessions', [
                'data' => ['attributes' => [
                    'line_items' => [[
                        'name' => 'Teyvat booking '.$booking->reference,
                        'amount' => $amount,
                        'currency' => 'PHP',
                        'quantity' => 1,
                    ]],
                    'payment_method_types' => ['card', 'gcash'],
                    'success_url' => route('home'),
                    'cancel_url' => route('home'),
                    'reference_number' => $booking->reference,
                    'metadata' => ['booking_reference' => $booking->reference],
                ]],
            ])->throw()->json('data');

            $attributes = $session['attributes'] ?? [];
            if (! isset($session['id'], $attributes['checkout_url'], $attributes['livemode'])
                || (bool) $attributes['livemode'] !== ($mode === 'live')) {
                throw new RuntimeException('PayMongo returned an unexpected checkout. Check PayMongo before retrying.');
            }

            $booking->forceFill([
                'paymongo_checkout_id' => $session['id'],
                'paymongo_url' => $attributes['checkout_url'],
                'payment_mode' => $mode,
            ])->save();
        });
    }

    public function refresh(Booking $booking): bool
    {
        if (! $booking->paymongo_link_id && ! $booking->paymongo_checkout_id) {
            throw new RuntimeException('Generate a payment link first.');
        }

        if ($booking->paymongo_checkout_id) {
            $session = $this->client()->get(self::BASE.'/checkout_sessions/'.$booking->paymongo_checkout_id)
                ->throw()->json('data.attributes');
            $payments = $session['payments'] ?? null;
        } else {
            $payments = $this->client()->get(self::BASE.'/payment_links/'.$booking->paymongo_link_id.'/payments')
                ->throw()->json('data');
        }
        if (! is_array($payments)) {
            throw new RuntimeException('PayMongo returned an unexpected payment list.');
        }

        foreach ($payments as $payment) {
            $attributes = $payment['attributes'] ?? $payment;
            if (($attributes['status'] ?? '') !== 'paid') {
                continue;
            }
            $amount = (int) ($attributes['amount'] ?? 0);
            $id = $payment['id'] ?? null;
            if (! $id || ($attributes['currency'] ?? '') !== 'PHP' || $amount !== $booking->total_price * 100) {
                throw new RuntimeException('The paid amount does not match the booking. Review it in PayMongo.');
            }
            if (isset($attributes['livemode']) && (bool) $attributes['livemode'] !== ($booking->payment_mode === 'live')) {
                throw new RuntimeException('The payment mode does not match the booking.');
            }
            $time = $attributes['paid_at'] ?? null;
            $paidAt = is_numeric($time) ? Carbon::createFromTimestampUTC((int) $time)
                : ($time ? Carbon::parse($time)->utc() : now());

            $booking->forceFill(['payment_id' => $id, 'paid_amount' => $amount, 'paid_at' => $paidAt])->save();

            return true;
        }

        return $booking->paid_at !== null;
    }
}
