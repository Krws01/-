@extends('layouts.app')
@section('title', 'بلاغ #'.$incident->id)
@section('content')
@php
    $u = auth()->user();
    $statusColor = ['new' => 'bg-red-100 text-red-800', 'in_progress' => 'bg-yellow-100 text-yellow-800', 'closed' => 'bg-slate-200 text-slate-700'];
    $noteColor = ['info'=>'bg-sky-100 border-sky-500 text-sky-900','allow'=>'bg-green-100 border-green-600 text-green-900','warning'=>'bg-yellow-100 border-yellow-500 text-yellow-900','deny'=>'bg-red-100 border-red-600 text-red-900'];
    $flow = \App\Support\IncidentFlow::allowed($incident->status, $u->hasRole('admin'));
    $canManage = $u->hasRole('admin', 'control', 'supervisor');
    $inp = 'w-full rounded-xl border border-slate-300 px-3 py-2';
@endphp
<div class="max-w-2xl mx-auto space-y-4">
    <a href="{{ route('incidents.index') }}" class="text-sm underline text-slate-600">← كل البلاغات</a>

    <section class="bg-white rounded-2xl shadow p-4 space-y-3">
        <div class="flex items-start justify-between gap-3">
            <div>
                <div class="text-sm text-slate-500">بلاغ #{{ $incident->id }}</div>
                <div class="text-3xl font-extrabold" dir="auto">{{ $incident->plate_snapshot ?: 'بدون لوحة' }}</div>
                <div class="text-lg font-bold text-slate-700">{{ \App\Models\Incident::TYPES[$incident->incident_type] ?? $incident->incident_type }}</div>
            </div>
            <div class="text-end space-y-1">
                <span class="inline-block rounded-full px-3 py-1 font-bold {{ $statusColor[$incident->status] }}">{{ \App\Models\Incident::STATUSES[$incident->status] }}</span>
                @if($incident->resolution)<div class="text-sm text-slate-600">{{ \App\Models\Incident::RESOLUTIONS[$incident->resolution] }}</div>@endif
            </div>
        </div>

        @if($incident->description)<p class="text-lg">{{ $incident->description }}</p>@endif

        <dl class="grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
            <div><dt class="text-slate-500">وقت البلاغ</dt><dd class="font-bold" dir="ltr">{{ $incident->created_at->format('Y-m-d H:i') }}</dd></div>
            <div><dt class="text-slate-500">المنطقة</dt><dd class="font-bold">{{ $incident->zone->name ?? '—' }}</dd></div>
            <div><dt class="text-slate-500">المُبلِّغ</dt><dd class="font-bold">{{ $incident->reporter->name ?? '—' }}</dd></div>
            <div><dt class="text-slate-500">المعالِج</dt><dd class="font-bold">{{ $incident->handler->name ?? '—' }}</dd></div>
            @if($incident->closed_at)<div><dt class="text-slate-500">وقت الإغلاق</dt><dd class="font-bold" dir="ltr">{{ $incident->closed_at->format('Y-m-d H:i') }}</dd></div>@endif
        </dl>

        @if($incident->map_url)
            <a href="{{ $incident->map_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-xl bg-slate-800 text-white px-4 py-2 font-bold">
                فتح الموقع في الخريطة @if($incident->location_accuracy)<span class="text-xs font-normal">(±{{ $incident->location_accuracy }} م)</span>@endif
            </a>
        @endif
    </section>

    @if($incident->vehicle)
    <section class="bg-white rounded-2xl shadow p-4 space-y-2">
        <div class="font-bold">بيانات المركبة المسجّلة</div>
        <div class="text-sm text-slate-700">
            {{ \App\Models\Vehicle::TYPES[$incident->vehicle->vehicle_type] ?? '' }} · {{ \App\Models\Vehicle::CATEGORIES[$incident->vehicle->permit_category] ?? '' }}
            @if($incident->vehicle->driver_name) · {{ $incident->vehicle->driver_name }}@endif
            @if($incident->vehicle->organization) — {{ $incident->vehicle->organization }}@endif
        </div>
        @if($incident->vehicle->special_notes)
            <div class="rounded-xl border-s-8 px-3 py-2 font-medium {{ $noteColor[$incident->vehicle->note_level] }}">{{ $incident->vehicle->special_notes }}</div>
        @endif
        @if($incident->vehicle->driver_phone)
            <div class="grid grid-cols-2 gap-2">
                <a href="{{ \App\Support\Phone::telUrl($incident->vehicle->driver_phone) }}" class="h-12 flex items-center justify-center rounded-xl bg-slate-800 text-white font-bold">اتصال بالسائق</a>
                <a href="{{ \App\Support\Phone::whatsappUrl($incident->vehicle->driver_phone) }}" target="_blank" rel="noopener" class="h-12 flex items-center justify-center rounded-xl bg-emerald-600 text-white font-bold">واتساب</a>
            </div>
        @endif
    </section>
    @endif

    @if($incident->photos->count())
    <section class="bg-white rounded-2xl shadow p-4">
        <div class="font-bold mb-2">الصور</div>
        <div class="grid grid-cols-2 gap-2">
            @foreach($incident->photos as $p)
                <a href="{{ route('incidents.photo', $p) }}" target="_blank" rel="noopener">
                    <img src="{{ route('incidents.photo', $p) }}" loading="lazy" alt="صورة البلاغ" class="w-full aspect-square object-cover rounded-xl bg-slate-200">
                </a>
            @endforeach
        </div>
    </section>
    @endif

    @if($canManage && $flow)
    <section class="bg-white rounded-2xl shadow p-4 space-y-4">
        <div class="font-bold">متابعة المعالجة</div>

        @if(in_array('in_progress', $flow))
            <form method="POST" action="{{ route('incidents.status', $incident) }}" class="space-y-2">
                @csrf <input type="hidden" name="status" value="in_progress">
                <input name="note" maxlength="500" class="{{ $inp }}" placeholder="{{ $incident->status === 'closed' ? 'سبب إعادة الفتح' : 'ملاحظة (مثال: تم إرسال السطحة)' }}">
                <button class="w-full h-12 rounded-xl bg-yellow-500 text-white font-extrabold">{{ $incident->status === 'closed' ? 'إعادة فتح البلاغ' : 'بدء المعالجة / إرسال السطحة أو المشرف' }}</button>
            </form>
        @endif

        @if(in_array('closed', $flow))
            <form method="POST" action="{{ route('incidents.status', $incident) }}" class="space-y-2">
                @csrf <input type="hidden" name="status" value="closed">
                <select name="resolution" required class="{{ $inp }}">
                    <option value="">— نتيجة المعالجة —</option>
                    @foreach(\App\Models\Incident::RESOLUTIONS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                </select>
                <input name="note" maxlength="500" class="{{ $inp }}" placeholder="ملاحظة الإغلاق (اختياري)">
                <button class="w-full h-12 rounded-xl bg-green-700 text-white font-extrabold">إغلاق البلاغ</button>
            </form>
        @endif
    </section>
    @endif

    <section class="bg-white rounded-2xl shadow p-4 space-y-3">
        <div class="font-bold">السجل الزمني</div>
        <ol class="space-y-2">
            @foreach($incident->comments as $c)
                <li class="rounded-xl px-3 py-2 {{ $c->type === 'status' ? 'bg-slate-100' : 'bg-sky-50 border border-sky-200' }}">
                    <div class="text-sm text-slate-500 flex justify-between"><span>{{ $c->user->name ?? '—' }}</span><span dir="ltr">{{ $c->created_at->format('Y-m-d H:i') }}</span></div>
                    <div class="{{ $c->type === 'status' ? 'font-bold' : '' }}">{{ $c->body }}</div>
                </li>
            @endforeach
        </ol>
        <form method="POST" action="{{ route('incidents.comments', $incident) }}" class="flex gap-2">
            @csrf
            <input name="body" required maxlength="1000" class="flex-1 {{ $inp }}" placeholder="إضافة تعليق">
            <button class="bg-slate-900 text-white rounded-xl px-5 font-bold">إرسال</button>
        </form>
        <p class="text-xs text-slate-500">البلاغات لا تُحذف ولا يُعدَّل نصها بعد الإرسال؛ تُضاف إليها تعليقات وتغييرات حالة فقط.</p>
    </section>
</div>
@endsection
