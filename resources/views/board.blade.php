@extends('layouts.app')
@section('title', 'لوحة العمليات')
@section('content')
@if(!$event)
    <section class="rounded-2xl border border-amber-200 bg-amber-50 p-6">
        <h1 class="text-xl font-extrabold">لا توجد فعالية نشطة</h1>
        <p class="mt-2 text-slate-600">فعّل فعالية من صفحة الفعاليات لعرض حالة المواقف والبلاغات.</p>
    </section>
@else
<div x-data="board({{ Js::from($zones) }})" x-init="init()" x-cloak id="board-root" class="fc-board space-y-5">
    <section class="fc-board-hero rounded-3xl p-5 sm:p-7">
        <div class="flex flex-wrap items-start justify-between gap-5">
            <div class="min-w-0">
                <h1 class="text-2xl sm:text-3xl font-extrabold">لوحة العمليات</h1>
                <p class="mt-2 text-sm sm:text-base text-slate-300">{{ $event->name }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="fc-board-live" :class="online ? 'is-online' : 'is-offline'">
                    <span class="fc-board-live-dot"></span>
                    <span x-text="online ? 'النظام متصل' : 'انقطع الاتصال'"></span>
                </span>
                <button type="button" @click="toggleSound()" class="fc-board-action" x-text="sound ? 'التنبيه الصوتي يعمل' : 'تشغيل التنبيه الصوتي'"></button>
                <button type="button" @click="fullscreen()" class="fc-board-action fc-board-action-primary">ملء الشاشة</button>
            </div>
        </div>
        <div class="fc-board-sync mt-4 flex items-center gap-2 text-sm">
            <span class="fc-board-sync-mark"></span>
            <span>آخر تحديث</span>
            <time dir="ltr" x-text="updatedAt"></time>
        </div>
    </section>

    <section class="fc-board-kpis" aria-label="ملخص الإشغال">
        <article class="fc-board-kpi fc-board-kpi-primary">
            <p>المركبات داخل المواقف</p>
            <strong x-text="totalCount"></strong>
            <span>داخل الموقع الآن</span>
        </article>
        <article class="fc-board-kpi fc-board-kpi-available">
            <p>المتاح الآن</p>
            <strong x-text="totalRemaining"></strong>
        </article>
        <article class="fc-board-kpi fc-board-kpi-capacity">
            <p>السعة الكلية</p>
            <strong x-text="totalCapacity"></strong>
        </article>
        <article class="fc-board-kpi fc-board-kpi-occupancy">
            <p>نسبة الإشغال</p>
            <strong><span x-text="occupancyPercent"></span><small>%</small></strong>
        </article>
        <article class="fc-board-kpi fc-board-kpi-open-incidents">
            <p>البلاغات المفتوحة</p>
            <strong x-text="openIncidentCount"></strong>
        </article>
    </section>

    <div class="fc-board-content">
        <section class="fc-board-zones space-y-3">
            <div class="flex flex-wrap items-end justify-between gap-2 px-1">
                <h2 class="text-xl font-extrabold">حالة المناطق</h2>
                <span class="fc-board-section-count"><b x-text="zones.length"></b> منطقة</span>
            </div>
            <div class="fc-board-zone-grid">
                <template x-for="z in zones" :key="z.id">
                    <article class="fc-board-zone">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="fc-board-zone-type" x-text="z.type_label"></p>
                                <h3 class="mt-1 truncate text-lg font-extrabold" x-text="z.name"></h3>
                            </div>
                            <span class="fc-board-status" :class="badge(z.status)" x-text="label(z.status)"></span>
                        </div>
                        <div class="fc-board-zone-metrics">
                            <div class="fc-board-zone-occupied"><strong class="fc-board-zone-count" x-text="z.count"></strong><span>مشغول</span></div>
                            <div><span>المتاح</span><strong x-text="z.remaining"></strong></div>
                            <div><span>السعة</span><strong x-text="z.capacity"></strong></div>
                        </div>
                        <div class="fc-board-progress"><span :class="bar(z.status)" :style="`width:${Math.min(z.percent,100)}%`"></span></div>
                        <div class="fc-board-zone-foot"><span>الإشغال</span><strong x-text="z.percent + '%' "></strong></div>
                    </article>
                </template>
            </div>
            <div x-show="zones.length === 0" class="fc-board-empty">ما أُضيفت مناطق لهالفعالية.</div>
        </section>

        <section class="fc-board-incidents rounded-2xl">
            <div class="fc-board-incidents-header">
                <h2 class="text-lg font-extrabold">البلاغات المفتوحة</h2>
            <div class="flex flex-wrap items-center gap-2 text-sm font-bold">
                <span class="rounded-full bg-red-50 px-3 py-1.5 text-red-800">جديد <b x-text="inc.new"></b></span>
                <span class="rounded-full bg-amber-50 px-3 py-1.5 text-amber-800">قيد المعالجة <b x-text="inc.in_progress"></b></span>
                <a href="{{ route('incidents.index') }}" class="fc-board-link">عرض كل البلاغات <span aria-hidden="true">←</span></a>
            </div>
        </div>
            <div class="fc-board-incident-list divide-y divide-slate-100">
            <template x-for="i in inc.items" :key="i.id">
                <a :href="i.url" class="fc-board-incident-row">
                    <div class="flex min-w-0 items-center gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <strong class="text-base" dir="auto" x-text="i.plate"></strong>
                                <span class="text-slate-500" x-text="i.type"></span>
                            </div>
                            <p class="mt-0.5 truncate text-sm text-slate-500" x-text="i.zone || 'منطقة غير محددة'"></p>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-3 text-sm">
                        <span class="text-slate-500" x-text="i.age"></span>
                        <span class="fc-board-status" :class="i.status === 'new' ? 'bg-red-50 text-red-800' : 'bg-amber-50 text-amber-800'" x-text="i.status === 'new' ? 'جديد' : 'قيد المعالجة'"></span>
                    </div>
                </a>
            </template>
            <p x-show="inc.items.length === 0" class="py-8 text-center text-sm text-slate-500">لا توجد بلاغات مفتوحة حالياً.</p>
        </div>
        </section>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script nonce="{{ $cspNonce }}">
function board(initial) {
    return {
        zones: initial, inc: { new: 0, in_progress: 0, items: [] }, seen: null, online: true,
        updatedAt: '—', sound: false, ctx: null, prev: {},
        get totalCount() { return this.zones.reduce((sum, zone) => sum + Number(zone.count), 0); },
        get totalCapacity() { return this.zones.reduce((sum, zone) => sum + Number(zone.capacity), 0); },
        get totalRemaining() { return this.zones.reduce((sum, zone) => sum + Number(zone.remaining), 0); },
        get occupancyPercent() { return this.totalCapacity > 0 ? Math.round(this.totalCount / this.totalCapacity * 100) : 0; },
        get openIncidentCount() { return Number(this.inc.new) + Number(this.inc.in_progress); },
        init() {
            this.zones.forEach(z => this.prev[z.id] = z.status);
            this.poll();
            setInterval(() => this.poll(), 5000);
        },
        async poll() {
            try {
                const res = await fetch('/api/zones/state', { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                if (res.status === 401 || res.status === 419) return location.reload();
                const data = await res.json();
                data.zones.forEach(z => { if (['full', 'over'].includes(z.status) && !['full', 'over'].includes(this.prev[z.id])) this.beep(); this.prev[z.id] = z.status; });
                this.zones = data.zones; this.updatedAt = data.at; this.online = true;
                this.pollIncidents();
            } catch (e) { this.online = false; }
        },
        async pollIncidents() {
            try {
                const res = await fetch('/api/incidents/open', { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                if (!res.ok) return;
                const data = await res.json();
                const ids = data.items.map(item => item.id);
                if (this.seen !== null && ids.some(id => !this.seen.includes(id) && data.items.find(item => item.id === id).status === 'new')) this.beep();
                this.seen = ids; this.inc = data;
            } catch (e) {}
        },
        toggleSound() { this.sound = !this.sound; if (this.sound) { this.ctx = this.ctx || new (window.AudioContext || window.webkitAudioContext)(); this.beep(); } },
        beep() {
            if (!this.sound || !this.ctx) return;
            [0, 0.25, 0.5].forEach(t => {
                const oscillator = this.ctx.createOscillator(), gain = this.ctx.createGain();
                oscillator.frequency.value = 880; oscillator.connect(gain); gain.connect(this.ctx.destination);
                gain.gain.setValueAtTime(0.2, this.ctx.currentTime + t);
                oscillator.start(this.ctx.currentTime + t); oscillator.stop(this.ctx.currentTime + t + 0.15);
            });
        },
        fullscreen() { const el = document.getElementById('board-root'); (el.requestFullscreen || el.webkitRequestFullscreen).call(el); },
        label: status => ({ ok: 'متاح', warning: 'يقارب الامتلاء', full: 'ممتلئ', over: 'تجاوز السعة' })[status],
        badge: status => ({ ok: 'bg-green-50 text-green-800', warning: 'bg-amber-50 text-amber-800', full: 'bg-red-50 text-red-800', over: 'bg-red-700 text-white' })[status],
        bar: status => ({ ok: 'bg-green-600', warning: 'bg-amber-500', full: 'bg-red-600', over: 'bg-red-800' })[status],
    };
}
</script>
@endpush
