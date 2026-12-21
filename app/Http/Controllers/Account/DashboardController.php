<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\BookingEvent;
use App\Services\NationCatalog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, NationCatalog $catalog): View
    {
        $customer = $request->user()->ensureCustomer();

        $upcoming = $customer->bookings()->upcoming();

        return view('account.overview', [
            'customer' => $customer,
            'nextTrip' => (clone $upcoming)->orderBy('check_in')->first(),
            'counts' => [
                'upcoming' => (clone $upcoming)->count(),
                'awaiting' => (clone $upcoming)->where('status', 'pending')->count(),
                'finished' => $customer->bookings()->finished()->count(),
                'cancelled' => $customer->bookings()->where('status', 'cancelled')->count(),
            ],
            'activity' => BookingEvent::query()
                ->with('booking')
                ->whereIn('booking_id', $customer->bookings()->select('id'))
                ->latest()->latest('id')
                ->limit(5)
                ->get(),
            'catalog' => $catalog,
        ]);
    }
}
