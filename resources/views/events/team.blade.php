@extends('layouts.app')
@section('title', 'فريق '.$event->name)
@section('content')
@php
    $inp = 'w-full rounded-xl border border-slate-300 px-3 py-2';
    $requests = ($byStatus['pending'] ?? collect())->where('origin', 'requested');
    $invites  = ($byStatus['pending'] ?? collect())->where('origin', 'invited');
    $accepted = $byStatus['accepted'] ?? collect();
    $others   = collect(['rejected', 'withdrawn', 'removed'])->flatMap(fn ($s) => $byStatus[$s] ?? collect());
    $canRate  = auth()->user()->hasRole('admin', 'control', 'supervisor') && $event->status !== 'draft';
    $wa = function ($user) use ($event) {
        $text = "دعوة للمشاركة في فعالية «{$event->name}». افتح التطبيق وادخل إلى «فعالياتي» للقبول أو الرفض: " . url('/my-events');
        $base = \App\Support\Phone::whatsappUrl($user->phone);
        return $base ? $base . '?text=' . rawurlencode($text) : null;
    };
@endphp

<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <div>
        <a href="{{ route('events.index') }}" class="text-sm underline text-slate-600">← الفعاليات</a>
        <h1 class="text-2xl font-extrabold">فريق: {{ $event->name }}</h1>
        <div class="text-sm text-slate-500">
            {{ \App\Models\Event::STATUSES[$event->status] }} ·
            {{ $event->accepts_requests ? 'يستقبل طلبات الانضمام' : 'بالدعوة فقط' }}
        </div>
    </div>
    <a href="{{ route('shifts.index', $event) }}" class="rounded-xl bg-emerald-700 text-white px-5 py-3 font-bold">الورديات والحضور</a>
</div>

{{-- طلبات الانضمام --}}
@if($requests->count())
<section class="bg-white rounded-2xl shadow p-4 mb-4 ring-2 ring-yellow-400">
    <h2 class="text-lg font-extrabold mb-3">طلبات انضمام تنتظر قرارك ({{ $requests->count() }})</h2>
    <div class="space-y-3">
    @foreach($requests as $m)
        <div class="rounded-xl border border-slate-200 p-3 space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <a href="{{ route('members.show', $m->user) }}" class="font-extrabold underline">{{ $m->user->name }}</a>
                <span class="text-sm text-slate-500" dir="ltr">{{ $m->user->phone }}</span>
            </div>
            @include('members._summary', ['m' => $m->user->loadAvg('ratingsReceived as avg_rating', 'score')->loadCount(['ratingsReceived as ratings_count', 'experiences as total_exhibitions',
                'shifts as attended_count' => fn ($q) => $q->whereIn('attendance_status', ['present', 'late']), 'shifts as absent_count' => fn ($q) => $q->where('attendance_status', 'absent')])])
            @if($m->note)<p class="text-slate-700 bg-slate-50 rounded-lg px-3 py-2">«{{ $m->note }}»</p>@endif
            <form method="POST" action="{{ route('event-members.decide', $m) }}" class="flex flex-wrap gap-2">
                @csrf
                <input name="note" maxlength="500" placeholder="ملاحظة (اختياري)" class="flex-1 min-w-[10rem] {{ $inp }}">
                <button name="action" value="approve" class="bg-green-700 text-white rounded-xl px-5 py-2 font-bold">قبول</button>
                <button name="action" value="reject" class="bg-red-600 text-white rounded-xl px-5 py-2 font-bold">رفض</button>
            </form>
        </div>
    @endforeach
    </div>
</section>
@endif

{{-- المقبولون + التقييم --}}
<section class="bg-white rounded-2xl shadow p-4 mb-4">
    <h2 class="text-lg font-extrabold mb-1">المقبولون ({{ $accepted->count() }})</h2>
    @if($canRate)<p class="text-sm text-slate-500 mb-3">التقييم خاص بهالفعالية ويُضاف لمتوسط العضو في ملفه.</p>@endif
    <div class="space-y-3">
    @forelse($accepted as $m)
        @php $r = $ratings[$m->user_id] ?? null; @endphp
        <div class="rounded-xl border border-slate-200 p-3 space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <a href="{{ route('members.show', $m->user) }}" class="font-extrabold underline">{{ $m->user->name }}</a>
                <span class="text-sm text-slate-500">{{ $m->user->role_label }} · <span dir="ltr">{{ $m->user->phone }}</span></span>
            </div>
            @if($canRate && $m->user_id !== auth()->id())
                <form method="POST" action="{{ route('event-members.rating', $m) }}" class="flex flex-wrap items-center gap-2">
                    @csrf
                    <select name="score" required class="rounded-xl border border-slate-300 px-3 py-2">
                        <option value="">التقييم…</option>
                        @foreach([5 => 'ممتاز', 4 => 'جيد جداً', 3 => 'جيد', 2 => 'مقبول', 1 => 'ضعيف'] as $v => $l)
                            <option value="{{ $v }}" @selected($r && $r->score === $v)>{{ str_repeat('★', $v) }} {{ $l }}</option>
                        @endforeach
                    </select>
                    <input name="comment" value="{{ $r->comment ?? '' }}" maxlength="500" placeholder="ملاحظة على الأداء (تظهر للإدارة والإشراف فقط)" class="flex-1 min-w-[10rem] {{ $inp }}">
                    <button class="bg-amber-500 text-white rounded-xl px-4 py-2 font-bold">{{ $r ? 'تعديل التقييم' : 'حفظ التقييم' }}</button>
                </form>
            @elseif($r)
                <div class="text-amber-600 font-bold">{{ str_repeat('★', $r->score) }}{{ str_repeat('☆', 5 - $r->score) }}</div>
            @endif
            @if(auth()->user()->hasRole('admin', 'control'))
            <form method="POST" action="{{ route('event-members.decide', $m) }}" data-confirm="استبعاد {{ $m->user->name }} من الفعالية؟">
                @csrf <button name="action" value="remove" class="text-red-700 text-sm underline">استبعاد من الفعالية</button>
            </form>
            @endif
        </div>
    @empty
        <p class="text-slate-500">لا يوجد أعضاء مقبولون بعد.</p>
    @endforelse
    </div>
