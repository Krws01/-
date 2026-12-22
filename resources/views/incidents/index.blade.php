@extends('layouts.app')
@section('title', 'البلاغات')
@section('content')
@php
    $statusColor = ['new' => 'bg-red-100 text-red-800', 'in_progress' => 'bg-yellow-100 text-yellow-800', 'closed' => 'bg-slate-200 text-slate-700'];
    $tab = fn ($key, $label) => '<a href="'.e(request()->fullUrlWithQuery(['status' => $key, 'page' => null])).'" class="rounded-full px-4 py-2 font-bold '.($filter === $key ? 'bg-slate-900 text-white' : 'bg-white shadow').'">'.$label.'</a>';
@endphp
<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <h1 class="text-2xl font-extrabold">البلاغات والمخالفات</h1>
    <div class="flex gap-2">
        @if(auth()->user()->hasRole('admin','control'))
            <a href="{{ route('incidents.export') }}" class="bg-white shadow rounded-xl px-4 py-3 font-bold">تصدير Excel</a>
        @endif
        <a href="{{ route('incidents.create') }}" class="bg-red-600 text-white rounded-xl px-5 py-3 font-bold">بلاغ جديد</a>
    </div>
</div>

@if(!$event)
    <div class="rounded-xl bg-yellow-100 border border-yellow-400 p-4">لا توجد فعالية نشطة.</div>
@else
<div class="flex flex-wrap gap-2 mb-3">
    {!! $tab('open', 'المفتوحة') !!} {!! $tab('closed', 'المغلقة') !!} {!! $tab('all', 'الكل') !!}
</div>

<form method="GET" class="mb-4 grid gap-2 sm:grid-cols-4">
    <input type="hidden" name="status" value="{{ $filter }}">
    <input name="q" value="{{ $q }}" placeholder="لوحة أو كلمة من الوصف" class="sm:col-span-2 rounded-xl border-2 border-slate-300 px-4 py-3">
    <select name="type" class="rounded-xl border-2 border-slate-300 px-3 py-3">
        <option value="">كل الأنواع</option>
        @foreach(\App\Models\Incident::TYPES as $k => $l)<option value="{{ $k }}" @selected($type === $k)>{{ $l }}</option>@endforeach
    </select>
    <button class="bg-slate-700 text-white rounded-xl font-bold py-3">تطبيق</button>
</form>

<div class="space-y-3">
@forelse($incidents as $i)
    <a href="{{ route('incidents.show', $i) }}" class="block bg-white rounded-2xl shadow p-4 hover:ring-2 hover:ring-slate-300">
        <div class="flex items-start justify-between gap-3">
            <div>
                <div class="text-xl font-extrabold" dir="auto">{{ $i->plate_snapshot ?: 'بدون لوحة' }}</div>
                <div class="text-slate-700">{{ \App\Models\Incident::TYPES[$i->incident_type] ?? $i->incident_type }}@if($i->zone) · {{ $i->zone->name }}@endif</div>
            </div>
            <span class="rounded-full px-3 py-1 text-sm font-bold whitespace-nowrap {{ $statusColor[$i->status] }}">{{ \App\Models\Incident::STATUSES[$i->status] }}</span>
        </div>
        @if($i->description)<p class="mt-2 text-slate-600">{{ \Illuminate\Support\Str::limit($i->description, 120) }}</p>@endif
        <div class="mt-2 text-sm text-slate-500 flex flex-wrap gap-x-4">
            <span>{{ $i->created_at->format('Y-m-d H:i') }} ({{ $i->created_at->locale('ar')->diffForHumans() }})</span>
            <span>المُبلِّغ: {{ $i->reporter->name ?? '—' }}</span>
            @if($i->photos->count())<span>الصور: {{ $i->photos->count() }}</span>@endif
        </div>
    </a>
@empty
    <div class="bg-white rounded-2xl shadow p-8 text-center text-slate-500">لا توجد بلاغات في هذا العرض.</div>
@endforelse
</div>
<div class="mt-4">{{ $incidents->links() }}</div>
@endif
@endsection
