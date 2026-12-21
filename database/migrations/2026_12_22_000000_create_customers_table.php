<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // CUSTOMERS table of the ERD: one row per traveller account (USERS 1 - 1 CUSTOMERS).
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('first_name', 100);
            $table->string('last_name', 100)->nullable(); // some travellers give a single name
            $table->string('email', 255);
            $table->string('phone', 40)->nullable();
            $table->timestamps();
        });

        // Accounts created before this table existed get their customer row now.
        $now = now();

        DB::table('users')->where('role', 'customer')->orderBy('id')->each(function ($user) use ($now) {
            $parts = preg_split('/\s+/', trim((string) $user->name), 2);

            DB::table('customers')->insert([
                'user_id' => $user->id,
                'first_name' => $parts[0] !== '' ? $parts[0] : 'Traveller',
                'last_name' => $parts[1] ?? null,
                'email' => $user->email,
                'phone' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
