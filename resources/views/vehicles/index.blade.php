@extends('layouts.app')
@section('title', 'المركبات')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <h1 class="text-2xl font-extrabold">سجل المركبات والسائقين</h1>
    <a href="{{ route('vehicles.create') }}" class="bg-slate-900 text-white rounded-xl px-5 py-3 font-bold">＋ إضافة مركبة</a>
</div>

<form method="GET" class="mb-4 flex gap-2">
    <input name="q" value="{{ $q }}" placeholder="بحث برقم اللوحة (جزء من الحروف أو الأرقام)" autofocus
           class="flex-1 rounded-xl border-2 border-slate-300 px-4 py-3 text-lg">
    <button class="bg-slate-700 text-white rounded-xl px-5 font-bold">بحث</button>
</form>

<div class="bg-white rounded-2xl shadow overflow-x-auto">
    <table class="w-full text-sm min-w-[720px]">
        <thead class="bg-slate-100 text-slate-600 text-start">
            <tr>
                <th class="p-3 text-start">اللوحة</th><th class="p-3 text-start">النوع</th><th class="p-3 text-start">السائق</th>
                <th class="p-3 text-start">الجوال</th><th class="p-3 text-start">التصنيف</th><th class="p-3 text-start">الملاحظات</th>
                <th class="p-3 text-start">الحالة</th><th class="p-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y">
        @forelse($vehicles as $v)
            @php
                $noteColor = ['info'=>'bg-sky-100 text-sky-900','allow'=>'bg-green-100 text-green-900','warning'=>'bg-yellow-100 text-yellow-900','deny'=>'bg-red-100 text-red-900'][$v->note_level];
            @endphp
            <tr>
                <td class="p-3 font-extrabold text-base" dir="auto">{{ $v->plate_number }}</td>
                <td class="p-3">{{ \App\Models\Vehicle::TYPES[$v->vehicle_type] ?? $v->vehicle_type }}</td>
                <td class="p-3">{{ $v->driver_name }}<div class="text-slate-500">{{ $v->organization }}</div></td>
                <td class="p-3" dir="ltr">{{ $v->driver_phone }}</td>
                <td class="p-3">{{ \App\Models\Vehicle::CATEGORIES[$v->permit_category] ?? '' }}</td>
                <td class="p-3 max-w-xs">
                    @if($v->special_notes)<span class="inline-block rounded-lg px-2 py-1 {{ $noteColor }}">{{ \Illuminate\Support\Str::limit($v->special_notes, 70) }}</span>@endif
                </td>
                <td class="p-3">{{ $v->is_inside ? 'داخل · '.($v->currentZone->name ?? '') : 'خارج' }}</td>
                <td class="p-3 whitespace-nowrap">
                    <a class="underline" href="{{ route('vehicles.edit', $v) }}">تعديل</a>
                    @if(auth()->user()->hasRole('admin'))
                        <form method="POST" action="{{ route('vehicles.destroy', $v) }}" class="inline" data-confirm="حذف المركبة {{ $v->plate_number }}؟">
                            @csrf @method('DELETE') <button class="text-red-700 underline ms-2">حذف</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="p-6 text-center text-slate-500">{{ $q !== '' ? 'لا توجد نتائج لهذا البحث.' : 'لا توجد مركبات مسجّلة بعد.' }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $vehicles->links() }}</div>
@endsection
