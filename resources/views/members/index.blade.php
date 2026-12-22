@extends('layouts.app')
@section('title', 'الأعضاء')
@section('content')
<h1 class="text-2xl font-extrabold mb-1">دليل الأعضاء</h1>
<p class="text-slate-500 mb-4">يعرض الأعضاء الميدانيين الذين أكملوا بياناتهم. التقييم هو متوسط تقييم المشرفين عن فعالياتنا، والمعارض = المذكورة في الملف + فعالياتنا المقبول فيها.</p>

@include('members._filters', ['filters' => $filters, 'action' => route('members.index'), 'withShow' => false])

<div class="mt-4 text-sm text-slate-500">{{ $members->count() }} عضو</div>
<div class="mt-2 grid gap-3 sm:grid-cols-2">
@forelse($members as $m)
    <a href="{{ route('members.show', $m) }}" class="block bg-white rounded-2xl shadow p-4 space-y-2 hover:ring-2 hover:ring-slate-300">
        <div class="flex items-start justify-between gap-2">
            <div class="text-lg font-extrabold">{{ $m->name }}</div>
            <span class="text-xs text-slate-500">{{ $m->role_label }}@if($m->city) · {{ $m->city }}@endif</span>
        </div>
        @include('members._summary', ['m' => $m])
        @if($m->skills)<div class="text-xs text-slate-500">{{ collect($m->skills)->map(fn ($s) => \App\Models\User::SKILLS[$s] ?? $s)->implode(' · ') }}</div>@endif
    </a>
@empty
    <p class="sm:col-span-2 bg-white rounded-2xl shadow p-8 text-center text-slate-500">لا يوجد أعضاء مطابقون.</p>
@endforelse
</div>
@endsection
