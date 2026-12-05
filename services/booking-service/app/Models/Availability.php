<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Availability extends Model
{
    protected $fillable = ['photographer_id', 'photographer_name', 'date', 'start_time', 'end_time', 'is_booked'];

    protected function casts(): array
    {
        return [
            'photographer_id' => 'integer',
            'date'            => 'date:Y-m-d',
            'is_booked'       => 'boolean',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
