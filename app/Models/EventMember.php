<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventMember extends Model
{
    public const STATUSES = [
        'pending'   => 'بانتظار الرد',
        'accepted'  => 'مقبول',
        'rejected'  => 'مرفوض',
        'withdrawn' => 'مسحوب',
        'removed'   => 'مُستبعد',
    ];

    public const ORIGINS = ['invited' => 'دعوة من الإدارة', 'requested' => 'طلب انضمام'];

    protected $fillable = ['event_id', 'user_id', 'origin', 'status', 'note', 'invited_by', 'decided_by', 'decided_at'];

    protected $casts = ['decided_at' => 'datetime'];

    public function event(): BelongsTo { return $this->belongsTo(Event::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function inviter(): BelongsTo { return $this->belongsTo(User::class, 'invited_by'); }
    public function decider(): BelongsTo { return $this->belongsTo(User::class, 'decided_by'); }

    /** دعوات تنتظر رد هذا المستخدم. */
    public static function pendingInvitesFor(User $user): int
    {
        return static::where('user_id', $user->id)->where('origin', 'invited')->where('status', 'pending')
            ->whereHas('event', fn ($q) => $q->where('status', '!=', 'closed'))->count();
    }

    /** طلبات انضمام تنتظر قرار الإدارة. */
    public static function pendingRequestsCount(): int
    {
        return static::where('origin', 'requested')->where('status', 'pending')
            ->whereHas('event', fn ($q) => $q->where('status', '!=', 'closed'))->count();
    }
}
