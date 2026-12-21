<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bookings now belong to a departure and have a number of travellers and a price, and they can be linked to
     * the account that made them. Existing bookings keep working: every new column is optional.
     *
     * Status flow: unverified (waiting for the emailed link) -> pending (waiting for the Director) -> confirmed
     * -> cancellation_requested (customer asked) -> cancelled, or back to where it was if the Director refuses.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('itinerary_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('departure_id')->nullable()->constrained()->nullOnDelete();

            $table->unsignedTinyInteger('travelers')->default(1);
            $table->unsignedInteger('unit_price')->nullable();      // price per person when booked (a copy: later edits never change it)
            $table->unsignedInteger('total_price')->nullable();     // unit_price x travelers; empty for custom routes (quoted later)

            $table->timestamp('director_confirmed_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('status_before_request', 20)->nullable();
            $table->timestamp('cancellation_requested_at')->nullable();
            $table->string('cancellation_reason', 500)->nullable();
            $table->string('cancellation_decision', 20)->nullable(); // approved | rejected
            $table->timestamp('cancellation_decided_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decision_note', 500)->nullable();
            $table->timestamp('cancelled_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('itinerary_id');
            $table->dropConstrainedForeignId('departure_id');
            $table->dropConstrainedForeignId('confirmed_by');
            $table->dropConstrainedForeignId('decided_by');
            $table->dropColumn([
                'travelers', 'unit_price', 'total_price', 'director_confirmed_at', 'status_before_request',
                'cancellation_requested_at', 'cancellation_reason', 'cancellation_decision',
                'cancellation_decided_at', 'decision_note', 'cancelled_at',
            ]);
        });
    }
};
