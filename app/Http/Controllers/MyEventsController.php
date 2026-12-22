<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventMember;
use Illuminate\Http\Request;

class MyEventsController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $mine = EventMember::with('event')->where('user_id', $user->id)->latest('id')->get();

        $blocked = $mine->whereIn('status', ['pending', 'accepted', 'rejected', 'removed'])->pluck('event_id')->all();

        return view('my-events.index', [
            'invitations' => $mine->where('origin', 'invited')->where('status', 'pending')->filter(fn ($m) => $m->event->status !== 'closed'),
            'requests'    => $mine->where('origin', 'requested')->where('status', 'pending'),
            'accepted'    => $mine->where('status', 'accepted'),
            'declined'    => $mine->whereIn('status', ['rejected', 'withdrawn', 'removed']),
            'available'   => Event::where('accepts_requests', true)->where('status', '!=', 'closed')
                                ->whereNotIn('id', $blocked)->latest('id')->get(),
        ]);
    }

    /** العضو يقبل أو يرفض دعوة. */
    public function respond(Request $request, EventMember $member)
    {
        abort_unless($member->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'action' => ['required', 'in:accept,reject'],
            'note'   => ['nullable', 'string', 'max:500'],
        ]);

        if ($member->origin !== 'invited' || $member->status !== 'pending') {
            return back()->withErrors(['action' => 'هذه الدعوة لم تعد بانتظار ردك.']);
        }

        $member->update([
            'status'     => $data['action'] === 'accept' ? 'accepted' : 'rejected',
            'note'       => $data['note'] ?? null,
            'decided_by' => $request->user()->id,
            'decided_at' => now(),
        ]);

        return back()->with('status', $data['action'] === 'accept' ? 'تم قبول الدعوة. بانتظار توزيع الورديات.' : 'تم رفض الدعوة.');
    }

    /** العضو يطلب الانضمام لفعالية مفتوحة. */
    public function requestJoin(Request $request, Event $event)
    {
        abort_unless($event->accepts_requests && $event->status !== 'closed', 422, 'هذه الفعالية لا تستقبل طلبات انضمام.');

        $data = $request->validate(['note' => ['nullable', 'string', 'max:500']]);
        $user = $request->user();

        $m = EventMember::firstOrNew(['event_id' => $event->id, 'user_id' => $user->id]);

        if ($m->exists && in_array($m->status, ['pending', 'accepted', 'rejected', 'removed'], true)) {
            return back()->withErrors(['event' => 'لديك طلب/عضوية سابقة في هذه الفعالية.']);
        }

        $m->fill(['origin' => 'requested', 'status' => 'pending', 'note' => $data['note'] ?? null,
                  'invited_by' => null, 'decided_by' => null, 'decided_at' => null])->save();

        return back()->with('status', 'تم إرسال طلب الانضمام. بانتظار موافقة الإدارة.');
    }

    /** سحب طلب انضمام معلّق. */
    public function withdraw(Request $request, EventMember $member)
    {
        abort_unless($member->user_id === $request->user()->id, 403);

        if ($member->origin !== 'requested' || $member->status !== 'pending') {
            return back()->withErrors(['action' => 'لا يمكن سحب هذا الطلب.']);
        }

        $member->update(['status' => 'withdrawn', 'decided_at' => now(), 'decided_by' => $request->user()->id]);

        return back()->with('status', 'تم سحب الطلب.');
    }
}
