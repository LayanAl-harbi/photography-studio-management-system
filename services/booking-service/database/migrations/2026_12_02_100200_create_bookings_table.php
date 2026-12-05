<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('client_id');       // external id (auth_db.users.id)
            $table->unsignedBigInteger('photographer_id'); // external id (auth_db.users.id)
            $table->foreignId('package_id')->constrained('packages')->restrictOnDelete();
            $table->foreignId('availability_id')->constrained('availabilities')->restrictOnDelete();
            $table->enum('status', ['pending', 'confirmed', 'completed', 'cancelled'])->default('pending');
            $table->timestamps();

            $table->index(['client_id']);
            $table->index(['photographer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
