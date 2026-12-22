@extends('layouts.app')
@section('title', 'ملفي الشخصي')
@section('content')
@php
    $inp = 'w-full rounded-xl border border-slate-300 px-3 py-3';
    $selected = old('skills', $user->skills ?? []);
    $rows = old('experiences', $user->experiences->map(fn ($e) => ['exhibition_name' => $e->exhibition_name, 'year' => $e->year, 'role' => $e->role, 'company' => $e->company])->all());
@endphp
<div class="max-w-2xl mx-auto space-y-4">
    @unless($user->isProfileComplete())
        <div class="rounded-2xl bg-yellow-100 border-2 border-yellow-400 text-yellow-900 p-4">
            <div class="font-extrabold text-lg">أهلاً {{ $user->name }}</div>
            <p>قبل استخدام التطبيق، أكمل بياناتك مرة واحدة. تُستخدم لترشيحك للفعاليات وتقييم الخبرة، ولا يراها إلا فريق الإدارة والإشراف.</p>
        </div>
    @endunless

    <form method="POST" action="{{ route('profile.update') }}" class="space-y-4" x-data="{ rows: {{ Js::from(array_values($rows)) }} }">
        @csrf @method('PUT')

        <section class="bg-white rounded-2xl shadow p-4 grid gap-4 sm:grid-cols-2">
            <h2 class="sm:col-span-2 font-extrabold text-lg">البيانات الشخصية</h2>
            <div class="sm:col-span-2"><label class="block mb-1 font-medium">الاسم الكامل *</label>
                <input name="name" value="{{ old('name', $user->name) }}" class="{{ $inp }}" required></div>
            <div><label class="block mb-1 font-medium">رقم الهوية / الإقامة *</label>
                <input name="national_id" value="{{ old('national_id', $user->national_id) }}" inputmode="numeric" maxlength="10" dir="ltr" class="{{ $inp }} text-start" required>
                <p class="text-xs text-slate-500 mt-1">يُحفظ مشفّراً ولا يراه إلا الأدمن.</p></div>
            <div><label class="block mb-1 font-medium">تاريخ الميلاد *</label>
                <input type="date" name="birth_date" value="{{ old('birth_date', optional($user->birth_date)->format('Y-m-d')) }}" dir="ltr" class="{{ $inp }}" required></div>
            <div><label class="block mb-1 font-medium">المدينة *</label>
                <input name="city" list="cities" value="{{ old('city', $user->city) }}" class="{{ $inp }}" required>
                <datalist id="cities">@foreach(['الرياض','جدة','مكة المكرمة','المدينة المنورة','الدمام','الخبر','الظهران','الطائف','أبها','تبوك','بريدة','حائل','جازان','نجران','الأحساء'] as $c)<option value="{{ $c }}">@endforeach</datalist></div>
            <div><label class="block mb-1 font-medium">رقم الجوال</label>
                <input value="{{ $user->phone }}" dir="ltr" class="{{ $inp }} bg-slate-100 text-start" disabled></div>
            <div><label class="block mb-1 font-medium">اسم جهة اتصال للطوارئ *</label>
                <input name="emergency_name" value="{{ old('emergency_name', $user->emergency_name) }}" class="{{ $inp }}" required></div>
            <div><label class="block mb-1 font-medium">جوال الطوارئ *</label>
                <input name="emergency_phone" value="{{ old('emergency_phone', $user->emergency_phone) }}" inputmode="tel" dir="ltr" class="{{ $inp }} text-start" required placeholder="05xxxxxxxx"></div>
        </section>

        <section class="bg-white rounded-2xl shadow p-4 space-y-4">
            <h2 class="font-extrabold text-lg">الخبرة والمهارات</h2>
            <div class="sm:w-1/2"><label class="block mb-1 font-medium">سنوات الخبرة في تنظيم الفعاليات *</label>
                <input type="number" min="0" max="50" name="experience_years" value="{{ old('experience_years', $user->experience_years ?? 0) }}" class="{{ $inp }}" required></div>

            <div>
                <div class="mb-2 font-medium">المهارات</div>
                <div class="flex flex-wrap gap-2">
                    @foreach($skills as $key => $label)
                        <label class="cursor-pointer">
                            <input type="checkbox" name="skills[]" value="{{ $key }}" class="peer hidden" @checked(in_array($key, $selected, true))>
                            <span class="inline-block rounded-full border-2 border-slate-300 px-4 py-2 peer-checked:bg-slate-900 peer-checked:text-white peer-checked:border-slate-900">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="block mb-1 font-medium">نبذة مختصرة</label>
                <textarea name="bio" rows="3" maxlength="600" class="{{ $inp }}" placeholder="مثال: عملت في تنظيم مواقف الفعاليات الكبرى ولدي خبرة في إدارة فرق البوابات">{{ old('bio', $user->bio) }}</textarea>
            </div>
        </section>

        <section class="bg-white rounded-2xl shadow p-4 space-y-3">
            <h2 class="font-extrabold text-lg">المعارض والفعاليات السابقة</h2>
            <p class="text-sm text-slate-500">سجّل المعارض اللي سبق لك العمل فيها؛ تفيدنا وقت ترشيحك للفعاليات. فعاليات النظام تنضاف لحالها.</p>
            <template x-for="(r, i) in rows" :key="i">
                <div class="rounded-xl border border-slate-300 p-3 grid gap-2 sm:grid-cols-4">
                    <input :name="`experiences[${i}][exhibition_name]`" x-model="r.exhibition_name" placeholder="اسم المعرض / الفعالية" class="{{ $inp }} sm:col-span-2">
                    <input :name="`experiences[${i}][year]`" x-model="r.year" type="number" min="1990" :max="new Date().getFullYear() + 1" placeholder="السنة" dir="ltr" class="{{ $inp }}">
                    <input :name="`experiences[${i}][role]`" x-model="r.role" placeholder="دورك" class="{{ $inp }}">
                    <input :name="`experiences[${i}][company]`" x-model="r.company" placeholder="الجهة المنظمة (اختياري)" class="{{ $inp }} sm:col-span-3">
                    <button type="button" @click="rows.splice(i, 1)" class="text-red-700 underline text-sm">حذف</button>
                </div>
            </template>
            <button type="button" @click="rows.push({exhibition_name:'', year:'', role:'', company:''})" class="rounded-xl bg-slate-200 px-4 py-2 font-bold">＋ إضافة معرض</button>
        </section>

        <section class="bg-white rounded-2xl shadow p-4 grid gap-4 sm:grid-cols-2">
            <h2 class="sm:col-span-2 font-extrabold text-lg">كلمة المرور <span class="text-sm font-normal text-slate-500">(اختياري — اتركها فارغة للإبقاء على الحالية)</span></h2>
            <div><label class="block mb-1 font-medium">كلمة مرور جديدة</label>
                <input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" dir="ltr" class="{{ $inp }}"></div>
            <div><label class="block mb-1 font-medium">تأكيد كلمة المرور</label>
                <input type="password" name="password_confirmation" autocomplete="new-password" dir="ltr" class="{{ $inp }}"></div>
        </section>

        <button class="w-full h-14 rounded-2xl bg-slate-900 text-white text-lg font-extrabold">
            {{ $user->isProfileComplete() ? 'حفظ التعديلات' : 'حفظ والمتابعة' }}
        </button>
    </form>
</div>
@endsection
