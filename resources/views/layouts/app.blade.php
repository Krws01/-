<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0b1f3a">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Flow Control">
    <meta name="description" content="متابعة المواقف والبلاغات والحضور والفرق الميدانية في مكان واحد.">
    <title>@yield('title', 'إدارة الحركة') — FLOW CONTROL</title>
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/flow-control-pwa-192.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/flow-control-pwa-180.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    {{-- نسخة MVP: Tailwind و Alpine من CDN. للإنتاج/العمل بدون إنترنت استبدلها بحزمة Vite محلية. --}}
    <script nonce="{{ $cspNonce }}" src="https://cdn.tailwindcss.com/3.4.17"></script>
    <script nonce="{{ $cspNonce }}">tailwind.config = { theme: { extend: { fontFamily: { sans: ['Tajawal', 'sans-serif'] } } } }</script>
    <script nonce="{{ $cspNonce }}" defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="{{ asset('css/brand.css') }}">
    <style>[x-cloak]{display:none!important} body{-webkit-tap-highlight-color:transparent}</style>
</head>
<body class="bg-slate-100 text-slate-900 font-sans min-h-screen">
@auth
    @php
        $u = auth()->user();
        $complete = $u->isProfileComplete();
        $inviteBadge = $complete ? \App\Models\EventMember::pendingInvitesFor($u) : 0;
        $requestBadge = ($complete && $u->hasRole('admin', 'control')) ? \App\Models\EventMember::pendingRequestsCount() : 0;
        $badge = fn ($n) => $n > 0 ? '<span class="ms-1 rounded-full bg-red-600 text-white text-xs px-2 py-0.5">'.$n.'</span>' : '';
    @endphp
    <header class="fc-header bg-slate-900 text-white" x-data="{ navOpen: false }">
        <div class="fc-header-inner max-w-7xl mx-auto px-4 py-3 flex flex-wrap items-center gap-x-5 gap-y-2">
            <a href="{{ route('home') }}" class="fc-brand-link" aria-label="FLOW CONTROL — الرئيسية">
                @include('components.brand-mark', ['class' => 'h-11 w-auto'])
                <span class="fc-brand-divider"></span>
                <span class="fc-brand-app">نظام إدارة الحركة</span>
            </a>
            <button type="button" class="fc-nav-toggle" @click="navOpen = !navOpen" :aria-expanded="navOpen.toString()" aria-controls="main-navigation" aria-label="القائمة">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            </button>
            @if($complete)
            <nav id="main-navigation" class="fc-main-nav" :class="navOpen ? 'is-open' : ''">
                @if($u->hasRole('admin','control'))
                    <a class="fc-nav-link {{ request()->routeIs('board') ? 'is-active' : '' }}" href="{{ route('board') }}">لوحة العمليات</a>
                @endif
                <a class="fc-nav-link {{ request()->routeIs('field') ? 'is-active' : '' }}" href="{{ route('field') }}">الميدان</a>
                <a class="fc-nav-link {{ request()->routeIs('incidents.*') ? 'is-active' : '' }}" href="{{ route('incidents.index') }}">البلاغات</a>
                @if($u->hasRole('admin','control','supervisor','gate'))
                    <a class="fc-nav-link {{ request()->routeIs('vehicles.*') ? 'is-active' : '' }}" href="{{ route('vehicles.index') }}">المركبات</a>
                @endif
                <a class="fc-nav-link {{ request()->routeIs('my-events','events.join','event-members.*') ? 'is-active' : '' }}" href="{{ route('my-events') }}">فعالياتي {!! $badge($inviteBadge) !!}</a>
                <a class="fc-nav-link {{ request()->routeIs('attendance.mine','shifts.check-*') ? 'is-active' : '' }}" href="{{ route('attendance.mine') }}">حضوري</a>
                @if($u->hasRole('admin','control'))
                    <a class="fc-nav-link {{ request()->routeIs('members.*') ? 'is-active' : '' }}" href="{{ route('members.index') }}">الفريق</a>
                @endif
                @if($u->hasRole('admin'))
                    <a class="fc-nav-link {{ request()->routeIs('zones.*') ? 'is-active' : '' }}" href="{{ route('zones.index') }}">المناطق</a>
                    <a class="fc-nav-link {{ request()->routeIs('events.*') ? 'is-active' : '' }}" href="{{ route('events.index') }}">الفعاليات {!! $badge($requestBadge) !!}</a>
                    <a class="fc-nav-link {{ request()->routeIs('users.*') ? 'is-active' : '' }}" href="{{ route('users.index') }}">المستخدمون</a>
                @elseif($u->hasRole('control') && $requestBadge)
                    <a class="fc-nav-link {{ request()->routeIs('events.*') ? 'is-active' : '' }}" href="{{ route('events.index') }}">طلبات الانضمام {!! $badge($requestBadge) !!}</a>
                @endif
            </nav>
            @endif
            <div class="fc-account-tools ms-auto flex items-center gap-3 text-sm">
                <a href="{{ route('profile.edit') }}" class="fc-user-link" title="الملف الشخصي">
                    <span class="fc-user-avatar">{{ mb_substr($u->name, 0, 1) }}</span>
                    <span class="fc-user-copy"><strong>{{ $u->name }}</strong><small>{{ $u->role_label }}</small></span>
                </a>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="fc-logout" aria-label="تسجيل الخروج">خروج</button>
                </form>
            </div>
        </div>
    </header>
