<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('status', 32)->default('confirmed')->change();
            $table->string('status_before_request', 32)->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('bookings')->whereRaw('LENGTH(status) > 20')
            ->orWhereRaw('LENGTH(status_before_request) > 20')->exists()) {
            throw new RuntimeException('Cannot narrow booking status columns while longer values exist.');
        }

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('status', 20)->default('confirmed')->change();
            $table->string('status_before_request', 20)->nullable()->change();
        });
    }
};
