@extends('layouts.app')
@section('title', $vehicle->exists ? 'تعديل مركبة' : 'إضافة مركبة')
@section('content')
@php $isEdit = $vehicle->exists; @endphp
<div class="max-w-2xl mx-auto bg-white rounded-2xl shadow p-5">
    <h1 class="text-2xl font-extrabold mb-4">{{ $isEdit ? 'تعديل بيانات المركبة' : 'إضافة مركبة وسائق' }}</h1>

    <form method="POST" action="{{ $isEdit ? route('vehicles.update', $vehicle) : route('vehicles.store') }}"
          x-data="{ level: '{{ old('note_level', $vehicle->note_level) }}' }" class="grid gap-4 sm:grid-cols-2">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <div class="sm:col-span-2">
            <label class="block mb-1 font-medium">رقم اللوحة وحروفها *</label>
            <input name="plate_number" value="{{ old('plate_number', $vehicle->plate_number) }}" required dir="auto"
                   class="w-full rounded-xl border-2 border-slate-300 px-4 py-3 text-xl font-bold" placeholder="مثال: ح ص ب 1234">
            <p class="text-xs text-slate-500 mt-1">البحث يقبل اختلاف المسافات والأرقام والحروف العربية والإنجليزية.</p>
        </div>

        <div>
            <label class="block mb-1 font-medium">اسم السائق</label>
            <input name="driver_name" value="{{ old('driver_name', $vehicle->driver_name) }}" class="w-full rounded-xl border border-slate-300 px-3 py-3">
        </div>
        <div>
            <label class="block mb-1 font-medium">رقم الجوال</label>
            <input name="driver_phone" value="{{ old('driver_phone', $vehicle->driver_phone) }}" inputmode="tel" dir="ltr"
                   class="w-full rounded-xl border border-slate-300 px-3 py-3 text-start" placeholder="05xxxxxxxx">
        </div>

        <div>
            <label class="block mb-1 font-medium">نوع المركبة *</label>
            <select name="vehicle_type" class="w-full rounded-xl border border-slate-300 px-3 py-3">
                @foreach(\App\Models\Vehicle::TYPES as $k => $label)
                    <option value="{{ $k }}" @selected(old('vehicle_type', $vehicle->vehicle_type) === $k)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block mb-1 font-medium">تصنيف الدخول *</label>
            <select name="permit_category" class="w-full rounded-xl border border-slate-300 px-3 py-3">
                @foreach(\App\Models\Vehicle::CATEGORIES as $k => $label)
                    <option value="{{ $k }}" @selected(old('permit_category', $vehicle->permit_category) === $k)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block mb-1 font-medium">الجهة / الشركة</label>
            <input name="organization" value="{{ old('organization', $vehicle->organization) }}" class="w-full rounded-xl border border-slate-300 px-3 py-3">
        </div>
        <div>
            <label class="block mb-1 font-medium">صلاحية التصريح حتى</label>
            <input type="date" name="valid_until" value="{{ old('valid_until', optional($vehicle->valid_until)->format('Y-m-d')) }}"
                   class="w-full rounded-xl border border-slate-300 px-3 py-3" dir="ltr">
        </div>

        <div class="sm:col-span-2 rounded-2xl border-2 p-4 space-y-3"
             :class="{ 'border-sky-400 bg-sky-50': level==='info', 'border-green-500 bg-green-50': level==='allow',
                       'border-yellow-500 bg-yellow-50': level==='warning', 'border-red-500 bg-red-50': level==='deny' }">
            <div class="font-bold">ملاحظات وصلاحيات خاصة</div>
            <textarea name="special_notes" rows="3" class="w-full rounded-xl border border-slate-300 px-3 py-3"
                      placeholder="مثال: سيارة مدير المعرض — يُسمح بالتجول بحرية داخل المسارات المحددة دون إيقاف">{{ old('special_notes', $vehicle->special_notes) }}</textarea>
            <div>
                <label class="block mb-1 text-sm">لون/مستوى الملاحظة عند البحث</label>
                <select name="note_level" x-model="level" class="w-full rounded-xl border border-slate-300 px-3 py-3">
                    @foreach(\App\Models\Vehicle::NOTE_LEVELS as $k => $label)
                        <option value="{{ $k }}">{{ $label }}</option>
                    @endforeach
                </select>
                <p class="text-xs text-slate-500 mt-1">«ممنوع» يطلب تأكيداً إضافياً من المشرف قبل تسجيل الدخول.</p>
            </div>
        </div>

        <div class="sm:col-span-2 flex gap-3">
            <button class="flex-1 bg-slate-900 text-white rounded-xl py-3 text-lg font-bold">{{ $isEdit ? 'حفظ التعديلات' : 'إضافة' }}</button>
            <a href="{{ route('vehicles.index') }}" class="rounded-xl bg-slate-200 px-6 py-3 font-bold flex items-center">إلغاء</a>
        </div>
    </form>
</div>
@endsection