@endauth

<main class="fc-main max-w-7xl mx-auto px-4 py-6 sm:py-8">
    @if(session('warning'))
        <div class="fc-flash fc-flash-warning mb-4 rounded-xl px-4 py-3 font-medium">{{ session('warning') }}</div>
    @endif
    @if(session('status'))
        <div class="fc-flash fc-flash-success mb-4 rounded-xl px-4 py-3">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="fc-flash fc-flash-error mb-4 rounded-xl px-4 py-3">
            <ul class="list-disc ps-5 space-y-1">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif
    @yield('content')
</main>

<button id="pwa-install" type="button" class="fc-pwa-install" hidden>تثبيت التطبيق</button>
<p id="pwa-ios-install-help" class="fc-pwa-ios-help" hidden>على iPhone: افتح «مشاركة» في Safari ثم اختر «إضافة إلى الشاشة الرئيسية».</p>

@stack('scripts')
<script nonce="{{ $cspNonce }}">
document.addEventListener('submit', event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) return;
    if (!window.confirm(form.dataset.confirm)) event.preventDefault();
});
document.addEventListener('click', event => {
    const toggle = event.target.closest('[data-toggle-password]');
    if (toggle) {
        const input = document.getElementById(toggle.dataset.target);
        if (!input) return;
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(visible));
        toggle.textContent = visible ? 'إخفاء' : 'إظهار';
        input.focus({ preventScroll: true });
        return;
    }

    const locationButton = event.target.closest('[data-geolocate]');
    if (locationButton && typeof window.fillGeo === 'function') window.fillGeo(locationButton);
});

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js', { updateViaCache: 'none' }).catch(() => {});
    });
}

let deferredInstallPrompt = null;
const installButton = document.getElementById('pwa-install');
window.addEventListener('beforeinstallprompt', event => {
    event.preventDefault();
    deferredInstallPrompt = event;
    if (installButton) installButton.hidden = false;
});
installButton?.addEventListener('click', async () => {
    if (!deferredInstallPrompt) return;
    deferredInstallPrompt.prompt();
    await deferredInstallPrompt.userChoice;
    deferredInstallPrompt = null;
    installButton.hidden = true;
});
window.addEventListener('appinstalled', () => {
    if (installButton) installButton.hidden = true;
});

const iosInstallHelp = document.getElementById('pwa-ios-install-help');
const isIosDevice = /iPad|iPhone|iPod/.test(navigator.userAgent)
    || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
const isStandalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
if (isIosDevice && !isStandalone && iosInstallHelp) iosInstallHelp.hidden = false;
</script>
</body>
</html>
