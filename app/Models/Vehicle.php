<?php

namespace App\Models;

use App\Support\PlateNormalizer;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    public const TYPES = [
        'car' => 'سيارة', 'bus' => 'باص', 'truck' => 'شاحنة',
        'light_truck' => 'دينا', 'equipment' => 'معدة / رافعة', 'other' => 'أخرى',
    ];

    public const CATEGORIES = [
        'loading'   => 'تصريح تحميل / تنزيل',
        'vip'       => 'VIP / إدارة',
        'supplier'  => 'مورد / مقاول',
        'emergency' => 'طوارئ / خدمات',
    ];

    public const NOTE_LEVELS = [
        'info' => 'معلومة', 'allow' => 'مسموح', 'warning' => 'تنبيه', 'deny' => 'ممنوع',
    ];

    protected $fillable = [
        'plate_number', 'vehicle_type', 'driver_name', 'driver_phone', 'organization',
        'permit_category', 'special_notes', 'note_level', 'valid_until',
        'is_inside', 'current_zone_id',
    ];

    protected $casts = ['valid_until' => 'date', 'is_inside' => 'boolean'];

    protected static function booted(): void
    {
        static::saving(function (Vehicle $v) {
            $v->plate_number     = PlateNormalizer::display($v->plate_number);
            $v->plate_normalized = PlateNormalizer::normalize($v->plate_number);
            $v->driver_phone     = Phone::normalize($v->driver_phone) ?: null;
        });
    }

    public function currentZone(): BelongsTo
    {
        return $this->belongsTo(ParkingZone::class, 'current_zone_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(VehicleMovement::class);
    }

    /** بحث بجزء من اللوحة: التطابق التام أولاً ثم البداية ثم الاحتواء. */
    public function scopeSearchPlate(Builder $query, ?string $term): Builder
    {
        $n = PlateNormalizer::normalize($term);

        if (strlen($n) < 2) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->where('plate_normalized', 'like', '%' . $n . '%')
            ->orderByRaw(
                'CASE WHEN plate_normalized = ? THEN 0 WHEN plate_normalized LIKE ? THEN 1 ELSE 2 END',
                [$n, $n . '%']
            )
            ->orderBy('plate_normalized');
    }

    public function isExpired(): bool
    {
        return $this->valid_until !== null && $this->valid_until->lt(today());
    }

    /** بطاقة نتيجة البحث. */
    public function toCard(): array
    {
        return [
            'id'             => $this->id,
            'plate'          => $this->plate_number,
            'type_label'     => self::TYPES[$this->vehicle_type] ?? $this->vehicle_type,
            'driver_name'    => $this->driver_name,
            'driver_phone'   => $this->driver_phone,
            'tel'            => Phone::telUrl($this->driver_phone),
            'wa'             => Phone::whatsappUrl($this->driver_phone),
            'organization'   => $this->organization,
            'category_label' => self::CATEGORIES[$this->permit_category] ?? $this->permit_category,
            'notes'          => $this->special_notes,
            'note_level'     => $this->note_level,
            'expired'        => $this->isExpired(),
            'valid_until'    => $this->valid_until?->format('Y-m-d'),
            'is_inside'      => $this->is_inside,
            'zone'           => $this->currentZone?->name,
        ];
    }
}
