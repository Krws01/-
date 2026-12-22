<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Shift;
use App\Support\ExcelExporter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ShiftController extends Controller
{
    /** لوحة الحضور والغياب لفعالية: الورديات حسب اليوم مع الحالة والتسجيل اليدوي. */
    public function index(Request $request, Event $event)
    {
        $date = $request->query('date', now()->toDateString());
        if ($date === '' || $date === 'all') {
            $date = 'all';
        } else {
            $date = $request->validate(['date' => ['required', 'date_format:Y-m-d']])['date'];
        }
        $filters = $request->validate([
            'phase' => ['nullable', Rule::in(array_keys(Shift::PHASES))],
            'zone' => ['nullable', 'integer', Rule::exists('parking_zones', 'id')->where('event_id', $event->id)],
        ]);
        $phase = $filters['phase'] ?? null;
        $zone = $filters['zone'] ?? null;

        $shifts = $event->shifts()->with(['user', 'zone', 'marker'])
            ->when($date !== 'all', fn ($q) => $q->whereDate('starts_at', $date))
            ->when($phase, fn ($q) => $q->where('phase', $phase))
            ->when($zone, fn ($q) => $q->where('zone_id', $zone))
            ->orderBy('starts_at')->get();

        $summary = $shifts->groupBy(fn (Shift $s) => $s->display_status)->map->count();

        return view('shifts.index', [
            'event'    => $event,
            'shifts'   => $shifts,
            'summary'  => $summary,
            'date'     => $date,
            'phase'    => $phase,
            'zoneId'   => $zone,
            'zones'    => $event->zones()->get(),
            'accepted' => $event->members()->where('status', 'accepted')->with('user')->get()->sortBy('user.name'),
        ]);
    }

    /** إسناد وردية لعدة أعضاء مقبولين دفعة واحدة. */
    public function store(Request $request, Event $event)
    {
        $data = $request->validate([
            'user_ids'   => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer'],
            'phase'      => ['required', Rule::in(array_keys(Shift::PHASES))],
            'zone_id'    => ['nullable', 'integer', Rule::exists('parking_zones', 'id')->where('event_id', $event->id)],
            'starts_at'  => ['required', 'date'],
            'ends_at'    => ['required', 'date', 'after:starts_at'],
        ], [
            'user_ids.required' => 'اختر عضواً واحداً على الأقل.',
            'ends_at.after'     => 'نهاية الوردية يجب أن تكون بعد بدايتها.',
            'starts_at.required'=> 'بداية الوردية مطلوبة.',
            'ends_at.required'  => 'نهاية الوردية مطلوبة.',
        ]);

        $allowed = $event->members()->where('status', 'accepted')->whereIn('user_id', $data['user_ids'])->pluck('user_id');
        $start = Carbon::parse($data['starts_at']);
        $end = Carbon::parse($data['ends_at']);
        $created = 0;

        foreach ($allowed as $userId) {
            $shift = Shift::firstOrCreate(
                ['event_id' => $event->id, 'user_id' => $userId, 'starts_at' => $start],
                ['phase' => $data['phase'], 'zone_id' => $data['zone_id'] ?? null, 'ends_at' => $end]
            );
            $created += $shift->wasRecentlyCreated ? 1 : 0;
        }

        $skipped = count($data['user_ids']) - $created;

        return back()->with('status', "تم إسناد {$created} وردية" . ($skipped > 0 ? " (تم تجاهل {$skipped}: غير مقبولين في الفعالية أو الوردية مكررة)." : '.'));
    }

    public function destroy(Shift $shift)
    {
        if ($shift->check_in_at || $shift->attendance_status !== 'scheduled') {
            return back()->withErrors(['shift' => 'لا يمكن حذف وردية سُجّل عليها حضور أو غياب.']);
        }

        $shift->delete();

        return back()->with('status', 'تم حذف الوردية.');
    }

    /** تسجيل يدوي (حاضر/متأخر/غائب/بعذر) من المشرف أو غرفة العمليات. */
    public function mark(Request $request, Shift $shift)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Shift::STATUSES))],
            'note'   => ['nullable', 'string', 'max:255'],
        ]);

        $shift->update([
            'attendance_status' => $data['status'],
            'note'              => $data['note'] ?? $shift->note,
            'marked_by'         => $request->user()->id,
        ]);

        return back()->with('status', 'تم تحديث حالة ' . $shift->user->name . ': ' . Shift::STATUSES[$data['status']]);
    }

    public function export(Event $event)
    {
        $rows = $event->shifts()->with(['user', 'zone', 'marker'])->orderBy('starts_at')->orderBy('user_id');

        $exportRows = $rows->lazy()->map(fn (Shift $s) => [
            $s->user->name, $s->user->phone, Shift::PHASES_AR[$s->phase] ?? $s->phase, $s->zone?->name,
            $s->starts_at->format('Y-m-d H:i'), $s->ends_at->format('Y-m-d H:i'),
            $s->check_in_at?->format('Y-m-d H:i'), Shift::GEO[$s->check_in_geo] ?? '',
            $s->check_out_at?->format('Y-m-d H:i'), Shift::DISPLAY[$s->display_status] ?? $s->attendance_status,
            $s->marker?->name, $s->note,
        ]);

        return ExcelExporter::download(
            'attendance-' . now()->format('Ymd-His') . '.xlsx',
            'تقرير الحضور والغياب — ' . $event->name,
            ['العضو', 'الجوال', 'المرحلة', 'المنطقة', 'بداية الوردية', 'نهاية الوردية', 'وقت الحضور', 'موقع الحضور', 'وقت الانصراف', 'الحالة', 'سجّلها', 'ملاحظة'],
            $exportRows,
        );
    }
}
