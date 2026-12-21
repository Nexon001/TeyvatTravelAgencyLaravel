<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('first_name');
            $table->string('last_name')->nullable();
            $table->string('email')->unique();
            $table->string('phone', 40)->nullable();
            $table->timestamps();
        });
        Schema::create('nation_gallery', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('nation_id')->constrained()->cascadeOnDelete();
            $table->string('image');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('caption')->nullable();
            $table->index(['nation_id', 'sort_order']);
        });
        Schema::create('destinations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('nation_id')->constrained()->restrictOnDelete();
            $table->string('destination_name');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['nation_id', 'destination_name']);
        });
        Schema::create('itinerary_stops', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('itinerary_id')->constrained()->cascadeOnDelete();
            $table->foreignId('destination_id')->nullable()->constrained()->nullOnDelete();
            $table->string('stop_name');
            $table->unsignedTinyInteger('day_number')->nullable();
            $table->unsignedSmallInteger('stop_order');
            $table->text('activities')->nullable();
            $table->index(['itinerary_id', 'stop_order']);
        });
        Schema::table('bookings', function (Blueprint $table): void {
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
        });
        Schema::table('inquiries', function (Blueprint $table): void {
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
        });
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->string('reference_no')->nullable()->unique();
            $table->decimal('amount', 14, 2);
            $table->timestamp('payment_date')->nullable();
            $table->string('payment_status', 20)->default('paid');
            $table->string('payment_method', 30);
            $table->string('mode', 10)->nullable();
            $table->timestamps();
            $table->index(['payment_status', 'payment_date']);
        });
        Schema::create('passengers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('first_name');
            $table->string('last_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->timestamps();
        });
        Schema::create('invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->string('invoice_number')->unique();
            $table->date('issue_date');
            $table->date('due_date')->nullable();
            $table->decimal('total_amount', 14, 2);
            $table->string('status', 20);
            $table->timestamps();
        });
        Schema::create('invoice_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('description');
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 14, 2);
            $table->decimal('subtotal', 14, 2);
            $table->timestamps();
        });

        foreach (DB::table('nations')->get(['id', 'slug']) as $nation) {
            for ($i = 1; $i <= 4; $i++) {
                DB::table('nation_gallery')->insert([
                    'nation_id' => $nation->id,
                    'image' => "images/nations/gallery/{$nation->slug}-{$i}.jpg",
                    'sort_order' => $i,
                ]);
            }
        }

        foreach (DB::table('itineraries')->select('id', 'nation_id', 'stops')->cursor() as $itinerary) {
            foreach (json_decode($itinerary->stops ?? '[]', true) ?: [] as $index => $name) {
                if (! is_string($name) || trim($name) === '') {
                    continue;
                }
                $destinationId = null;
                if ($itinerary->nation_id) {
                    $key = ['nation_id' => $itinerary->nation_id, 'destination_name' => $name];
                    $destinationId = DB::table('destinations')->where($key)->value('id');
                    $destinationId ??= DB::table('destinations')->insertGetId($key);
                }
                DB::table('itinerary_stops')->insert([
                    'itinerary_id' => $itinerary->id, 'destination_id' => $destinationId,
                    'stop_name' => $name, 'stop_order' => $index + 1,
                ]);
            }
        }

        foreach (DB::table('bookings')->orderBy('id')->cursor() as $booking) {
            $email = strtolower(trim($booking->contact_email));
            $customerId = DB::table('customers')->where('email', $email)->value('id');
            if (! $customerId) {
                $parts = preg_split('/\s+/u', trim($booking->contact_person), 2);
                $userId = $booking->user_id;
                if ($userId && DB::table('customers')->where('user_id', $userId)->exists()) {
                    $userId = null;
                }
                $customerId = DB::table('customers')->insertGetId([
                    'user_id' => $userId, 'first_name' => $parts[0], 'last_name' => $parts[1] ?? null,
                    'email' => $email, 'phone' => $booking->contact_number,
                    'created_at' => $booking->created_at, 'updated_at' => $booking->updated_at,
                ]);
            }
            DB::table('bookings')->where('id', $booking->id)->update(['customer_id' => $customerId]);

            if ($booking->paid_at && $booking->paid_amount !== null) {
                $cents = (int) $booking->paid_amount;
                $mode = $booking->payment_mode;
                DB::table('payments')->insert([
                    'booking_id' => $booking->id, 'reference_no' => $booking->payment_id,
                    'amount' => intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT),
                    'payment_date' => $booking->paid_at, 'payment_status' => 'paid',
                    'payment_method' => in_array($mode, ['live', 'test'], true) ? 'online' : ($mode ?? 'other'),
                    'mode' => $mode, 'created_at' => $booking->created_at, 'updated_at' => $booking->updated_at,
                ]);
            }
        }
        foreach (DB::table('inquiries')->get(['id', 'email']) as $inquiry) {
            $customerId = DB::table('customers')->where('email', strtolower(trim($inquiry->email)))->value('id');
            DB::table('inquiries')->where('id', $inquiry->id)->update(['customer_id' => $customerId]);
        }
        Schema::table('itineraries', fn (Blueprint $table) => $table->dropColumn('stops'));
    }

    public function down(): void
    {
        Schema::table('itineraries', fn (Blueprint $table) => $table->json('stops')->nullable());
        foreach (DB::table('itineraries')->select('id')->cursor() as $itinerary) {
            $stops = DB::table('itinerary_stops')->where('itinerary_id', $itinerary->id)
                ->orderBy('stop_order')->pluck('stop_name')->all();
            DB::table('itineraries')->where('id', $itinerary->id)->update(['stops' => json_encode($stops)]);
        }
        Schema::table('inquiries', fn (Blueprint $table) => $table->dropConstrainedForeignId('customer_id'));
        Schema::table('bookings', fn (Blueprint $table) => $table->dropConstrainedForeignId('customer_id'));
        foreach (['invoice_items', 'invoices', 'passengers', 'payments', 'itinerary_stops', 'destinations', 'nation_gallery', 'customers'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
