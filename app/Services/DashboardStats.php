<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Itinerary;
use App\Models\Payment;
use App\Models\User;
use App\Support\BusinessDate;

/** The real numbers behind the admin Home tab. */
class DashboardStats
{
    public function __construct(private NationCatalog $catalog) {}

    /**
     * @return array{bookings: int, confirmed: int, travelers: int, itineraries: int, nations: int}
     */
    public function summary(): array
    {
        return [
            // Cancelled bookings are left out of every figure except the nation-wide itinerary count.
            'bookings' => Booking::query()->active()->count(),
            'confirmed' => Booking::query()->where('status', Booking::STATUS_CONFIRMED)->count(),
            'travelers' => User::query()->where('role', User::ROLE_CUSTOMER)->count(),
            'itineraries' => Itinerary::query()->active()->count(),
            'nations' => count($this->catalog->slugs()),
        ];
    }

    /** Gross collections in centavos. Test transactions are excluded from revenue. */
    public function paymentTotals(): array
    {
        $revenue = (int) round(Payment::query()->where('payment_status', 'paid')->whereIn('mode', ['live', ...Booking::MANUAL_PAYMENT_MODES])->whereNotNull('payment_date')->sum('amount') * 100);
        $demo = (int) round(Payment::query()->where('payment_status', 'simulated')->where('mode', 'demo')->whereNotNull('payment_date')->sum('amount') * 100);

        return [
            'revenue' => $revenue,
            'demoRevenue' => $demo,
            'displayRevenue' => $revenue + $demo,
            'testPayments' => (int) round(Payment::query()->where('payment_status', 'paid')->where('mode', 'test')->whereNotNull('payment_date')->sum('amount') * 100),
        ];
    }

    /**
     * Bookings received per month, oldest first, ending with the current month. Months are agency-timezone months.
     *
     * @return list<array{label: string, count: int, percent: int}>
     */
    public function monthlyBookings(int $months = 6): array
    {
        $first = BusinessDate::today()->startOfMonth()->subMonths($months - 1);

        $perMonth = Booking::query()
            ->active()
            ->where('created_at', '>=', $first->utc())
            ->pluck('created_at')
            ->countBy(fn ($createdAt) => $createdAt->copy()->timezone(BusinessDate::zone())->format('Y-m'));

        $series = [];

        for ($i = 0; $i < $months; $i++) {
            $month = $first->addMonths($i);
            $series[] = ['label' => $month->format('M'), 'count' => (int) $perMonth->get($month->format('Y-m'), 0), 'percent' => 0];
        }

        return $this->withPercent($series);
    }

    /** Gross real and simulated collections in centavos, grouped by agency month. */
    public function monthlyRevenue(int $months = 6): array
    {
        $first = BusinessDate::today()->startOfMonth()->subMonths($months - 1);
        $totals = Payment::query()->where(function ($query) {
            $query->where(fn ($q) => $q->where('payment_status', 'paid')->whereIn('mode', ['live', ...Booking::MANUAL_PAYMENT_MODES]))
                ->orWhere(fn ($q) => $q->where('payment_status', 'simulated')->where('mode', 'demo'));
        })->where('payment_date', '>=', $first->utc())->get(['payment_date', 'amount', 'mode'])
            ->groupBy(fn (Payment $payment) => $payment->payment_date->copy()->timezone(BusinessDate::zone())->format('Y-m'));

        $series = [];
        for ($i = 0; $i < $months; $i++) {
            $month = $first->addMonths($i);
            $rows = $totals->get($month->format('Y-m'), collect());
            $demo = $rows->where('mode', 'demo')->sum(fn (Payment $payment) => $payment->amountInCentavos());
            $real = $rows->where('mode', '!=', 'demo')->sum(fn (Payment $payment) => $payment->amountInCentavos());
            $series[] = ['label' => $month->format('M Y'), 'amount' => $real + $demo, 'realAmount' => $real, 'demoAmount' => $demo];
        }

        return $series;
    }

    /**
     * The itineraries booked most often (custom routes have no itinerary, so they are not listed).
     *
     * @return list<array{label: string, count: int, percent: int}>
     */
    public function topItineraries(int $limit = 5): array
    {
        $rows = Booking::query()
            ->active()
            ->whereNotNull('itinerary_title')
            ->selectRaw('itinerary_title, count(*) as total')
            ->groupBy('itinerary_title')
            ->orderByDesc('total')
            ->orderBy('itinerary_title')
            ->limit($limit)
            ->get();

        return $this->withPercent($rows->map(fn ($row) => [
            'label' => (string) $row->itinerary_title,
            'count' => (int) $row->total,
            'percent' => 0,
        ])->all());
    }

    /**
     * Each bar's length as a share of the longest one (the longest is 100).
     *
     * @param  list<array{label: string, count: int, percent: int}>  $series
     * @return list<array{label: string, count: int, percent: int}>
     */
    private function withPercent(array $series): array
    {
        $max = max([0, ...array_column($series, 'count')]);

        return array_map(
            fn (array $row) => [...$row, 'percent' => $max > 0 ? (int) round($row['count'] / $max * 100) : 0],
            $series,
        );
    }
}
