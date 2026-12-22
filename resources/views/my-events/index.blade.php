@extends('layouts.app')
@section('title', 'فعالياتي')
@section('content')
@php $inp = 'w-full rounded-xl border border-slate-300 px-3 py-2'; @endphp
<div class="max-w-2xl mx-auto space-y-5">
    <h1 class="text-2xl font-extrabold">فعالياتي</h1>

    {{-- دعوات بانتظار ردي --}}
    <section class="space-y-3">
        <h2 class="font-extrabold text-lg">دعوات بانتظار ردك @if($invitations->count())<span class="rounded-full bg-red-600 text-white text-sm px-2 py-0.5">{{ $invitations->count() }}</span>@endif</h2>
        @forelse($invitations as $m)
            <div class="bg-white rounded-2xl shadow p-4 space-y-3 ring-2 ring-yellow-400">
                <div>
                    <div class="text-xl font-extrabold">{{ $m->event->name }}</div>
                    <div class="text-sm text-slate-600">
                        @if($m->event->location){{ $m->event->location }} · @endif
                        @if($m->event->start_date)<span dir="ltr">{{ $m->event->start_date->format('Y-m-d') }}@if($m->event->end_date) → {{ $m->event->end_date->format('Y-m-d') }}@endif</span>@endif
                    </div>
                    @if($m->event->description)<p class="mt-2 text-slate-700">{{ $m->event->description }}</p>@endif
                </div>
                <form method="POST" action="{{ route('event-members.respond', $m) }}" class="space-y-2">
                    @csrf
                    <input name="note" maxlength="500" placeholder="ملاحظة للإدارة (اختياري — مثل سبب الاعتذار)" class="{{ $inp }}">
                    <div class="grid grid-cols-2 gap-3">
                        <button name="action" value="accept" class="h-14 rounded-xl bg-green-700 text-white text-lg font-extrabold">✔ قبول</button>
                        <button name="action" value="reject" class="h-14 rounded-xl bg-red-600 text-white text-lg font-extrabold">✖ اعتذار</button>
                    </div>
                </form>
            </div>
        @empty
            <p class="text-slate-500 bg-white rounded-2xl shadow p-4">لا توجد دعوات جديدة.</p>
        @endforelse
    </section>

    {{-- فعالياتي المقبولة --}}
    <section class="space-y-3">
        <h2 class="font-extrabold text-lg">مشاركاتي</h2>
        @forelse($accepted as $m)
            <div class="bg-white rounded-2xl shadow p-4 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <div class="font-extrabold">{{ $m->event->name }}</div>
                    <div class="text-sm text-slate-500">{{ \App\Models\Event::STATUSES[$m->event->status] }}</div>
                </div>
                <a href="{{ route('attendance.mine') }}" class="rounded-xl bg-slate-900 text-white px-4 py-2 font-bold">ورديّاتي</a>
            </div>
        @empty
            <p class="text-slate-500 bg-white rounded-2xl shadow p-4">لم تُقبل في أي فعالية بعد.</p>
        @endforelse
    </section>

    {{-- طلباتي المعلّقة --}}
    @if($requests->count())
    <section class="space-y-3">
        <h2 class="font-extrabold text-lg">⏳ طلبات انضمام أنتظر الرد عليها</h2>
        @foreach($requests as $m)
            <div class="bg-white rounded-2xl shadow p-4 flex flex-wrap items-center justify-between gap-2">
                <div class="font-bold">{{ $m->event->name }}</div>
                <form method="POST" action="{{ route('event-members.withdraw', $m) }}">@csrf <button class="text-red-700 underline">سحب الطلب</button></form>
            </div>
        @endforeach
    </section>
    @endif

    {{-- فعاليات مفتوحة لطلب الانضمام --}}
    <section class="space-y-3">
        <h2 class="font-extrabold text-lg">فعاليات متاحة للانضمام</h2>
        @forelse($available as $e)
            <form method="POST" action="{{ route('events.join', $e) }}" class="bg-white rounded-2xl shadow p-4 space-y-2">
                @csrf
                <div class="text-lg font-extrabold">{{ $e->name }}</div>
                <div class="text-sm text-slate-600">
                    @if($e->location){{ $e->location }} · @endif
                    @if($e->start_date)<span dir="ltr">{{ $e->start_date->format('Y-m-d') }}</span>@endif
                </div>
                @if($e->description)<p class="text-slate-700">{{ $e->description }}</p>@endif
                <input name="note" maxlength="500" placeholder="لماذا تناسبك هذه الفعالية؟ (اختياري)" class="{{ $inp }}">
                <button class="w-full h-12 rounded-xl bg-sky-600 text-white font-extrabold">إرسال طلب انضمام</button>
            </form>
        @empty
            <p class="text-slate-500 bg-white rounded-2xl shadow p-4">لا توجد فعاليات مفتوحة للطلب حالياً.</p>
        @endforelse
    </section>

    @if($declined->count())
    <details class="bg-white rounded-2xl shadow p-4">
        <summary class="font-bold cursor-pointer">السجل ({{ $declined->count() }})</summary>
        <div class="mt-3 divide-y text-sm">
            @foreach($declined as $m)
                <div class="py-2 flex flex-wrap justify-between gap-2">
                    <span class="font-bold">{{ $m->event->name }}</span>
                    <span class="text-slate-500">{{ \App\Models\EventMember::STATUSES[$m->status] }}</span>
                </div>
            @endforeach
        </div>
    </details>
    @endif
</div>
@endsection
