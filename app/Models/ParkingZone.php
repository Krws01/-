<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ParkingZone extends Model
{
    public const TYPES = ['parking' => 'موقف', 'loading_bay' => 'منطقة تحميل وتنزيل'];

    protected $fillable = [
        'event_id', 'name', 'code', 'zone_type', 'capacity', 'current_count',
        'alert_threshold', 'lat', 'lng', 'radius_m', 'sort_order',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(VehicleMovement::class, 'zone_id');
    }

    public function getPercentAttribute(): int
    {
        return $this->capacity > 0
            ? (int) round($this->current_count / $this->capacity * 100)
            : 0;
    }

    public function getRemainingAttribute(): int
    {
        return max(0, $this->capacity - $this->current_count);
    }

    /** ok | warning | full | over */
    public function getStatusAttribute(): string
    {
        if ($this->capacity <= 0) {
            return 'ok';
        }
        if ($this->current_count > $this->capacity) {
            return 'over';
        }
        if ($this->current_count === (int) $this->capacity) {
            return 'full';
        }

        return $this->percent >= $this->alert_threshold ? 'warning' : 'ok';
    }

    public function toState(): array
    {
        return [
            'id'        => $this->id,
            'name'      => $this->name,
            'code'      => $this->code,
            'type'      => $this->zone_type,
            'type_label'=> self::TYPES[$this->zone_type] ?? $this->zone_type,
            'capacity'  => (int) $this->capacity,
            'count'     => (int) $this->current_count,
            'remaining' => $this->remaining,
            'percent'   => $this->percent,
            'threshold' => (int) $this->alert_threshold,
            'status'    => $this->status,
        ];
    }

    /** حالة كل مناطق فعالية معيّنة (للوحة والجوال). */
    public static function stateForEvent(?Event $event): array
    {
        if (!$event) {
            return [];
        }

        return $event->zones()->get()->map->toState()->values()->all();
    }
}
