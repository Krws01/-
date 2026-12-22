@extends('layouts.app')
@section('title', 'الفعاليات')
@section('content')
@php $inp = 'w-full rounded-xl border border-slate-300 px-3 py-2'; @endphp
<h1 class="text-2xl font-extrabold mb-2">الفعاليات</h1>
<p class="text-slate-500 mb-4">تقدر تفعّل فعالية وحدة كل مرة. شاشتا الميدان والعمليات تعرض بيانات الفعالية النشطة. ادعُ الفريق أو افتح باب طلب الانضمام.</p>

<div class="space-y-3">
@foreach($events as $e)
    <form method="POST" action="{{ route('events.update', $e) }}" class="bg-white rounded-2xl shadow p-4 grid gap-3 sm:grid-cols-6 items-end {{ $e->status==='active' ? 'ring-2 ring-green-500' : '' }}">
        @csrf @method('PUT')
        <div class="sm:col-span-2"><label class="text-xs text-slate-500">الاسم</label><input name="name" value="{{ $e->name }}" class="{{ $inp }}"></div>
        <div><label class="text-xs text-slate-500">الموقع</label><input name="location" value="{{ $e->location }}" class="{{ $inp }}"></div>
        <div><label class="text-xs text-slate-500">من</label><input type="date" name="start_date" value="{{ optional($e->start_date)->format('Y-m-d') }}" class="{{ $inp }}" dir="ltr"></div>
        <div><label class="text-xs text-slate-500">إلى</label><input type="date" name="end_date" value="{{ optional($e->end_date)->format('Y-m-d') }}" class="{{ $inp }}" dir="ltr"></div>
        <div><label class="text-xs text-slate-500">الحالة</label>
            <select name="status" class="{{ $inp }}">@foreach(\App\Models\Event::STATUSES as $k=>$l)<option value="{{ $k }}" @selected($e->status===$k)>{{ $l }}</option>@endforeach</select></div>
        <div class="sm:col-span-4"><label class="text-xs text-slate-500">وصف للأعضاء</label><input name="description" value="{{ $e->description }}" class="{{ $inp }}" maxlength="1000"></div>
        <label class="sm:col-span-2 flex items-center gap-2 pb-2"><input type="checkbox" name="accepts_requests" value="1" @checked($e->accepts_requests)> يستقبل طلبات انضمام من الأعضاء</label>
        <div class="sm:col-span-6 flex flex-wrap items-center gap-3">
            <button class="bg-slate-900 text-white rounded-xl px-5 py-2 font-bold">حفظ</button>
            <a href="{{ route('events.team', $e) }}" class="rounded-xl bg-sky-600 text-white px-5 py-2 font-bold">الفريق ({{ $e->accepted_count }}) @if($e->pending_count)<span class="text-yellow-200">· {{ $e->pending_count }} بانتظار الرد</span>@endif</a>
            <a href="{{ route('shifts.index', $e) }}" class="rounded-xl bg-emerald-700 text-white px-5 py-2 font-bold">الورديات والحضور</a>
        </div>
    </form>
@endforeach
</div>

<section class="bg-white rounded-2xl shadow p-4 mt-6">
    <h2 class="text-lg font-bold mb-3">＋ فعالية جديدة</h2>
    <form method="POST" action="{{ route('events.store') }}" class="grid gap-3 sm:grid-cols-6 items-end">
        @csrf
        <div class="sm:col-span-2"><label class="text-xs text-slate-500">الاسم</label><input name="name" required class="{{ $inp }}"></div>
        <div><label class="text-xs text-slate-500">الموقع</label><input name="location" class="{{ $inp }}"></div>
        <div><label class="text-xs text-slate-500">من</label><input type="date" name="start_date" class="{{ $inp }}" dir="ltr"></div>
        <div><label class="text-xs text-slate-500">إلى</label><input type="date" name="end_date" class="{{ $inp }}" dir="ltr"></div>
        <div><label class="text-xs text-slate-500">الحالة</label>
            <select name="status" class="{{ $inp }}">@foreach(\App\Models\Event::STATUSES as $k=>$l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
        <div class="sm:col-span-6"><label class="text-xs text-slate-500">وصف للأعضاء (اختياري)</label><input name="description" maxlength="1000" class="{{ $inp }}" placeholder="نوع الفعالية، الأيام، احتياج الفريق…"></div>

        <div class="sm:col-span-6 rounded-xl bg-slate-50 border border-slate-200 p-3 space-y-2">
            <div class="font-bold">من يشارك؟</div>
            <label class="flex items-center gap-2"><input type="radio" name="invite_mode" value="pick" checked> أختار أعضاء الفريق بعد الإنشاء</label>
            <label class="flex items-center gap-2"><input type="radio" name="invite_mode" value="all"> أرسل الدعوة لكل الأعضاء الميدانيين</label>
            <label class="flex items-center gap-2"><input type="radio" name="invite_mode" value="none"> أرسل الدعوات بعدين</label>
            <label class="flex items-center gap-2 pt-1 border-t border-slate-200"><input type="checkbox" name="accepts_requests" value="1"> السماح للأعضاء بطلب الانضمام (تظهر الفعالية لهم في «فعالياتي»)</label>
        </div>
        <div class="sm:col-span-6"><button class="bg-green-700 text-white rounded-xl px-6 py-2 font-bold">إنشاء الفعالية</button></div>
    </form>
</section>
@endsection
