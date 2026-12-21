<?php

namespace App\Services;

use App\Models\Booking;
use Illuminate\Database\Eloquent\Builder;

class BookingReport
{
    /**
     * @param  array{bq: string, bstatus: string, bnation: string, bitinerary: string, bfrom: string, bto: string}  $filters
     * @return Builder<Booking>
     */
    public function query(array $filters, string $paymentFilter): Builder
    {
        $query = Booking::query();

        if ($filters['bq'] !== '') {
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['bq']).'%';
            $query->where(function ($query) use ($term) {
                foreach (['reference_no', 'contact_person', 'contact_email'] as $i => $column) {
                    $query->{$i === 0 ? 'whereRaw' : 'orWhereRaw'}($column." LIKE ? ESCAPE '!'", [$term]);
                }
            });
        }

        match ($filters['bstatus']) {
            'attention' => $query->whereIn('status', [Booking::STATUS_PENDING, Booking::STATUS_CANCELLATION_REQUESTED]),
            'all' => null,
            '' => $query->where('status', '!=', Booking::STATUS_UNVERIFIED),
            default => $query->where('status', $filters['bstatus']),
        };

        if ($filters['bnation'] !== '') {
            $query->where('nation', $filters['bnation']);
        }
        if ($filters['bitinerary'] !== '') {
            $query->whereHas('itineraryModel', fn ($q) => $q->where('slug', $filters['bitinerary']));
        }
        if ($filters['bfrom'] !== '') {
            $query->where('check_in', '>=', $filters['bfrom']);
        }
        if ($filters['bto'] !== '') {
            $query->where('check_in', '<=', $filters['bto']);
        }
        if ($paymentFilter === 'paid') {
            $query->whereNotNull('paid_at');
        } elseif ($paymentFilter === 'unpaid') {
            $query->whereNull('paid_at');
        }

        return $query;
    }
}
