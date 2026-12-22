@extends('layouts.app')
@section('title', 'حضوري')
@section('content')
@php
    $color = ['scheduled' => 'bg-slate-100 text-slate-700', 'present' => 'bg-green-100 text-green-800', 'late' => 'bg-yellow-100 text-yellow-800',
              'absent' => 'bg-red-100 text-red-800', 'excused' => 'bg-sky-100 text-sky-800', 'no_show' => 'bg-orange-100 text-orange-800'];
@endphp
<div class="max-w-2xl mx-auto space-y-5" x-data="attendanceApp()" x-cloak>
    <h1 class="text-2xl font-extrabold">حضوري</h1>

    <div x-show="msg" class="rounded-xl px-4 py-3 font-medium whitespace-pre-line" :class="ok ? 'bg-green-100 text-green-900 border border-green-400' : 'bg-red-100 text-red-900 border border-red-400'" x-text="msg"></div>
    <div x-show="warn" class="rounded-xl bg-yellow-100 text-yellow-900 border border-yellow-400 px-4 py-3 font-medium" x-text="warn"></div>
    @unless(request()->secure() || in_array(request()->getHost(), ['localhost', '127.0.0.1']))
        <div class="rounded-xl bg-orange-100 text-orange-900 border border-orange-300 px-4 py-3 text-sm">تنبيه: اتصال الصفحة غير آمن (HTTP)، لذلك ما نقدر نحدد موقعك. بيتسجل حضورك بدون موقع.</div>
    @endunless

    <section class="space-y-3">
        <h2 class="font-extrabold text-lg">القادمة والجارية</h2>
        @forelse($upcoming as $s)
            @php $state = \App\Support\AttendanceRules::windowState($s->starts_at, $s->ends_at, now(), $early); @endphp
            <div class="bg-white rounded-2xl shadow p-4 space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="text-lg font-extrabold">{{ $s->event->name }}</div>
                        <div class="text-slate-700">{{ \App\Models\Shift::PHASES[$s->phase] ?? $s->phase }} · {{ $s->zone->name ?? 'بدون منطقة' }}</div>
                        <div class="text-sm text-slate-500" dir="ltr">{{ $s->starts_at->format('Y-m-d H:i') }} → {{ $s->ends_at->format('H:i') }}</div>
                    </div>
                    @php $displayStatus = $s->display_status; @endphp
                    <span class="rounded-full px-3 py-1 text-sm font-bold whitespace-nowrap {{ $color[$displayStatus] }}">{{ \App\Models\Shift::DISPLAY[$displayStatus] }}</span>
                </div>

                @if($s->check_in_at)
                    <div class="text-sm text-slate-600">حضور: <b dir="ltr">{{ $s->check_in_at->format('H:i') }}</b>@if($s->check_out_at) · انصراف: <b dir="ltr">{{ $s->check_out_at->format('H:i') }}</b>@endif</div>
                    @unless($s->check_out_at)
                        <button @click="act({{ $s->id }}, 'check-out', $event)" class="w-full h-14 rounded-xl bg-red-600 text-white text-lg font-extrabold">تسجيل الانصراف</button>
                    @endunless
                @elseif(in_array($s->attendance_status, ['absent', 'excused']))
                    <p class="text-slate-500">لا يمكن التسجيل. تواصل مع المشرف.</p>
                @elseif($state === 'too_early')
                    <p class="text-slate-500">يفتح تسجيل الحضور قبل البداية بـ {{ $early }} دقيقة ({{ $s->starts_at->copy()->subMinutes($early)->format('H:i') }}).</p>
                @elseif($state === 'ended')
                    <p class="text-red-700">انتهت الوردية دون تسجيل — تواصل مع المشرف.</p>
                @else
                    <button @click="act({{ $s->id }}, 'check-in', $event)" class="w-full h-16 rounded-2xl bg-green-600 active:bg-green-700 text-white text-xl font-extrabold">تسجيل الحضور</button>
                    <p class="text-xs text-slate-500">يُسمح بالتأخر حتى {{ $grace }} دقيقة بعد البداية دون احتسابه تأخراً.</p>
                @endif
            </div>
        @empty
            <p class="bg-white rounded-2xl shadow p-4 text-slate-500">ما عندك ورديات قادمة. بتظهر هنا إذا انقبلت بفعالية وانسندت لك وردية.</p>
        @endforelse
    </section>

    @if($past->count())
    <section class="space-y-2">
        <h2 class="font-extrabold text-lg">السجل</h2>
        <div class="bg-white rounded-2xl shadow divide-y">
            @foreach($past as $s)
                <div class="p-3 flex flex-wrap items-center justify-between gap-2 text-sm">
                    <div><b>{{ $s->event->name }}</b> · {{ \App\Models\Shift::PHASES[$s->phase] ?? '' }}<div class="text-slate-500" dir="ltr">{{ $s->starts_at->format('Y-m-d H:i') }}</div></div>
                    @php $displayStatus = $s->display_status; @endphp
                    <span class="rounded-full px-3 py-1 font-bold {{ $color[$displayStatus] }}">{{ \App\Models\Shift::DISPLAY[$displayStatus] }}</span>
                </div>
            @endforeach
        </div>
    </section>
    @endif
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce }}">
function attendanceApp() {
    const csrf = document.querySelector('meta[name=csrf-token]').content;
    const getPos = () => new Promise(resolve => {
        if (!window.isSecureContext || !navigator.geolocation) return resolve(null);
        navigator.geolocation.getCurrentPosition(
            p => resolve({ lat: p.coords.latitude, lng: p.coords.longitude, accuracy: Math.round(p.coords.accuracy) }),
            () => resolve(null), { enableHighAccuracy: true, timeout: 5000, maximumAge: 5000 });
    });
    return {
        msg: '', warn: '', ok: true,
        async act(id, kind, ev) {
            const btn = ev.currentTarget; btn.disabled = true; this.ok = true; this.warn = ''; this.msg = 'جاري تحديد موقعك وتسجيل العملية…';
            const pos = await getPos();
            try {
                const res = await fetch(`/shifts/${id}/${kind}`, { method: 'POST', credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify(pos || {}) });
                let data = {}; try { data = await res.json(); } catch (e) {}
                this.ok = res.ok && data.ok;
                this.msg = data.message || (this.ok ? 'تم.' : 'تعذّر التسجيل، حاول مرة أخرى.');
                if (this.ok) { this.warn = data.warning || ''; setTimeout(() => location.reload(), this.warn ? 3500 : 1200); return; }
            } catch (e) { this.ok = false; this.msg = 'لا يوجد اتصال — لم تُسجَّل العملية. أعد المحاولة عند عودة الشبكة.'; }
            btn.disabled = false;
        },
    };
}
</script>
@endpush
