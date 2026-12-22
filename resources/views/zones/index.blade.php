@extends('layouts.app')
@section('title', 'المناطق')
@section('content')
<h1 class="text-2xl font-extrabold mb-1">المواقف ومناطق التحميل</h1>
@if(!$event)
    <div class="rounded-xl bg-yellow-100 border border-yellow-400 p-4">لا توجد فعالية نشطة. <a class="underline font-bold" href="{{ route('events.index') }}">فعّل فعالية أولاً</a>.</div>
@else
<p class="text-slate-500 mb-4">الفعالية النشطة: <b>{{ $event->name }}</b></p>

@php $inp = 'w-full rounded-xl border border-slate-300 px-3 py-2'; @endphp

<div class="space-y-3">
@foreach($zones as $z)
    <section class="bg-white rounded-2xl shadow p-4">
        <form method="POST" action="{{ route('zones.update', $z) }}" class="grid gap-3 sm:grid-cols-6 items-end">
            @csrf @method('PUT')
            <div class="sm:col-span-2"><label class="text-xs text-slate-500">الاسم</label><input name="name" value="{{ $z->name }}" class="{{ $inp }}"></div>
            <div><label class="text-xs text-slate-500">الرمز</label><input name="code" value="{{ $z->code }}" dir="ltr" class="{{ $inp }}"></div>
            <div><label class="text-xs text-slate-500">النوع</label>
                <select name="zone_type" class="{{ $inp }}">
                    @foreach(\App\Models\ParkingZone::TYPES as $k => $l)<option value="{{ $k }}" @selected($z->zone_type===$k)>{{ $l }}</option>@endforeach
                </select></div>
            <div><label class="text-xs text-slate-500">السعة</label><input type="number" min="0" name="capacity" value="{{ $z->capacity }}" class="{{ $inp }}"></div>
            <div><label class="text-xs text-slate-500">تنبيه عند %</label><input type="number" min="1" max="100" name="alert_threshold" value="{{ $z->alert_threshold }}" class="{{ $inp }}"></div>
            <input type="hidden" name="sort_order" value="{{ $z->sort_order }}">
            <div class="sm:col-span-6 grid gap-3 grid-cols-2 sm:grid-cols-4 items-end rounded-xl bg-slate-50 p-3">
                <div class="col-span-2 sm:col-span-4 text-xs text-slate-500">نطاق تسجيل الحضور (Geo-fence): موقع المنطقة ونصف القطر بالمتر</div>
                <div><label class="text-xs text-slate-500">خط العرض</label><input name="lat" value="{{ $z->lat }}" dir="ltr" class="{{ $inp }}"></div>
                <div><label class="text-xs text-slate-500">خط الطول</label><input name="lng" value="{{ $z->lng }}" dir="ltr" class="{{ $inp }}"></div>
                <div><label class="text-xs text-slate-500">نصف القطر (م)</label><input type="number" min="10" max="5000" name="radius_m" value="{{ $z->radius_m }}" class="{{ $inp }}"></div>
                <button type="button" data-geolocate class="rounded-xl bg-slate-700 text-white px-3 py-2 font-bold">تحديد موقعي الحالي</button>
            </div>
            <div class="sm:col-span-6 flex items-center gap-3">
                <button class="bg-slate-900 text-white rounded-xl px-5 py-2 font-bold">حفظ</button>
                <span class="text-sm text-slate-500">العدد الحالي: <b>{{ $z->current_count }}</b></span>
            </div>
        </form>
        <form method="POST" action="{{ route('zones.destroy', $z) }}" class="mt-2" data-confirm="حذف المنطقة {{ $z->name }} وكل حركاتها؟">
            @csrf @method('DELETE') <button class="text-red-700 text-sm underline">حذف المنطقة</button>
        </form>
    </section>
@endforeach
</div>

<section class="bg-white rounded-2xl shadow p-4 mt-6">
    <h2 class="text-lg font-bold mb-3">＋ منطقة جديدة</h2>
    <form method="POST" action="{{ route('zones.store') }}" class="grid gap-3 sm:grid-cols-6 items-end">
        @csrf
        <div class="sm:col-span-2"><label class="text-xs text-slate-500">الاسم</label><input name="name" required class="{{ $inp }}" placeholder="مواقف الزوار - C"></div>
        <div><label class="text-xs text-slate-500">الرمز</label><input name="code" required dir="ltr" class="{{ $inp }}" placeholder="VIS-C"></div>
        <div><label class="text-xs text-slate-500">النوع</label>
            <select name="zone_type" class="{{ $inp }}">@foreach(\App\Models\ParkingZone::TYPES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
        <div><label class="text-xs text-slate-500">السعة</label><input type="number" min="0" name="capacity" required class="{{ $inp }}"></div>
        <div><label class="text-xs text-slate-500">تنبيه عند %</label><input type="number" min="1" max="100" name="alert_threshold" value="80" required class="{{ $inp }}"></div>
        <div class="sm:col-span-6 grid gap-3 grid-cols-2 sm:grid-cols-4 items-end rounded-xl bg-slate-50 p-3">
            <div class="col-span-2 sm:col-span-4 text-xs text-slate-500">نطاق تسجيل الحضور (اختياري): موقع المنطقة ونصف القطر</div>
            <div><label class="text-xs text-slate-500">خط العرض</label><input name="lat" dir="ltr" class="{{ $inp }}"></div>
            <div><label class="text-xs text-slate-500">خط الطول</label><input name="lng" dir="ltr" class="{{ $inp }}"></div>
            <div><label class="text-xs text-slate-500">نصف القطر (م)</label><input type="number" min="10" max="5000" name="radius_m" class="{{ $inp }}"></div>
            <button type="button" data-geolocate class="rounded-xl bg-slate-700 text-white px-3 py-2 font-bold">تحديد موقعي الحالي</button>
        </div>
        <div class="sm:col-span-6"><button class="bg-green-700 text-white rounded-xl px-6 py-2 font-bold">إضافة المنطقة</button></div>
    </form>
</section>
@endif
@endsection

@push('scripts')
<script nonce="{{ $cspNonce }}">
function fillGeo(btn) {
    if (!window.isSecureContext || !navigator.geolocation) return alert('تحديد الموقع يتطلب HTTPS. أدخل الإحداثيات يدوياً (انسخها من خرائط Google).');
    const f = btn.closest('form');
    navigator.geolocation.getCurrentPosition(p => {
        f.querySelector('[name=lat]').value = p.coords.latitude.toFixed(7);
        f.querySelector('[name=lng]').value = p.coords.longitude.toFixed(7);
        if (!f.querySelector('[name=radius_m]').value) f.querySelector('[name=radius_m]').value = 100;
    }, () => alert('تعذّر تحديد الموقع'), { enableHighAccuracy: true, timeout: 15000 });
}
</script>
@endpush
