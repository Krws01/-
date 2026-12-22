<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventMember;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * دليل الأعضاء مع الفلترة والترتيب حسب: تقييم المشرفين (مرتبط بفعالياتنا)،
 * سنوات الخبرة، والمعارض السابقة (المذكورة في الملف + فعالياتنا المقبول فيها).
 * الفلترة تتم في PHP عمداً لتعمل بنفس السلوك على MySQL و SQLite (عدد الفريق بالمئات).
 */
class MemberDirectory
{
    public const SORTS = [
        'rating'      => 'الأعلى تقييماً',
        'years'       => 'الأكثر خبرة (سنوات)',
        'exhibitions' => 'الأكثر معارض',
        'attended'    => 'الأكثر حضوراً',
        'name'        => 'الاسم',
    ];

    /** @return Collection<int, User> */
    public function search(array $filters, ?Event $event = null): Collection
    {
        $f = array_merge([
            'q' => '', 'min_rating' => null, 'min_years' => null, 'min_exhibitions' => null,
            'exhibition' => '', 'skill' => '', 'city' => '', 'role' => '', 'sort' => 'rating', 'show' => 'available',
        ], array_filter($filters, fn ($v) => $v !== null && $v !== ''));

        $users = User::query()
            ->where('is_active', true)
            ->whereNotNull('profile_completed_at')
            ->whereIn('role', User::FIELD_ROLES)
            ->withAvg('ratingsReceived as avg_rating', 'score')
            ->withCount([
                'ratingsReceived as ratings_count',
                'experiences as declared_count',
                'shifts as attended_count' => fn ($q) => $q->whereIn('attendance_status', ['present', 'late']),
                'shifts as absent_count'   => fn ($q) => $q->where('attendance_status', 'absent'),
            ])
            ->with([
                'experiences',
                'memberships' => fn ($q) => $q->where('status', 'accepted')->with('event:id,name'),
            ])
            ->get();

        foreach ($users as $u) {
            $u->setAttribute('avg_rating', $u->avg_rating !== null ? round((float) $u->avg_rating, 1) : null);
            $u->setAttribute('total_exhibitions', (int) $u->declared_count + $u->memberships->count());
        }

        // استبعاد من لديهم دعوة/عضوية في الفعالية الحالية
        if ($event && $f['show'] === 'available') {
            $busy = EventMember::where('event_id', $event->id)->whereIn('status', ['pending', 'accepted'])->pluck('user_id')->all();
            $users = $users->reject(fn (User $u) => in_array($u->id, $busy, true));
        }

        $has = fn (?string $hay, string $needle) => $needle === '' || mb_stripos((string) $hay, $needle) !== false;

        $users = $users->filter(function (User $u) use ($f, $has) {
            if (!$has($u->name . ' ' . $u->phone, (string) $f['q'])) return false;
            if (!empty($f['min_rating']) && ($u->avg_rating === null || $u->avg_rating < (float) $f['min_rating'])) return false;
            if (!empty($f['min_years']) && $u->experience_years < (int) $f['min_years']) return false;
            if (!empty($f['min_exhibitions']) && $u->total_exhibitions < (int) $f['min_exhibitions']) return false;
            if (!empty($f['skill']) && !in_array($f['skill'], $u->skills ?? [], true)) return false;
            if (!empty($f['role']) && $u->role !== $f['role']) return false;
            if (!empty($f['city']) && !$has($u->city, (string) $f['city'])) return false;

            if (!empty($f['exhibition'])) {
                $names = $u->experiences->pluck('exhibition_name')
                    ->merge($u->memberships->map(fn ($m) => $m->event?->name))
                    ->filter();
                if (!$names->contains(fn ($n) => $has($n, (string) $f['exhibition']))) return false;
            }

            return true;
        });

        return $users->sort(function (User $a, User $b) use ($f) {
            $cmp = match ($f['sort']) {
                'years'       => $b->experience_years <=> $a->experience_years,
                'exhibitions' => $b->total_exhibitions <=> $a->total_exhibitions,
                'attended'    => (int) $b->attended_count <=> (int) $a->attended_count,
                'name'        => strcmp($a->name, $b->name),
                default       => ($b->avg_rating ?? -1) <=> ($a->avg_rating ?? -1),
            };

            // عند التساوي: الخبرة ثم عدد التقييمات ثم الاسم
            return $cmp
                ?: ($b->experience_years <=> $a->experience_years)
                ?: ((int) $b->ratings_count <=> (int) $a->ratings_count)
                ?: strcmp($a->name, $b->name);
        })->values()->take(200);
    }
}
