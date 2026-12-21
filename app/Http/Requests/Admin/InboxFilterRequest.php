<?php

namespace App\Http\Requests\Admin;

use App\Models\Booking;
use App\Models\Inquiry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * The search box, the two dropdowns and the tab in the admin dashboard's address.
 *
 * These come from links and bookmarks that people can edit, so a bad value is quietly ignored
 * (the filter just stays off) instead of bouncing the Director to an error page.
 */
class InboxFilterRequest extends FormRequest
{
    public const TABS = ['home', 'bookings', 'departures', 'itineraries', 'inquiries', 'customers', 'payments', 'revenue'];

    /** The values the status dropdown can send. "open" and "overdue" are computed, the rest are real statuses. */
    public const STATUS_FILTERS = ['open', 'overdue', ...Inquiry::STATUSES];

    /** '' (nothing chosen) shows every booking that is more than an unconfirmed email. */
    public const BOOKING_STATUS_FILTERS = ['attention', 'all', ...Booking::STATUSES];

    public const DEPARTURE_FILTERS = ['upcoming', 'attention', 'closed', 'cancelled', 'past'];

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, never> Nothing is rejected; see the class comment. */
    public function rules(): array
    {
        return [];
    }

    /**
     * @return array{q: string, status: string, subject: string}
     */
    public function filters(): array
    {
        $status = $this->text('status', 20);

        return [
            'q' => $this->text('q', 100),
            'status' => in_array($status, self::STATUS_FILTERS, true) ? $status : '',
            'subject' => $this->text('subject', 150),
        ];
    }

    /**
     * @return array{bq: string, bstatus: string, bnation: string, bitinerary: string, bfrom: string, bto: string}
     */
    public function bookingFilters(): array
    {
        $status = $this->text('bstatus', 30);

        return [
            'bq' => $this->text('bq', 100),
            'bstatus' => in_array($status, self::BOOKING_STATUS_FILTERS, true) ? $status : '',
            'bnation' => $this->text('bnation', 80),
            'bitinerary' => $this->text('bitinerary', 80),
            'bfrom' => $this->dateFilter('bfrom'),
            'bto' => $this->dateFilter('bto'),
        ];
    }

    /**
     * @return array{dfilter: string, ditinerary: string}
     */
    public function departureFilters(): array
    {
        $filter = $this->text('dfilter', 20);

        return [
            'dfilter' => in_array($filter, self::DEPARTURE_FILTERS, true) ? $filter : 'upcoming',
            'ditinerary' => $this->text('ditinerary', 80),
        ];
    }

    public function paymentFilter(): string
    {
        $filter = $this->text('pstatus', 20);

        return in_array($filter, ['paid', 'unpaid'], true) ? $filter : '';
    }

    /** Which tab the page opens on: the one asked for in the address, the inquiries after a filter or a reply, else home. */
    public function activeTab(): string
    {
        $tab = $this->text('tab', 20);

        if (in_array($tab, self::TABS, true)) {
            return $tab;
        }

        if ($this->hasAny(['bq', 'bstatus', 'bnation', 'bitinerary', 'bfrom', 'bto', 'bookings_page'])) {
            return 'bookings';
        }

        if ($this->hasAny(['dfilter', 'ditinerary']) || $this->old('departure_form') !== null) {
            return 'departures';
        }

        $touchedInbox = $this->hasAny(['q', 'status', 'subject', 'page'])
            || $this->session()->hasAny(['inquiry_status', 'inquiry_error'])
            || $this->old('inquiry_id') !== null;

        return $touchedInbox ? 'inquiries' : 'home';
    }

    /** A query value as trimmed text. "?q[]=x" (an array) counts as empty instead of crashing the page. */
    private function text(string $key, int $max): string
    {
        $value = $this->query($key);

        return is_string($value) ? Str::limit(trim($value), $max, '') : '';
    }

    private function dateFilter(string $key): string
    {
        $date = $this->text($key, 10);
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts)
            || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            return '';
        }

        return $date;
    }
}
