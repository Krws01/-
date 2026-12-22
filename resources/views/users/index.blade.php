@extends('layouts.app')
@section('title', 'المستخدمون')
@section('content')
@php $inp = 'w-full rounded-xl border border-slate-300 px-3 py-2'; @endphp
<h1 class="text-2xl font-extrabold mb-4">المستخدمون</h1>

<div class="space-y-3">
@foreach($users as $u)
    <form method="POST" action="{{ route('users.update', $u) }}" class="bg-white rounded-2xl shadow p-4 grid gap-3 sm:grid-cols-6 items-end {{ $u->is_active ? '' : 'opacity-60' }}">
        @csrf @method('PUT')
        <div class="sm:col-span-2"><label class="text-xs text-slate-500">الاسم</label><input name="name" value="{{ $u->name }}" class="{{ $inp }}"></div>
        <div><label class="text-xs text-slate-500">الجوال</label><input name="phone" value="{{ $u->phone }}" dir="ltr" class="{{ $inp }}"></div>
        <div><label class="text-xs text-slate-500">الدور</label>
            @if($u->id === auth()->id())<input type="hidden" name="role" value="{{ $u->role }}">@endif
            <select name="role" class="{{ $inp }}" @disabled($u->id === auth()->id())>
                @foreach(\App\Models\User::ROLES as $k=>$l)<option value="{{ $k }}" @selected($u->role===$k)>{{ $l }}</option>@endforeach
            </select></div>
        <div><label class="text-xs text-slate-500">كلمة مرور جديدة</label><input type="password" name="password" placeholder="اتركها فارغة" autocomplete="new-password" class="{{ $inp }}" dir="ltr"></div>
        <div class="flex items-center gap-2 pb-2">
            <input type="checkbox" name="is_active" value="1" id="act{{ $u->id }}" @checked($u->is_active) @disabled($u->id === auth()->id())>
            <label for="act{{ $u->id }}">مفعّل</label>
        </div>
        <div class="sm:col-span-6"><button class="bg-slate-900 text-white rounded-xl px-5 py-2 font-bold">حفظ</button></div>
    </form>
@endforeach
</div>

<section class="bg-white rounded-2xl shadow p-4 mt-6">
    <h2 class="text-lg font-bold mb-3">＋ مستخدم جديد</h2>
    <form method="POST" action="{{ route('users.store') }}" class="grid gap-3 sm:grid-cols-5 items-end">
        @csrf
        <div><label class="text-xs text-slate-500">الاسم</label><input name="name" required class="{{ $inp }}"></div>
        <div><label class="text-xs text-slate-500">الجوال</label><input name="phone" required dir="ltr" class="{{ $inp }}" placeholder="05xxxxxxxx"></div>
        <div><label class="text-xs text-slate-500">الدور</label>
            <select name="role" class="{{ $inp }}">@foreach(\App\Models\User::ROLES as $k=>$l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
        <div><label class="text-xs text-slate-500">كلمة المرور الجديدة (12 خانة على الأقل)</label><input type="password" name="password" required minlength="12" maxlength="72" autocomplete="new-password" class="{{ $inp }}" dir="ltr"></div>
        <div><button class="bg-green-700 text-white rounded-xl px-6 py-2 font-bold w-full">إضافة</button></div>
    </form>
</section>
@endsection
