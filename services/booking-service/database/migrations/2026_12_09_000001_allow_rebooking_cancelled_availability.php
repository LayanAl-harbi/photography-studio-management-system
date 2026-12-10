<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL cannot drop a unique index used by the availability foreign key
        // until another index can support that key. Create the replacement first.
        Schema::table('bookings', function (Blueprint $table) {
            $table->index(['availability_id', 'status']);
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropUnique('bookings_availability_id_unique');
        });
    }

    public function down(): void
    {
        // Restore the unique key before removing its foreign-key supporting index.
        Schema::table('bookings', function (Blueprint $table) {
            $table->unique('availability_id');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['availability_id', 'status']);
        });
    }
};
