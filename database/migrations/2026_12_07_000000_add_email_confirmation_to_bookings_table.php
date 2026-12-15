<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A new booking is "unverified" until the traveller opens the link emailed to them.
     *  - confirmation_expires_at: until when the dates are held; after it the booking no longer takes a slot.
     *  - confirmed_at: when the link was used.
     * Bookings that already exist keep their status and are not touched.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->timestamp('confirmed_at')->nullable()->after('status');
            $table->timestamp('confirmation_expires_at')->nullable()->after('confirmed_at');
            $table->index(['status', 'confirmation_expires_at'], 'bookings_status_expiry_index');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex('bookings_status_expiry_index');
            $table->dropColumn(['confirmed_at', 'confirmation_expires_at']);
        });
    }
};
