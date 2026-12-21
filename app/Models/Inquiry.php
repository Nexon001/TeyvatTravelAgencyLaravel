<?php

namespace App\Models;

use App\Support\BusinessDate;
use Database\Factories\InquiryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable([
    'nation_id', 'handled_by', 'name', 'email', 'subject', 'message',
    'status', 'consented_at', 'replied_at',
])]
class Inquiry extends Model
{
    /** @use HasFactory<InquiryFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (Inquiry $inquiry): void {
            if ($inquiry->email && (! $inquiry->exists || $inquiry->isDirty('email'))) {
                $inquiry->customer_id = Customer::where('email', strtolower(trim($inquiry->email)))->value('id');
            }
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public const STATUS_PENDING = 'pending';

    public const STATUS_IN_PROGRESS = 'in progress';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUSES = [self::STATUS_PENDING, self::STATUS_IN_PROGRESS, self::STATUS_RESOLVED];

    /** Waiting for an answer. */
    public const OPEN_STATUSES = [self::STATUS_PENDING, self::STATUS_IN_PROGRESS];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'consented_at' => 'datetime',
            'replied_at' => 'datetime',
        ];
    }

    public function nation(): BelongsTo
    {
        return $this->belongsTo(Nation::class);
    }

    /** The staff or admin user who handled the inquiry (null until assigned). */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /** Replies emailed to the customer, oldest first. */
    public function replies(): HasMany
    {
        return $this->hasMany(InquiryReply::class)->orderBy('sent_at')->orderBy('id');
    }

    /** Inquiries still waiting for an answer (pending or in progress). */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', self::OPEN_STATUSES);
    }

    /** Still waiting for an answer (pending or in progress). */
    public function isOpen(): bool
    {
        return $this->status !== self::STATUS_RESOLVED;
    }

    /** The status as a CSS-friendly word, e.g. "in-progress". */
    public function statusSlug(): string
    {
        return str_replace(' ', '-', (string) $this->status);
    }

    /**
     * Weekdays (Mon-Fri, agency timezone) that have passed since the message arrived. Holidays are not counted.
     * Whole weeks are skipped at five weekdays each, so the cost does not grow with the age of the message.
     */
    public function businessDaysOpen(?Carbon $now = null): int
    {
        $zone = BusinessDate::zone();
        $start = $this->created_at->copy()->timezone($zone)->startOfDay();
        $end = ($now ?? now())->copy()->timezone($zone)->startOfDay();

        if ($end->lte($start)) {
            return 0;
        }

        $totalDays = (int) round($start->diffInDays($end, true));
        $weeks = intdiv($totalDays, 7);
        $days = $weeks * 5;

        $cursor = $start->copy()->addDays($weeks * 7);

        for ($i = 0, $left = $totalDays % 7; $i < $left; $i++) {
            $cursor = $cursor->addDay();

            if ($cursor->isWeekday()) {
                $days++;
            }
        }

        return $days;
    }

    /** Open for longer than config('inquiries.overdue_business_days') business days. */
    public function isOverdue(?Carbon $now = null): bool
    {
        return $this->isOpen()
            && $this->businessDaysOpen($now) >= (int) config('inquiries.overdue_business_days');
    }

    /** Suggested subject line for the admin's reply. */
    public function replySubject(): string
    {
        return match (true) {
            $this->subject === 'Custom itinerary' => 'Re: Your custom itinerary inquiry',
            filled($this->subject) && $this->subject !== 'Other' => 'Re: Your '.$this->subject.' inquiry',
            default => 'Re: Your inquiry',
        };
    }
}
