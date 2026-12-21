<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'first_name', 'last_name', 'email', 'phone'])]
class Customer extends Model
{
    public static function forContact(string $name, string $email, ?string $phone, ?int $userId = null): self
    {
        $parts = preg_split('/\s+/u', trim($name), 2);
        $customer = static::firstOrCreate(
            ['email' => strtolower(trim($email))],
            ['first_name' => $parts[0], 'last_name' => $parts[1] ?? null, 'phone' => $phone],
        );
        if ($userId && ! $customer->user_id && ! static::where('user_id', $userId)->exists()) {
            $customer->update(['user_id' => $userId]);
        }
        Inquiry::whereNull('customer_id')->where('email', $customer->email)->update(['customer_id' => $customer->id]);

        return $customer;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }
}
