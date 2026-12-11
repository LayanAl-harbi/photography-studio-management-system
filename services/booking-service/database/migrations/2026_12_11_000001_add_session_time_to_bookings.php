<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dateTime('starts_at')->nullable()->after('availability_id');
            $table->dateTime('ends_at')->nullable()->after('starts_at');
            $table->unsignedTinyInteger('duration_hours')->nullable()->after('ends_at');
            $table->index(['photographer_id', 'starts_at', 'ends_at', 'status'], 'bookings_photographer_time_status_index');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropIndex('bookings_photographer_time_status_index');
            $table->dropColumn(['starts_at', 'ends_at', 'duration_hours']);
        });
    }
};
