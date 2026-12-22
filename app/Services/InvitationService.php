<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class InvitationService
{
    /**
     * يدعو مستخدمين للفعالية. يعيد عدد الدعوات/القبولات الجديدة.
     *  - عضو مقبول أو لديه دعوة معلّقة: يُتجاهل
     *  - عضو لديه طلب انضمام معلّق: تُقبل رغبته مباشرة (الطرفان يريدان)
     *  - رُفض/سحب/استُبعد سابقاً: تُرسل له دعوة جديدة
     */
    public function invite(Event $event, array $userIds, User $by): int
    {
        $count = 0;

        DB::transaction(function () use ($event, $userIds, $by, &$count) {
            foreach (User::whereIn('id', $userIds)->where('is_active', true)->get() as $user) {
                $m = EventMember::firstOrNew(['event_id' => $event->id, 'user_id' => $user->id]);

                if ($m->exists && $m->status === 'accepted') {
                    continue;
                }
                if ($m->exists && $m->status === 'pending' && $m->origin === 'invited') {
                    continue;
                }
                if ($m->exists && $m->status === 'pending' && $m->origin === 'requested') {
                    $m->fill(['status' => 'accepted', 'decided_by' => $by->id, 'decided_at' => now()])->save();
                    $count++;
                    continue;
                }

                $m->fill([
                    'origin' => 'invited', 'status' => 'pending', 'invited_by' => $by->id,
                    'decided_by' => null, 'decided_at' => null, 'note' => null,
                ])->save();
                $count++;
            }
        });

        return $count;
    }

    /** دعوة كل الأعضاء الميدانيين النشطين (عند إنشاء فعالية بخيار «للجميع»). */
    public function inviteAllField(Event $event, User $by): int
    {
        return $this->invite($event, User::where('is_active', true)->whereIn('role', User::FIELD_ROLES)->pluck('id')->all(), $by);
    }
}
