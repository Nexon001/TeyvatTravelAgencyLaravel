<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Invoice;
use App\Support\BusinessDate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Keeps each booking's invoice in step with the booking's price, travellers and payment. */
class BookingInvoices
{
    /** Returns null while there is nothing to bill: no price yet, or the booking never became real. */
    public function sync(Booking $booking): ?Invoice
    {
        return DB::transaction(function () use ($booking): ?Invoice {
            $booking = Booking::query()->lockForUpdate()->find($booking->getKey());

            if ($booking === null || $booking->status === Booking::STATUS_UNVERIFIED) {
                return null;
            }

            $invoice = $booking->invoices()->oldest('id')->first();

            // A booking cancelled before it was ever billed does not get a bill afterwards.
            if ($booking->total_price === null || (! $invoice && $booking->status === Booking::STATUS_CANCELLED)) {
                return $invoice;
            }

            $invoice ??= $booking->invoices()->make([
                'invoice_number' => 'INV-'.Str::after($booking->reference, 'TTS-'),
                'issue_date' => BusinessDate::today()->toDateString(),
            ]);

            $invoice->fill([
                'due_date' => $this->dueDate($booking, $invoice->issue_date->toDateString()),
                'total_amount' => $booking->total_price,
                'status' => $booking->paid_at ? 'paid' : ($booking->status === Booking::STATUS_CANCELLED ? 'void' : 'unpaid'),
            ])->save();

            $invoice->items()->updateOrCreate([], [
                'description' => ($booking->itinerary_title ?? 'Custom route').', '.$booking->check_in.' to '.$booking->check_out,
                'quantity' => $booking->travelers,
                'unit_price' => $booking->unit_price,
                'subtotal' => $booking->total_price,
            ]);

            return $invoice->load('items');
        });
    }

    /** Payment is due a set number of days before check-in, but never before the invoice was issued. */
    private function dueDate(Booking $booking, string $issued): string
    {
        $due = BusinessDate::parse($booking->check_in)->subDays((int) config('booking.payment_due_days_before'))->toDateString();

        return max($due, $issued);
    }
}
