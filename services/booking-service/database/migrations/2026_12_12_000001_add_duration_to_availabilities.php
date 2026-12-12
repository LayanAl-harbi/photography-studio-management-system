<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('availabilities', function (Blueprint $table): void {
            $table->unsignedTinyInteger('duration_hours')->nullable()->after('photographer_name');
            $table->dropUnique('availabilities_photographer_id_starts_at_unique');
            $table->unique(
                ['photographer_id', 'starts_at', 'duration_hours'],
                'availabilities_photographer_time_duration_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('availabilities', function (Blueprint $table): void {
            $table->dropUnique('availabilities_photographer_time_duration_unique');
            $table->unique(['photographer_id', 'starts_at']);
            $table->dropColumn('duration_hours');
        });
    }
};
