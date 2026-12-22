<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleMovement extends Model
{
    protected $fillable = [
        'zone_id', 'vehicle_id', 'movement_type', 'delta',
        'recorded_by', 'recorded_at', 'notes', 'client_uuid',
    ];

    protected $casts = ['recorded_at' => 'datetime'];

    public function zone(): BelongsTo
    {
        return $this->belongsTo(ParkingZone::class, 'zone_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
