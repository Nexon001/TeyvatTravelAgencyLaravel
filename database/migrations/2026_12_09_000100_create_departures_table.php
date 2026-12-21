<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A departure is one scheduled run of an itinerary: a start date, a number of seats, and the minimum
     * number of travellers (across all bookings) it needs in order to go ahead.
     */
    public function up(): void
    {
        Schema::create('departures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('itinerary_id')->constrained()->restrictOnDelete();
            $table->date('departs_on');
            $table->unsignedSmallInteger('seats');
            $table->unsignedTinyInteger('min_travelers');
            // Bookings close this many days before departure, which is also when the minimum is checked.
            $table->unsignedTinyInteger('cutoff_days')->default(7);
            $table->string('status', 20)->default('open');          // open | closed | cancelled
            $table->timestamps();

            $table->unique(['itinerary_id', 'departs_on']);
            $table->index(['status', 'departs_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('departures');
    }
};
