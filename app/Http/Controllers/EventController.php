<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Services\InvitationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EventController extends Controller
{
    public function index()
    {
        return view('events.index', [
            'events' => Event::withCount([
                'members as accepted_count' => fn ($q) => $q->where('status', 'accepted'),
                'members as pending_count'  => fn ($q) => $q->where('status', 'pending'),
            ])->latest('id')->get(),
        ]);
    }

    public function store(Request $request, InvitationService $invitations)
    {
        $data = $this->validated($request);
        $mode = $request->validate(['invite_mode' => ['nullable', 'in:none,all,pick']])['invite_mode'] ?? 'none';

        $event = Event::create($data);
        $this->ensureSingleActive($event);

        if ($mode === 'all') {
            $n = $invitations->inviteAllField($event, $request->user());

            return redirect()->route('events.team', $event)->with('status', "تم إنشاء الفعالية وإرسال {$n} دعوة لكل الأعضاء.");
        }
        if ($mode === 'pick') {
            return redirect()->route('events.team', $event)->with('status', 'تم إنشاء الفعالية. اختر الأعضاء الذين تريد دعوتهم.');
        }

        return back()->with('status', 'تمت إضافة الفعالية.');
    }

    public function update(Request $request, Event $event)
    {
        $event->update($this->validated($request));
        $this->ensureSingleActive($event);

        return back()->with('status', 'تم حفظ الفعالية.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:150'],
            'location'    => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'start_date'  => ['nullable', 'date'],
            'end_date'    => ['nullable', 'date', 'after_or_equal:start_date'],
            'status'      => ['required', Rule::in(array_keys(Event::STATUSES))],
        ], [
            'name.required'           => 'اسم الفعالية مطلوب.',
            'end_date.after_or_equal' => 'تاريخ النهاية قبل تاريخ البداية.',
        ]);

        $data['accepts_requests'] = $request->boolean('accepts_requests');

        return $data;
    }

    /** فعالية واحدة نشطة في الوقت نفسه. */
    private function ensureSingleActive(Event $event): void
    {
        if ($event->status === 'active') {
            Event::where('status', 'active')->where('id', '!=', $event->id)->update(['status' => 'closed']);
        }
    }
}
