<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The travel packages, moved out of resources/data/nations.php so the Director can add and edit them.
     * (The nation pages' story text stays in that file.) Seeded once by ItinerarySeeder.
     */
    public function up(): void
    {
        Schema::create('itineraries', function (Blueprint $table) {
            $table->id();
            // Address used in links and forms. The seeded ones keep their old ids, e.g. "liyue-0".
            $table->string('slug', 80)->unique();
            $table->string('nation', 40);
            $table->string('title', 150);
            $table->unsignedTinyInteger('days');
            $table->unsignedInteger('price');                       // pesos per person
            $table->string('tags', 150)->nullable();
            $table->json('stops')->nullable();
            $table->text('description')->nullable();
            $table->string('image', 255)->nullable();
            $table->boolean('is_signature')->default(false);
            $table->boolean('is_active')->default(true);            // false hides it from the site without deleting history
            $table->unsignedSmallInteger('sort_order')->default(0);
            // Defaults offered when the Director adds a departure for this itinerary.
            $table->unsignedSmallInteger('seats')->default(10);
            $table->unsignedTinyInteger('min_travelers')->default(2);
            $table->timestamps();

            $table->index(['nation', 'is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('itineraries');
    }
};
