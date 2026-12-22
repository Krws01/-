<?php

namespace App\Http\Controllers;

use App\Http\Requests\MemberFilterRequest;
use App\Models\Event;
use App\Models\EventMember;
use App\Models\EventRating;
use App\Services\InvitationService;
use App\Services\MemberDirectory;
use Illuminate\Http\Request;

class EventTeamController extends Controller
{
    public function show(MemberFilterRequest $request, Event $event, MemberDirectory $directory)
    {
        $members = $event->members()->with(['user', 'inviter'])->latest('id')->get();

        return view('events.team', [
            'event'      => $event,
            'byStatus'   => $members->groupBy('status'),
            'ratings'    => EventRating::where('event_id', $event->id)->get()->keyBy('user_id'),
            'candidates' => $directory->search($request->only(MemberController::FILTER_KEYS), $event),
            'filters'    => $request->only(MemberController::FILTER_KEYS),
        ]);
    }

    /** إرسال دعوات لأعضاء مختارين. */
    public function invite(Request $request, Event $event, InvitationService $invitations)
    {
        abort_if($event->status === 'closed', 422, 'الفعالية منتهية.');

        $data = $request->validate([
            'user_ids'   => ['required', 'array', 'min:1', 'max:300'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ], ['user_ids.required' => 'اختر عضواً واحداً على الأقل.']);

        $n = $invitations->invite($event, $data['user_ids'], $request->user());

        return back()->with('status', $n > 0 ? "تم إرسال {$n} دعوة." : 'لا توجد دعوات جديدة (الأعضاء المختارون مدعوّون أو مقبولون مسبقاً).');
    }

    /** قرار الإدارة: قبول/رفض طلب انضمام، إلغاء دعوة، أو استبعاد عضو مقبول. */
    public function decide(Request $request, EventMember $member)
    {
        $data = $request->validate([
            'action' => ['required', 'in:approve,reject,cancel,remove'],
            'note'   => ['nullable', 'string', 'max:500'],
        ]);

        $by = $request->user();
        $from = [$member->origin, $member->status];

        [$ok, $newStatus, $msg] = match ($data['action']) {
            'approve' => [$from === ['requested', 'pending'], 'accepted', 'تم قبول طلب الانضمام.'],
            'reject'  => [$from === ['requested', 'pending'], 'rejected', 'تم رفض طلب الانضمام.'],
            'cancel'  => [$from === ['invited', 'pending'], 'withdrawn', 'تم إلغاء الدعوة.'],
            'remove'  => [$member->status === 'accepted', 'removed', 'تم استبعاد العضو من الفعالية.'],
        };

        if (!$ok) {
            return back()->withErrors(['action' => 'لا يمكن تنفيذ هذا الإجراء على الحالة الحالية.']);
        }

        $member->update([
            'status'     => $newStatus,
            'note'       => $data['note'] ?? $member->note,
            'decided_by' => $by->id,
            'decided_at' => now(),
        ]);

        return back()->with('status', $msg);
    }

    /** تقييم المشرف للعضو عن هذه الفعالية (1–5). */
    public function rate(Request $request, EventMember $member)
    {
        $member->load('event');
        abort_unless($member->status === 'accepted', 422, 'التقييم للأعضاء المقبولين فقط.');
        abort_if($member->event->status === 'draft', 422, 'لا يمكن التقييم قبل بدء الفعالية.');
        abort_if($member->user_id === $request->user()->id, 403, 'لا يمكنك تقييم نفسك.');

        $data = $request->validate([
            'score'   => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ], ['score.required' => 'اختر التقييم من 1 إلى 5.', 'score.between' => 'التقييم من 1 إلى 5.']);

        EventRating::updateOrCreate(
            ['event_id' => $member->event_id, 'user_id' => $member->user_id],
            ['score' => $data['score'], 'comment' => $data['comment'] ?? null, 'rated_by' => $request->user()->id]
        );

        return back()->with('status', 'تم حفظ التقييم.');
    }
}
