{{-- نموذج الفلترة (GET). المتغيرات: $filters, $action, $withShow (bool) --}}
@php $inp = 'w-full rounded-xl border border-slate-300 px-3 py-2'; $f = fn ($k, $d = '') => $filters[$k] ?? $d; @endphp
<form method="GET" action="{{ $action }}" class="bg-white rounded-2xl shadow p-4 grid gap-3 sm:grid-cols-4 items-end">
    <div class="sm:col-span-2"><label class="text-xs text-slate-500">بحث (اسم / جوال)</label>
        <input name="q" value="{{ $f('q') }}" class="{{ $inp }}"></div>
    <div><label class="text-xs text-slate-500">أقل تقييم</label>
        <select name="min_rating" class="{{ $inp }}">
            <option value="">أي تقييم</option>
            @foreach([4.5, 4, 3.5, 3] as $r)<option value="{{ $r }}" @selected((string) $f('min_rating') === (string) $r)>{{ $r }} ★ فأكثر</option>@endforeach
        </select></div>
    <div><label class="text-xs text-slate-500">أقل سنوات خبرة</label>
        <input type="number" min="0" name="min_years" value="{{ $f('min_years') }}" class="{{ $inp }}"></div>
    <div><label class="text-xs text-slate-500">أقل عدد معارض</label>
        <input type="number" min="0" name="min_exhibitions" value="{{ $f('min_exhibitions') }}" class="{{ $inp }}"></div>
    <div><label class="text-xs text-slate-500">عمل في معرض/فعالية (اسم)</label>
        <input name="exhibition" value="{{ $f('exhibition') }}" class="{{ $inp }}" placeholder="مثال: LEAP"></div>
    <div><label class="text-xs text-slate-500">المهارة</label>
        <select name="skill" class="{{ $inp }}">
            <option value="">الكل</option>
            @foreach(\App\Models\User::SKILLS as $k => $l)<option value="{{ $k }}" @selected($f('skill') === $k)>{{ $l }}</option>@endforeach
        </select></div>
    <div><label class="text-xs text-slate-500">المدينة</label>
        <input name="city" value="{{ $f('city') }}" class="{{ $inp }}"></div>
    <div><label class="text-xs text-slate-500">الدور</label>
        <select name="role" class="{{ $inp }}">
            <option value="">الكل</option>
            @foreach(\App\Models\User::FIELD_ROLES as $r)<option value="{{ $r }}" @selected($f('role') === $r)>{{ \App\Models\User::ROLES[$r] }}</option>@endforeach
        </select></div>
    <div><label class="text-xs text-slate-500">الترتيب</label>
        <select name="sort" class="{{ $inp }}">
            @foreach(\App\Services\MemberDirectory::SORTS as $k => $l)<option value="{{ $k }}" @selected($f('sort', 'rating') === $k)>{{ $l }}</option>@endforeach
        </select></div>
    @if(!empty($withShow))
        <div><label class="text-xs text-slate-500">عرض</label>
            <select name="show" class="{{ $inp }}">
                <option value="available" @selected($f('show', 'available') === 'available')>المتاحون للدعوة فقط</option>
                <option value="all" @selected($f('show') === 'all')>الكل (بما فيهم المدعوون)</option>
            </select></div>
    @endif
    <div class="sm:col-span-4 flex gap-2">
        <button class="bg-slate-900 text-white rounded-xl px-6 py-2 font-bold">تطبيق الفلترة</button>
        <a href="{{ $action }}" class="rounded-xl bg-slate-200 px-5 py-2 font-bold">إعادة ضبط</a>
    </div>
</form>
