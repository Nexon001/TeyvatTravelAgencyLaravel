<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('departures', 'itinerary_schedules');
        $this->renameColumns('itinerary_schedules', [
            'departs_on' => 'departure_date', 'seats' => 'total_slots', 'status' => 'schedule_status',
        ]);
        $this->renameColumns('itineraries', ['title' => 'itinerary_name', 'price' => 'price_per_person']);
        $this->renameColumns('bookings', [
            'reference' => 'reference_no', 'name' => 'contact_person', 'email' => 'contact_email',
            'phone' => 'contact_number', 'departure_id' => 'schedule_id',
            'travelers' => 'number_of_travellers', 'unit_price' => 'price_per_person', 'total_price' => 'total_amount',
        ]);
        $this->renameColumns('booking_events', ['type' => 'event_type', 'note' => 'description']);
        $this->renameColumns('inquiry_replies', ['body' => 'message']);

        Schema::table('itineraries', function (Blueprint $table): void {
            $table->foreignId('nation_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('nights')->default(0);
        });
        DB::table('itineraries')->update(['nights' => DB::raw('CASE WHEN days > 0 THEN days - 1 ELSE 0 END')]);
        foreach (DB::table('itineraries')->distinct()->pluck('nation') as $slug) {
            $nationId = DB::table('nations')->where('slug', $slug)->value('id');
            $nationId ??= DB::table('nations')->insertGetId([
                'slug' => $slug, 'nation_name' => ucfirst($slug), 'description' => '',
            ]);
            DB::table('itineraries')->where('nation', $slug)->update(['nation_id' => $nationId]);
        }
        Schema::table('itineraries', function (Blueprint $table): void {
            $table->dropIndex(['nation', 'is_active', 'sort_order']);
            $table->dropColumn('nation');
            $table->index(['nation_id', 'is_active', 'sort_order']);
        });

        Schema::table('itinerary_schedules', function (Blueprint $table): void {
            $table->date('return_date')->nullable();
        });
        foreach (DB::table('itinerary_schedules')->join('itineraries', 'itineraries.id', '=', 'itinerary_schedules.itinerary_id')
            ->select('itinerary_schedules.id', 'departure_date', 'days')->cursor() as $schedule) {
            DB::table('itinerary_schedules')->where('id', $schedule->id)->update([
                'return_date' => CarbonImmutable::parse($schedule->departure_date)->addDays(max(0, $schedule->days - 1))->toDateString(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('itinerary_schedules', fn (Blueprint $table) => $table->dropColumn('return_date'));
        Schema::table('itineraries', function (Blueprint $table): void {
            $table->string('nation', 40)->nullable();
            $table->dropIndex(['nation_id', 'is_active', 'sort_order']);
        });
        foreach (DB::table('nations')->get(['id', 'slug']) as $nation) {
            DB::table('itineraries')->where('nation_id', $nation->id)->update(['nation' => $nation->slug]);
        }
        Schema::table('itineraries', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('nation_id');
            $table->dropColumn('nights');
            $table->index(['nation', 'is_active', 'sort_order']);
        });
        $this->renameColumns('inquiry_replies', ['message' => 'body']);
        $this->renameColumns('booking_events', ['event_type' => 'type', 'description' => 'note']);
        $this->renameColumns('bookings', [
            'reference_no' => 'reference', 'contact_person' => 'name', 'contact_email' => 'email',
            'contact_number' => 'phone', 'schedule_id' => 'departure_id',
            'number_of_travellers' => 'travelers', 'price_per_person' => 'unit_price', 'total_amount' => 'total_price',
        ]);
        $this->renameColumns('itineraries', ['itinerary_name' => 'title', 'price_per_person' => 'price']);
        $this->renameColumns('itinerary_schedules', [
            'departure_date' => 'departs_on', 'total_slots' => 'seats', 'schedule_status' => 'status',
        ]);
        Schema::rename('itinerary_schedules', 'departures');
    }

    private function renameColumns(string $table, array $columns): void
    {
        foreach ($columns as $from => $to) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->renameColumn($from, $to));
        }
    }
};