</section>

{{-- دعوات معلّقة --}}
@if($invites->count())
<section class="bg-white rounded-2xl shadow p-4 mb-4">
    <h2 class="text-lg font-extrabold mb-3">⏳ دعوات بانتظار رد العضو ({{ $invites->count() }})</h2>
    <div class="divide-y">
    @foreach($invites as $m)
        <div class="py-2 flex flex-wrap items-center justify-between gap-2">
            <div><b>{{ $m->user->name }}</b> <span class="text-sm text-slate-500" dir="ltr">{{ $m->user->phone }}</span></div>
            <div class="flex items-center gap-3 text-sm">
                @if($link = $wa($m->user))<a href="{{ $link }}" target="_blank" rel="noopener" class="rounded-lg bg-emerald-600 text-white px-3 py-1 font-bold">تذكير واتساب</a>@endif
                <form method="POST" action="{{ route('event-members.decide', $m) }}">@csrf <button name="action" value="cancel" class="text-red-700 underline">إلغاء الدعوة</button></form>
            </div>
        </div>
    @endforeach
    </div>
</section>
@endif

{{-- ترشيح ودعوة --}}
@if($event->status !== 'closed')
<section class="space-y-3 mb-4">
    <h2 class="text-lg font-extrabold">ترشيح أعضاء ودعوتهم</h2>
    @include('members._filters', ['filters' => $filters, 'action' => route('events.team', $event), 'withShow' => true])

    <form method="POST" action="{{ route('events.invite', $event) }}" x-data="{ all: false }" class="bg-white rounded-2xl shadow p-4 space-y-3">
        @csrf
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="font-bold">{{ $candidates->count() }} عضو مطابق</div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="all" @change="$el.closest('form').querySelectorAll('input[name=&quot;user_ids[]&quot;]').forEach(c => c.checked = all)"> تحديد الكل</label>
        </div>
        <div class="divide-y max-h-[32rem] overflow-y-auto">
        @forelse($candidates as $c)
            <label class="flex items-start gap-3 py-3 cursor-pointer">
                <input type="checkbox" name="user_ids[]" value="{{ $c->id }}" class="mt-1.5 w-5 h-5">
                <div class="flex-1 space-y-1">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-extrabold">{{ $c->name }}</span>
                        <span class="text-xs text-slate-500">{{ $c->role_label }}@if($c->city) · {{ $c->city }}@endif</span>
                    </div>
                    @include('members._summary', ['m' => $c])
                    @if($c->skills)<div class="text-xs text-slate-500">{{ collect($c->skills)->map(fn ($s) => \App\Models\User::SKILLS[$s] ?? $s)->implode(' · ') }}</div>@endif
                </div>
            </label>
        @empty
            <p class="py-6 text-center text-slate-500">لا يوجد أعضاء مطابقون للفلترة.</p>
        @endforelse
        </div>
        <button class="w-full h-12 rounded-xl bg-sky-600 text-white font-extrabold">إرسال دعوة للمحدَّدين</button>
    </form>
</section>
@endif

@if($others->count())
<details class="bg-white rounded-2xl shadow p-4">
    <summary class="font-bold cursor-pointer">السجل: مرفوض / مسحوب / مستبعد ({{ $others->count() }})</summary>
    <div class="mt-3 divide-y text-sm">
        @foreach($others as $m)
            <div class="py-2 flex flex-wrap justify-between gap-2">
                <span><b>{{ $m->user->name }}</b> — {{ \App\Models\EventMember::ORIGINS[$m->origin] }}</span>
                <span class="text-slate-500">{{ \App\Models\EventMember::STATUSES[$m->status] }}@if($m->note) · «{{ $m->note }}»@endif</span>
            </div>
        @endforeach
    </div>
</details>
@endif
@endsection
