<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Package durations are stored as minutes; normalize legacy values upward
        // to the supported 2, 4, or 6 hour choices (120, 240, or 360 minutes).
        DB::table('packages')->whereNotIn('duration', [120, 240, 360])->update([
            'duration' => DB::raw('CASE WHEN duration <= 120 THEN 120 WHEN duration <= 240 THEN 240 ELSE 360 END'),
        ]);
    }

    public function down(): void
    {
        // The original per-package duration cannot be reconstructed after normalization.
    }
};
