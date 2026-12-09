
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Packages Table
        |--------------------------------------------------------------------------
        */

        Schema::create('packages', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->unsignedSmallInteger('duration');

            $table->string('image_url')->nullable();

            // External user ID from the Auth Service
            $table->unsignedBigInteger('photographer_id');

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(['is_active', 'photographer_id']);
        });

        /*
        |--------------------------------------------------------------------------
        | Availabilities Table
        |--------------------------------------------------------------------------
        */

        Schema::create('availabilities', function (Blueprint $table) {
            $table->id();

            // External user ID from the Auth Service
            $table->unsignedBigInteger('photographer_id');

            // Display name copied from the Auth Service
            $table->string('photographer_name')->nullable();

            $table->dateTime('starts_at');
            $table->dateTime('ends_at');

            $table->boolean('is_available')->default(true);

            $table->timestamps();

            $table->unique(['photographer_id', 'starts_at']);

            $table->index([
                'photographer_id',
                'is_available',
                'starts_at'
            ]);
        });

        /*
        |--------------------------------------------------------------------------
        | Bookings Table
        |--------------------------------------------------------------------------
        */

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();

            // External user ID from the Auth Service
            $table->unsignedBigInteger('client_id');

            $table->foreignId('package_id')
                ->constrained('packages')
                ->restrictOnDelete();

            // External user ID from the Auth Service
            $table->unsignedBigInteger('photographer_id');

            $table->foreignId('availability_id')
                ->unique()
                ->constrained('availabilities')
                ->restrictOnDelete();

            $table->string('status')->default('pending');

            $table->timestamps();

            $table->index(['client_id', 'status']);
            $table->index(['photographer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('availabilities');
        Schema::dropIfExists('packages');
    }
};
