@extends('layouts.app')
@section('title', 'الورديات والحضور')
@section('content')
@php
    $inp = 'w-full rounded-xl border border-slate-300 px-3 py-2';
    $canManage = auth()->user()->hasRole('admin', 'control');
    $color = ['scheduled' => 'bg-slate-100 text-slate-700', 'present' => 'bg-green-100 text-green-800', 'late' => 'bg-yellow-100 text-yellow-800',
              'absent' => 'bg-red-100 text-red-800', 'excused' => 'bg-sky-100 text-sky-800', 'no_show' => 'bg-orange-100 text-orange-800'];
    $geoColor = ['ok' => 'text-green-700', 'outside' => 'text-red-700 font-bold', 'no_location' => 'text-orange-700', 'not_configured' => 'text-slate-400'];
@endphp

<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <div>
        <a href="{{ route('events.index') }}" class="text-sm underline text-slate-600">← الفعاليات</a>
        <h1 class="text-2xl font-extrabold">الورديات والحضور — {{ $event->name }}</h1>
    </div>
    <div class="flex gap-2">
        @if($canManage)
            <a href="{{ route('events.team', $event) }}" class="bg-white shadow rounded-xl px-4 py-3 font-bold">الفريق</a>
            <a href="{{ route('shifts.export', $event) }}" class="bg-white shadow rounded-xl px-4 py-3 font-bold">تصدير Excel</a>
        @endif
    </div>
</div>

{{-- فلتر اليوم --}}
<form method="GET" class="bg-white rounded-2xl shadow p-4 grid gap-3 sm:grid-cols-5 items-end mb-4">
    <div><label class="text-xs text-slate-500">اليوم</label>
        <input type="date" name="date" value="{{ $date === 'all' ? '' : $date }}" class="{{ $inp }}" dir="ltr"></div>
    <div><label class="text-xs text-slate-500">المرحلة</label>
        <select name="phase" class="{{ $inp }}"><option value="">الكل</option>
            @foreach(\App\Models\Shift::PHASES as $k => $l)<option value="{{ $k }}" @selected($phase === $k)>{{ $l }}</option>@endforeach</select></div>
    <div><label class="text-xs text-slate-500">المنطقة</label>
        <select name="zone" class="{{ $inp }}"><option value="">الكل</option>
            @foreach($zones as $z)<option value="{{ $z->id }}" @selected((string) $zoneId === (string) $z->id)>{{ $z->name }}</option>@endforeach</select></div>
    <div class="sm:col-span-2 flex gap-2">
        <button class="bg-slate-900 text-white rounded-xl px-5 py-2 font-bold">عرض</button>
        <a href="{{ route('shifts.index', [$event, 'date' => 'all']) }}" class="rounded-xl bg-slate-200 px-5 py-2 font-bold">كل الأيام</a>
        <a href="{{ route('shifts.index', $event) }}" class="rounded-xl bg-slate-200 px-5 py-2 font-bold">اليوم</a>
    </div>
</form>

{{-- ملخص --}}
<div class="grid grid-cols-3 sm:grid-cols-6 gap-2 mb-4 text-center">
    @foreach(\App\Models\Shift::DISPLAY as $k => $l)
        <div class="rounded-xl p-2 {{ $color[$k] }}"><div class="text-2xl font-extrabold">{{ $summary[$k] ?? 0 }}</div><div class="text-xs">{{ $l }}</div></div>
    @endforeach
</div>

