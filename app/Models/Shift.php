<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Shift extends Model
{
    public const PHASES = ['build_up' => 'Build-up', 'live_day' => 'Live Day', 'final_day' => 'Final Day'];

    public const PHASES_AR = ['build_up' => 'مرحلة التجهيز', 'live_day' => 'يوم الفعالية', 'final_day' => 'اليوم الختامي'];

    public const STATUSES = [
        'scheduled' => 'مجدولة',
        'present'   => 'حاضر',
        'late'      => 'متأخر',
        'absent'    => 'غائب',
        'excused'   => 'غياب بعذر',
    ];

    /** حالة العرض: تضيف no_show لمن تجاوز السماحية دون تسجيل حضور والوردية لم تنتهِ. */
    public const DISPLAY = [
        'scheduled' => 'مجدولة', 'present' => 'حاضر', 'late' => 'متأخر',
        'absent' => 'غائب', 'excused' => 'غياب بعذر', 'no_show' => 'لم يسجّل الحضور',
    ];

    public const GEO = [
        'ok' => 'داخل النطاق', 'outside' => 'خارج النطاق',
        'no_location' => 'بدون موقع', 'not_configured' => 'نطاق غير محدد',
    ];

    protected $fillable = [
        'event_id', 'user_id', 'phase', 'zone_id', 'starts_at', 'ends_at',
        'check_in_at', 'check_in_lat', 'check_in_lng', 'check_in_accuracy', 'check_in_geo',
        'check_out_at', 'check_out_lat', 'check_out_lng', 'check_out_geo',
        'attendance_status', 'marked_by', 'note',
    ];

    protected $casts = [
        'starts_at' => 'datetime', 'ends_at' => 'datetime',
        'check_in_at' => 'datetime', 'check_out_at' => 'datetime',
    ];

    public function event(): BelongsTo { return $this->belongsTo(Event::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function zone(): BelongsTo { return $this->belongsTo(ParkingZone::class, 'zone_id'); }
    public function marker(): BelongsTo { return $this->belongsTo(User::class, 'marked_by'); }

    public function getDisplayStatusAttribute(): string
    {
        if ($this->attendance_status === 'scheduled' && !$this->check_in_at) {
            if (now()->gte($this->ends_at)) {
                return 'absent';
            }
            if (now()->gt($this->starts_at->copy()->addMinutes(config('ops.attendance_grace_minutes')))) {
                return 'no_show';
            }
        }

        return $this->attendance_status;
    }
}
