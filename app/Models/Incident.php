<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Incident extends Model
{
    public const TYPES = [
        'wrong_parking'       => 'وقوف في مكان خاطئ',
        'loading_obstruction' => 'إعاقة منطقة تحميل وتنزيل',
        'overstay'            => 'تجاوز صلاحية / تأخر خروج',
        'traffic_issue'       => 'حالة مرورية / عطل',
    ];

    public const STATUSES = ['new' => 'جديد', 'in_progress' => 'قيد المعالجة', 'closed' => 'مغلق'];

    public const RESOLUTIONS = [
        'cleared'      => 'تم الإخلاء',
        'towed'        => 'تم السحب',
        'driver_moved' => 'غادر السائق',
        'no_violation' => 'لا توجد مخالفة',
    ];

    protected $fillable = [
        'event_id', 'vehicle_id', 'plate_snapshot', 'plate_normalized', 'zone_id', 'incident_type',
        'description', 'lat', 'lng', 'location_accuracy', 'status', 'resolution',
        'reported_by', 'handled_by', 'closed_at', 'client_uuid',
    ];

    protected $casts = ['closed_at' => 'datetime', 'lat' => 'float', 'lng' => 'float'];

    public function event(): BelongsTo { return $this->belongsTo(Event::class); }
    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
    public function zone(): BelongsTo { return $this->belongsTo(ParkingZone::class, 'zone_id'); }
    public function reporter(): BelongsTo { return $this->belongsTo(User::class, 'reported_by'); }
    public function handler(): BelongsTo { return $this->belongsTo(User::class, 'handled_by'); }
    public function photos(): HasMany { return $this->hasMany(IncidentPhoto::class); }
    public function comments(): HasMany { return $this->hasMany(IncidentComment::class)->orderBy('id'); }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereIn('status', ['new', 'in_progress']);
    }

    /** منظم الحركة يرى بلاغاته فقط. */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        return $user->hasRole('marshal') ? $q->where('reported_by', $user->id) : $q;
    }

    public function getMapUrlAttribute(): ?string
    {
        return $this->lat !== null && $this->lng !== null
            ? 'https://www.google.com/maps?q=' . $this->lat . ',' . $this->lng
            : null;
    }
}
