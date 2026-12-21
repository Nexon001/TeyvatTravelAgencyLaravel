<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Indexes for the columns the site searches on:
     *  - bookings.email: looked up twice for every new booking (duplicate and "too many upcoming" checks);
     *  - inquiries.subject: the inbox's subject filter and its dropdown list.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->index(['email', 'status'], 'bookings_email_status_index');
        });

        Schema::table('inquiries', function (Blueprint $table) {
            $table->index('subject', 'inquiries_subject_index');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex('bookings_email_status_index');
        });

        Schema::table('inquiries', function (Blueprint $table) {
            $table->dropIndex('inquiries_subject_index');
        });
    }
};
