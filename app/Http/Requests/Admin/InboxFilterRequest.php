<?php

namespace App\Http\Requests\Admin;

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
    public const TABS = ['home', 'bookings', 'itineraries', 'inquiries', 'customers'];

    /** The values the status dropdown can send. "open" and "overdue" are computed, the rest are real statuses. */
    public const STATUS_FILTERS = ['open', 'overdue', ...Inquiry::STATUSES];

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

    /** Which tab the page opens on: the one asked for in the address, the inquiries after a filter or a reply, else home. */
    public function activeTab(): string
    {
        $tab = $this->text('tab', 20);

        if (in_array($tab, self::TABS, true)) {
            return $tab;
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
}
