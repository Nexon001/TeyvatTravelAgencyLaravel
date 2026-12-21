<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Services\BookingAvailability;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PackageController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'max' => ['nullable', 'numeric', 'min:0'], 'available' => ['nullable', 'boolean']]);
        $packages = collect(DB::select('CALL sp_package_list()'))->filter(fn ($p) => $p->is_active
            && (empty($f['q']) || Str::contains($p->title, $f['q'], true))
            && (empty($f['available']) || $p->slots_left > 0)
            && (! isset($f['max']) || $p->price <= $f['max']));
        $customer = $request->user()->customer;
        $bookings = $customer ? DB::select('CALL sp_my_packages(?)', [$customer->id]) : [];

        foreach ($bookings as $b) {
            $b->items = DB::select('CALL sp_invoice_items(?)', [$b->id]);
        }

        return view('portal.packages', compact('packages', 'bookings', 'f'));
    }

    public function store(Request $request, BookingAvailability $availability, int $id)
    {
        $data = $request->validate([
            'check_in' => ['required', 'date_format:Y-m-d', 'after:today'],
            'phone' => ['required', 'string', 'max:40'],
            'travellers' => ['required', 'integer', 'between:1,20'],
        ]);
        $package = collect(DB::select('CALL sp_package_list()'))->firstWhere('id', $id);
        abort_unless($package && $request->user()->customer, 404);
        $availability->ensureAvailable(CarbonImmutable::parse($data['check_in']), (int) $package->days);

        try {
            DB::statement('CALL sp_package_book(?, ?, ?, ?, ?, ?, ?, ?)', [
                $id, $request->user()->customer->id, 'TTS-'.Str::upper(Str::random(6)),
                $request->user()->name, $request->user()->email, $data['phone'], $data['check_in'], $data['travellers'],
            ]);
        } catch (QueryException $e) {
            report($e);

            return back()->with('status', 'That package could not be booked. It may be full.');
        }

        return back()->with('status', 'Booking submitted. See My package bookings.');
    }
}
