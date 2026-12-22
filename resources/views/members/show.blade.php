@extends('layouts.app')
@section('title', $member->name)
@section('content')
<div class="max-w-2xl mx-auto space-y-4">
    <a href="{{ url()->previous() }}" class="text-sm underline text-slate-600">← رجوع</a>

    <section class="bg-white rounded-2xl shadow p-4 space-y-3">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <h1 class="text-2xl font-extrabold">{{ $member->name }}</h1>
                <div class="text-slate-600">{{ $member->role_label }}@if($member->city) · {{ $member->city }}@endif</div>
            </div>
            @if($avg !== null)
                <div class="text-end"><div class="text-amber-600 text-xl font-extrabold">{{ str_repeat('★', (int) round($avg)) }}{{ str_repeat('☆', 5 - (int) round($avg)) }} {{ number_format($avg, 1) }}</div>
                <div class="text-xs text-slate-500">متوسط {{ $member->ratingsReceived->count() }} تقييم عن فعالياتنا</div></div>
            @endif
        </div>

        <dl class="grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
            <div><dt class="text-slate-500">الجوال</dt><dd class="font-bold" dir="ltr">{{ $member->phone }}</dd></div>
            <div><dt class="text-slate-500">سنوات الخبرة</dt><dd class="font-bold">{{ $member->experience_years }}</dd></div>
            <div><dt class="text-slate-500">الهوية / الإقامة</dt><dd class="font-bold" dir="ltr">{{ $canSeeFullId ? $member->national_id : $member->masked_national_id }}</dd></div>
            <div><dt class="text-slate-500">العمر</dt><dd class="font-bold">{{ $member->birth_date ? $member->birth_date->age : '—' }}</dd></div>
            <div><dt class="text-slate-500">جهة الطوارئ</dt><dd class="font-bold">{{ $member->emergency_name }} <span dir="ltr">{{ $member->emergency_phone }}</span></dd></div>
        </dl>

        @if($member->skills)
            <div class="flex flex-wrap gap-2">
                @foreach($member->skills as $s)<span class="rounded-full bg-slate-100 px-3 py-1 text-sm">{{ \App\Models\User::SKILLS[$s] ?? $s }}</span>@endforeach
            </div>
        @endif
        @if($member->bio)<p class="text-slate-700">{{ $member->bio }}</p>@endif

        @if($member->phone)
            <div class="grid grid-cols-2 gap-2">
                <a href="{{ \App\Support\Phone::telUrl($member->phone) }}" class="h-11 flex items-center justify-center rounded-xl bg-slate-800 text-white font-bold">اتصال</a>
                <a href="{{ \App\Support\Phone::whatsappUrl($member->phone) }}" target="_blank" rel="noopener" class="h-11 flex items-center justify-center rounded-xl bg-emerald-600 text-white font-bold">واتساب</a>
            </div>
        @endif
    </section>

    <section class="bg-white rounded-2xl shadow p-4 space-y-2">
        <h2 class="font-extrabold">الحضور في فعالياتنا</h2>
        <div class="grid grid-cols-4 gap-2 text-center">
            <div class="rounded-xl bg-green-50 p-2"><div class="text-2xl font-extrabold text-green-700">{{ $stats['attended'] }}</div><div class="text-xs">حضور</div></div>
            <div class="rounded-xl bg-yellow-50 p-2"><div class="text-2xl font-extrabold text-yellow-700">{{ $stats['late'] }}</div><div class="text-xs">تأخر (ضمن الحضور)</div></div>
            <div class="rounded-xl bg-red-50 p-2"><div class="text-2xl font-extrabold text-red-700">{{ $stats['absent'] }}</div><div class="text-xs">غياب</div></div>
            <div class="rounded-xl bg-slate-100 p-2"><div class="text-2xl font-extrabold">{{ $stats['rate'] !== null ? $stats['rate'].'%' : '—' }}</div><div class="text-xs">الالتزام</div></div>
        </div>
        @if($stats['excused'])<p class="text-xs text-slate-500">غياب بعذر: {{ $stats['excused'] }} (لا يُحتسب ضمن نسبة الالتزام).</p>@endif
    </section>

    <section class="bg-white rounded-2xl shadow p-4 space-y-2">
        <h2 class="font-extrabold">تقييمات المشرفين (حسب مشاريعنا)</h2>
        @forelse($member->ratingsReceived->sortByDesc('created_at') as $r)
            <div class="rounded-xl border border-slate-200 p-3">
                <div class="flex flex-wrap justify-between gap-2">
                    <b>{{ $r->event->name ?? '—' }}</b>
                    <span class="text-amber-600 font-bold">{{ str_repeat('★', $r->score) }}{{ str_repeat('☆', 5 - $r->score) }}</span>
                </div>
                @if($r->comment)<p class="text-slate-700 mt-1">{{ $r->comment }}</p>@endif
                <div class="text-xs text-slate-500 mt-1">قيّمه: {{ $r->rater->name ?? '—' }} · {{ $r->updated_at->format('Y-m-d') }}</div>
            </div>
        @empty
            <p class="text-slate-500">لا توجد تقييمات بعد.</p>
        @endforelse
    </section>

    <section class="bg-white rounded-2xl shadow p-4 space-y-2">
        <h2 class="font-extrabold">المعارض والفعاليات السابقة</h2>
        @if($member->memberships->count())
            <div class="text-sm font-bold text-slate-600">ضمن فعالياتنا</div>
            <ul class="list-disc ps-5">@foreach($member->memberships as $m)<li>{{ $m->event->name }}</li>@endforeach</ul>
        @endif
        <div class="text-sm font-bold text-slate-600">ذكرها في ملفه</div>
        @forelse($member->experiences as $e)
            <div class="rounded-xl bg-slate-50 px-3 py-2">
                <b>{{ $e->exhibition_name }}</b>@if($e->year) <span class="text-slate-500">({{ $e->year }})</span>@endif
                <div class="text-sm text-slate-600">{{ collect([$e->role, $e->company])->filter()->implode(' — ') }}</div>
            </div>
        @empty
            <p class="text-slate-500">لم يضف معارض سابقة.</p>
        @endforelse
    </section>
</div>
@endsection
