<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class BookingQueueController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:pending,confirmed,cancelled'],
        ]);

        $rows = collect(DB::select('CALL sp_booking_search(?, ?)', [$filters['q'] ?? '', $filters['status'] ?? '']));
        $page = LengthAwarePaginator::resolveCurrentPage();
        $bookings = new LengthAwarePaginator($rows->forPage($page, 15), $rows->count(), 15, $page,
            ['path' => $request->url(), 'query' => $request->query()]);

        $k = DB::select('CALL sp_kpis()')[0];
        $metrics = [
            'Total bookings' => $k->total,
            'Pending' => $k->pending,
            'Confirmed' => $k->confirmed,
            'Active packages' => $k->packages,
            'Total revenue' => number_format((float) $k->revenue, 2),
        ];

        return view('admin.bookings', compact('bookings', 'metrics', 'filters'));
    }

    public function update(Request $request, int $booking)
    {
        $status = $request->validate(['status' => ['required', 'in:confirmed,cancelled']])['status'];

        try {
            DB::statement('CALL sp_booking_set_status(?, ?, ?)', [$booking, $status, $request->user()->id]);
        } catch (QueryException $e) {
            return back()->with('status', 'That booking could not be updated.');
        }

        return back()->with('status', 'Booking updated.');
    }
}
