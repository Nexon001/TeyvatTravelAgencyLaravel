<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InboxFilterRequest;
use App\Models\Booking;
use App\Services\BookingReport;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingExportController extends Controller
{
    public function __invoke(InboxFilterRequest $request, BookingReport $report): StreamedResponse
    {
        $bookings = $report->query($request->bookingFilters(), $request->paymentFilter());

        return response()->streamDownload(function () use ($bookings): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Reference', 'Traveller', 'Email', 'Nation', 'Itinerary', 'Check-in', 'Check-out', 'Travellers', 'Status', 'Total PHP', 'Payment status'], ',', '"', '');

            $bookings->lazyByIdDesc(500)->each(function (Booking $booking) use ($output): void {
                fputcsv($output, [
                    $booking->reference, $booking->name, $booking->email, $booking->nation,
                    $booking->itinerary_title ?? 'Custom route', $booking->check_in, $booking->check_out,
                    $booking->travelers, $booking->status, $booking->total_price,
                    $booking->paid_at ? 'Paid' : 'Unpaid',
                ], ',', '"', '');
            });
            fclose($output);
        }, 'bookings-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
