<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLES = [
        'admin'      => 'أدمن',
        'control'    => 'غرفة العمليات',
        'supervisor' => 'مشرف ميداني',
        'gate'       => 'مسؤول بوابة',
        'marshal'    => 'منظم حركة',
    ];

    /** الأدوار الميدانية التي تُدعى للفعاليات. */
    public const FIELD_ROLES = ['supervisor', 'gate', 'marshal'];

    public const SKILLS = [
        'traffic_control' => 'تنظيم حركة',
        'gate'            => 'إدارة بوابات',
        'parking'         => 'إدارة مواقف',
        'loading_bay'     => 'تحميل وتنزيل',
        'camera_ops'      => 'مراقبة كاميرات / عمليات',
        'vip'             => 'ضيوف VIP',
        'crowd'           => 'إدارة حشود',
        'first_aid'       => 'إسعافات أولية',
        'supervision'     => 'إشراف ميداني',
    ];

    protected $fillable = [
        'name', 'phone', 'email', 'password', 'role', 'is_active',
        'national_id', 'birth_date', 'city', 'emergency_name', 'emergency_phone',
        'experience_years', 'skills', 'bio', 'profile_completed_at',
    ];

    protected $hidden = ['password', 'remember_token', 'national_id'];

    protected function casts(): array
    {
        return [
            'password'             => 'hashed',
            'is_active'            => 'boolean',
            'national_id'          => 'encrypted',
            'birth_date'           => 'date',
            'skills'               => 'array',
            'profile_completed_at' => 'datetime',
        ];
    }

    public function experiences(): HasMany
    {
        return $this->hasMany(UserExperience::class)->orderByDesc('year');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(EventMember::class);
    }

    public function ratingsReceived(): HasMany
    {
        return $this->hasMany(EventRating::class, 'user_id');
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class);
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isProfileComplete(): bool
    {
        return $this->profile_completed_at !== null;
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }

    public function getMaskedNationalIdAttribute(): string
    {
        $id = (string) $this->national_id;

        return $id === '' ? '—' : str_repeat('•', max(0, strlen($id) - 4)) . substr($id, -4);
    }

    /** نسبة الالتزام: الحضور ÷ (الحضور + الغياب). تحتاج withCount لـ attended_count و absent_count. */
    public function getAttendanceRateAttribute(): ?int
    {
        $attended = (int) $this->getAttribute('attended_count');
        $absent = (int) $this->getAttribute('absent_count');

        return ($attended + $absent) > 0 ? (int) round($attended / ($attended + $absent) * 100) : null;
    }
}