{{-- الورديات --}}
<div class="bg-white rounded-2xl shadow overflow-x-auto mb-6">
    <table class="w-full text-sm min-w-[820px]">
        <thead class="bg-slate-100 text-slate-600">
            <tr><th class="p-3 text-start">العضو</th><th class="p-3 text-start">المرحلة / المنطقة</th><th class="p-3 text-start">الوردية</th>
                <th class="p-3 text-start">الحضور</th><th class="p-3 text-start">الحالة</th><th class="p-3 text-start">تسجيل يدوي</th></tr>
        </thead>
        <tbody class="divide-y">
        @forelse($shifts as $s)
            @php $ds = $s->display_status; @endphp
            <tr>
                <td class="p-3"><a href="{{ route('members.show', $s->user) }}" class="font-bold underline">{{ $s->user->name }}</a><div class="text-slate-500" dir="ltr">{{ $s->user->phone }}</div></td>
                <td class="p-3">{{ \App\Models\Shift::PHASES[$s->phase] ?? $s->phase }}<div class="text-slate-500">{{ $s->zone->name ?? '—' }}</div></td>
                <td class="p-3" dir="ltr">{{ $s->starts_at->format('m-d H:i') }} → {{ $s->ends_at->format('H:i') }}</td>
                <td class="p-3">
                    @if($s->check_in_at)
                        <div dir="ltr" class="text-start">{{ $s->check_in_at->format('H:i') }}@if($s->check_out_at) → {{ $s->check_out_at->format('H:i') }}@endif</div>
                        <div class="{{ $geoColor[$s->check_in_geo] ?? '' }}">{{ \App\Models\Shift::GEO[$s->check_in_geo] ?? '' }}</div>
                    @else <span class="text-slate-400">—</span> @endif
                </td>
                <td class="p-3"><span class="rounded-full px-3 py-1 font-bold whitespace-nowrap {{ $color[$ds] }}">{{ \App\Models\Shift::DISPLAY[$ds] }}</span>
                    @if($s->note)<div class="text-xs text-slate-500 mt-1">{{ $s->note }}</div>@endif</td>
                <td class="p-3">
                    <form method="POST" action="{{ route('shifts.mark', $s) }}" class="flex gap-1">
                        @csrf
                        <select name="status" class="rounded-lg border border-slate-300 px-2 py-1">
                            @foreach(\App\Models\Shift::STATUSES as $k => $l)<option value="{{ $k }}" @selected($s->attendance_status === $k)>{{ $l }}</option>@endforeach
                        </select>
                        <input name="note" placeholder="ملاحظة" maxlength="255" class="w-24 rounded-lg border border-slate-300 px-2 py-1">
                        <button class="bg-slate-800 text-white rounded-lg px-3 py-1">حفظ</button>
                    </form>
                    @if($canManage && !$s->check_in_at && $s->attendance_status === 'scheduled')
                        <form method="POST" action="{{ route('shifts.destroy', $s) }}" class="mt-1" data-confirm="حذف الوردية؟">@csrf @method('DELETE')<button class="text-red-700 text-xs underline">حذف الوردية</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="p-8 text-center text-slate-500">لا توجد ورديات في هذا العرض.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{-- إسناد ورديات --}}
@if($canManage)
<section class="bg-white rounded-2xl shadow p-4">
    <h2 class="text-lg font-bold mb-3">＋ إسناد وردية لأعضاء مقبولين</h2>
    @if($accepted->isEmpty())
        <p class="text-slate-500">لا يوجد أعضاء مقبولون بعد. <a class="underline font-bold" href="{{ route('events.team', $event) }}">ادعُ أعضاء أولاً</a>.</p>
    @else
    <form method="POST" action="{{ route('shifts.store', $event) }}" x-data="{ all: false }" class="space-y-3">
        @csrf
        <div class="grid gap-3 sm:grid-cols-4 items-end">
            <div><label class="text-xs text-slate-500">المرحلة *</label>
                <select name="phase" required class="{{ $inp }}">@foreach(\App\Models\Shift::PHASES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
            <div><label class="text-xs text-slate-500">المنطقة / البوابة</label>
                <select name="zone_id" class="{{ $inp }}"><option value="">— بدون —</option>@foreach($zones as $z)<option value="{{ $z->id }}">{{ $z->name }}</option>@endforeach</select></div>
            <div><label class="text-xs text-slate-500">البداية *</label><input type="datetime-local" name="starts_at" required class="{{ $inp }}" dir="ltr"></div>
            <div><label class="text-xs text-slate-500">النهاية *</label><input type="datetime-local" name="ends_at" required class="{{ $inp }}" dir="ltr"></div>
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="all" @change="$el.closest('form').querySelectorAll('input[name=&quot;user_ids[]&quot;]').forEach(c => c.checked = all)"> تحديد كل الأعضاء</label>
        <div class="grid gap-2 sm:grid-cols-3 max-h-72 overflow-y-auto">
            @foreach($accepted as $m)
                <label class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 cursor-pointer">
                    <input type="checkbox" name="user_ids[]" value="{{ $m->user_id }}" class="w-4 h-4"> {{ $m->user->name }}
                </label>
            @endforeach
        </div>
        <button class="bg-green-700 text-white rounded-xl px-6 py-3 font-bold">إسناد الوردية للمحدَّدين</button>
    </form>
    @endif
</section>
@endif
@endsection
