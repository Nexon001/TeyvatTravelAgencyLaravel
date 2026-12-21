<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PassengerController extends Controller
{
    /** Administrators may open any booking; customers only their own. */
    private function authorizeBooking(Request $request, Booking $booking): bool
    {
        $admin = $request->user()->role === 'admin';
        abort_unless($admin || ($booking->customer_id && $booking->customer_id === $request->user()->customer?->id), 404);

        return $admin;
    }

    public function index(Request $request, Booking $booking)
    {
        $admin = $this->authorizeBooking($request, $booking);
        $passengers = DB::select('CALL sp_passenger_list(?)', [$booking->id]);

        return view('portal.passengers', compact('booking', 'passengers', 'admin'));
    }

    public function save(Request $request, Booking $booking, ?int $passenger = null)
    {
        $this->authorizeBooking($request, $booking);
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'nationality' => ['nullable', 'string', 'max:80'],
        ]);
        DB::statement('CALL sp_passenger_save(?, ?, ?, ?, ?)', [
            $passenger, $booking->id, $data['full_name'], $data['birth_date'] ?? null, $data['nationality'] ?? null,
        ]);

        return back()->with('status', 'Passenger saved.');
    }

    public function destroy(Request $request, Booking $booking, int $passenger)
    {
        abort_unless($this->authorizeBooking($request, $booking), 403);
        DB::statement('CALL sp_passenger_delete(?, ?)', [$passenger, $booking->id]);

        return back()->with('status', 'Passenger deleted.');
    }
}
