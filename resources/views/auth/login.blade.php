@extends('layouts.app')
@section('title', 'تسجيل الدخول')
@section('content')
<div class="fc-login-wrap">
    <div class="fc-login-card">
        <aside class="fc-login-aside">
            <div class="fc-login-brand">
                @include('components.brand-mark', ['class' => 'h-16 w-auto'])
            </div>
            <div class="fc-login-message">
                <span class="fc-login-kicker">تنظيم الحركة</span>
                <h1>الميدان<br>قدّامك.</h1>
                <p>المواقف والبوابات والبلاغات والحضور؛ كلها بمتابعة وحدة.</p>
            </div>
            <div class="fc-login-status"><span></span> إدارة الحركة والفعاليات</div>
        </aside>

        <section class="fc-login-content">
            <div class="fc-login-heading">
                <span class="fc-login-overline">حيّاك</span>
                <h2>تسجيل الدخول</h2>
                <p>اكتب بياناتك وكمّل شغلك.</p>
            </div>
            <form method="POST" action="{{ route('login') }}" class="fc-login-form">
                @csrf
                <div>
                    <label class="block mb-2 font-bold" for="phone">رقم الجوال</label>
                    <input id="phone" name="phone" value="{{ old('phone') }}" inputmode="tel" autocomplete="username" autofocus
                           class="w-full rounded-xl border border-slate-300 px-4 py-3 text-lg" placeholder="05xxxxxxxx" dir="ltr">
                </div>
                <div class="fc-password-field">
                    <label class="block mb-2 font-bold" for="password">كلمة المرور</label>
                    <input id="password" type="password" name="password" autocomplete="current-password"
                           class="w-full rounded-xl border border-slate-300 px-4 py-3 text-lg" dir="ltr">
                    <button type="button" class="fc-password-toggle" data-toggle-password data-target="password" aria-controls="password" aria-pressed="false">إظهار</button>
                </div>
                <label class="fc-remember flex items-center gap-2"><input type="checkbox" name="remember" value="1"> خلّني مسجّل على هالجهاز</label>
                <button class="fc-login-submit w-full bg-slate-900 text-white rounded-xl py-3 text-lg font-bold">دخول</button>
            </form>
        </section>
    </div>
</div>
@endsection
