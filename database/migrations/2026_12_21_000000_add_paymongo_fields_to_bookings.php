<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('paymongo_link_id')->nullable()->unique();
            $table->text('paymongo_url')->nullable();
            $table->string('payment_mode', 10)->nullable();
            $table->string('payment_id')->nullable()->unique();
            $table->unsignedBigInteger('paid_amount')->nullable(); // PHP centavos
            $table->timestamp('paid_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropUnique(['paymongo_link_id']);
            $table->dropUnique(['payment_id']);
            $table->dropColumn(['paymongo_link_id', 'paymongo_url', 'payment_mode', 'payment_id', 'paid_amount', 'paid_at']);
        });
    }
};
