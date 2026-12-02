<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    public const STATUSES = ['pending', 'confirmed', 'completed', 'cancelled'];

    /** current status => statuses it may move to */
    public const TRANSITIONS = [
        'pending'   => ['confirmed', 'cancelled'],
        'confirmed' => ['completed', 'cancelled'],
        'completed' => [],
        'cancelled' => [],
    ];

    protected $fillable = ['client_id', 'photographer_id', 'package_id', 'availability_id', 'status'];

    protected function casts(): array
    {
        return [
            'client_id'       => 'integer',
            'photographer_id' => 'integer',
            'package_id'      => 'integer',
            'availability_id' => 'integer',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function availability(): BelongsTo
    {
        return $this->belongsTo(Availability::class);
    }

    /** Shape returned to other services (Dana, Jana) and to the UI. */
    public function toApi(): array
    {
        $a = $this->availability;
        $p = $this->package;
        $start = $a ? substr((string) $a->start_time, 0, 5) : null;
        $end   = $a ? substr((string) $a->end_time, 0, 5) : null;

        return [
            'id'              => $this->id,
            'client_id'       => $this->client_id,
            'photographer_id' => $this->photographer_id,
            'photographer_name' => $a?->photographer_name,
            'package_id'      => $this->package_id,
            'availability_id' => $this->availability_id,
            'status'          => $this->status,
            'date'            => $a?->date?->format('Y-m-d'),
            'start_time'      => $start,
            'end_time'        => $end,
            'time_slot'       => $a ? date('g:i A', strtotime($start)) . ' – ' . date('g:i A', strtotime($end)) : null,
            'package'         => $p ? ['id' => $p->id, 'name' => $p->name, 'price' => $p->price, 'duration' => $p->duration] : null,
            'created_at'      => $this->created_at,
            'updated_at'      => $this->updated_at,
        ];
    }
}
