<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('availabilities', function (Blueprint $table): void {
            $table->foreignId('package_id')->nullable()->after('photographer_id')
                ->constrained('packages')->restrictOnDelete();
            $table->dropUnique('availabilities_photographer_time_duration_unique');
            $table->unique(
                ['photographer_id', 'starts_at', 'duration_hours', 'package_id'],
                'availabilities_photographer_time_duration_package_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('availabilities', function (Blueprint $table): void {
            $table->dropUnique('availabilities_photographer_time_duration_package_unique');
            $table->unique(
                ['photographer_id', 'starts_at', 'duration_hours'],
                'availabilities_photographer_time_duration_unique'
            );
            $table->dropConstrainedForeignId('package_id');
        });
    }
};
