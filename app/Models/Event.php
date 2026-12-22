<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    public const STATUSES = ['draft' => 'مسودة', 'active' => 'نشطة', 'closed' => 'منتهية'];

    protected $fillable = ['name', 'location', 'start_date', 'end_date', 'status', 'description', 'accepts_requests'];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'accepts_requests' => 'boolean'];

    public static function active(): ?self
    {
        return static::where('status', 'active')->latest('id')->first();
    }

    public function zones(): HasMany
    {
        return $this->hasMany(ParkingZone::class)->orderBy('sort_order')->orderBy('name');
    }

    public function members(): HasMany
    {
        return $this->hasMany(EventMember::class);
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(EventRating::class);
    }
}
