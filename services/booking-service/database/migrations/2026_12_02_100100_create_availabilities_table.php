<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('availabilities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('photographer_id'); // external id (auth_db.users.id)
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_booked')->default(false);
            $table->timestamps();

            // same photographer cannot have two slots starting at the same time
            $table->unique(['photographer_id', 'date', 'start_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('availabilities');
    }
};
