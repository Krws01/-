@extends('layouts.app')
@section('title', 'الميدان')
@section('content')
@if(!$event)
    <div class="rounded-xl bg-yellow-100 border border-yellow-400 p-4">لا توجد فعالية نشطة. اطلب من الأدمن تفعيل فعالية.</div>
@else
<div x-data="fieldApp({{ Js::from($zones) }})" x-init="init()" x-cloak class="max-w-2xl mx-auto space-y-4">

    <div class="flex items-center justify-between text-sm">
        <span class="font-bold">{{ $event->name }}</span>
        <span :class="online ? 'text-green-700' : 'text-red-700 font-bold'" x-text="online ? 'متصل' : 'لا يوجد اتصال'"></span>
    </div>

    {{-- رسالة سريعة --}}
    <div x-show="msg" x-transition class="rounded-xl px-4 py-3 font-medium"
         :class="msg && msg.ok ? 'bg-green-100 text-green-900 border border-green-400' : 'bg-red-100 text-red-900 border border-red-400'"
         x-text="msg && msg.text"></div>

    {{-- اختيار منطقة العمل والعدّاد --}}
    <section class="bg-white rounded-2xl shadow p-4 sm:p-5 space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <h1 class="text-xl font-extrabold">منطقة العمل</h1>
                <p class="mt-1 text-sm text-slate-500">اختر المنطقة التي تعمل فيها لعرض عدّادها وتحديثه.</p>
            </div>
        </div>
        <select x-model="zoneId" class="w-full rounded-xl border border-slate-300 px-3 py-3 text-lg">
            <option value="">— اختر المنطقة —</option>
            <template x-for="z in zones" :key="z.id"><option :value="z.id" x-text="z.name"></option></template>
        </select>
        <template x-if="zone">
            <article class="fc-zone-counter rounded-2xl border border-slate-200 p-4 sm:p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-extrabold" x-text="zone.name"></h2>
                        <p class="mt-0.5 text-sm text-slate-500" x-text="zone.type_label"></p>
                    </div>
                    <span class="rounded-full px-2.5 py-1 text-xs font-bold" :class="statusClass(zone.status)" x-text="statusLabel(zone.status)"></span>
                </div>
                <div class="mt-4 flex items-end justify-between gap-2">
                    <div class="flex items-baseline gap-2">
                        <strong class="text-5xl leading-none tracking-tight" x-text="zone.count"></strong>
                        <span class="text-sm text-slate-500">من <b x-text="zone.capacity"></b></span>
                    </div>
                    <span class="text-sm text-slate-500">متبقٍ <b class="text-slate-900" x-text="zone.remaining"></b></span>
                </div>
                <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full transition-[width] duration-200" :class="barClass(zone.status)" :style="`width:${Math.min(zone.percent,100)}%`"></div>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-2">
                    @if(auth()->user()->hasRole('admin','control','supervisor','gate'))
                        <button type="button" @click="adjust(zone.id, 1)" class="fc-counter-button h-12 rounded-xl bg-green-700 text-white font-extrabold" aria-label="تسجيل دخول مركبة" title="تسجيل دخول مركبة">＋ دخول</button>
                        <button type="button" @click="adjust(zone.id, -1)" :disabled="zone.count <= 0" class="fc-counter-button h-12 rounded-xl bg-red-700 text-white font-extrabold disabled:cursor-not-allowed disabled:opacity-50" aria-label="تسجيل خروج مركبة" title="تسجيل خروج مركبة">− خروج</button>
                    @else
                        <span class="col-span-2 text-center text-xs text-slate-400">العدّاد للعرض فقط</span>
                    @endif
                </div>
                @if(auth()->user()->hasRole('admin','control','supervisor'))
                    <button @click="setCount()" class="mt-3 text-sm text-slate-600 underline">تصحيح العدّاد برقم محدد</button>
                @endif
            </article>
        </template>
    </section>

    {{-- البحث باللوحة --}}
    <section class="bg-white rounded-2xl shadow p-4 space-y-3">
        <label class="block font-bold">بحث برقم اللوحة</label>
        <input x-model="q" @input="onQuery()" type="search" autocomplete="off" autocapitalize="characters"
               placeholder="اكتب جزءاً من اللوحة (حروف أو أرقام)"
               class="w-full rounded-xl border-2 border-slate-300 focus:border-slate-900 px-4 py-4 text-xl outline-none">
        <div x-show="loading" class="text-slate-500 text-sm">جاري البحث…</div>
        <div x-show="searched && !loading && results.length === 0" class="text-slate-600">
            لا توجد نتائج. <a href="{{ route('vehicles.create') }}" class="underline font-bold">إضافة مركبة جديدة</a>
        </div>

        <template x-for="v in results" :key="v.id">
            <article class="rounded-2xl border-2 p-4 space-y-3" :class="v.is_inside ? 'border-green-500' : 'border-slate-300'">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-2xl font-extrabold tracking-wide" dir="auto" x-text="v.plate"></div>
                        <div class="text-slate-600"><span x-text="v.type_label"></span> · <span x-text="v.category_label"></span></div>
                    </div>
                    <span class="rounded-full px-3 py-1 text-sm font-bold whitespace-nowrap"
                          :class="v.is_inside ? 'bg-green-100 text-green-800' : 'bg-slate-200 text-slate-700'"
                          x-text="v.is_inside ? ('داخل' + (v.zone ? ' · ' + v.zone : '')) : 'خارج الموقع'"></span>
                </div>

                <div x-show="v.notes" class="rounded-xl border-s-8 px-3 py-2 font-medium" :class="noteClass(v.note_level)" x-text="v.notes"></div>
                <div x-show="v.expired" class="rounded-xl bg-red-100 text-red-900 px-3 py-2 font-bold">انتهت صلاحية التصريح (<span x-text="v.valid_until"></span>)</div>

                <div class="text-sm text-slate-700 space-y-1">
                    <div x-show="v.driver_name"><span x-text="v.driver_name"></span><span x-show="v.organization"> — <span x-text="v.organization"></span></span></div>
                    <div x-show="v.driver_phone" dir="ltr" class="text-start"><span x-text="v.driver_phone"></span></div>
                </div>

                <div class="grid grid-cols-2 gap-2" x-show="v.tel">
                    <a :href="v.tel" class="h-12 flex items-center justify-center rounded-xl bg-slate-800 text-white font-bold">اتصال بالسائق</a>
                    <a :href="v.wa" target="_blank" rel="noopener" class="h-12 flex items-center justify-center rounded-xl bg-emerald-600 text-white font-bold">واتساب</a>
                </div>

                @if(auth()->user()->hasRole('admin','control','supervisor','gate'))
                <div class="grid grid-cols-2 gap-2">
                    <button @click="move(v,'entry')" class="h-14 rounded-xl bg-green-600 active:bg-green-700 text-white text-lg font-extrabold">تسجيل دخول</button>
                    <button @click="move(v,'exit')" class="h-14 rounded-xl bg-red-600 active:bg-red-700 text-white text-lg font-extrabold">تسجيل خروج</button>
                </div>
                @endif
                <div class="grid grid-cols-2 gap-2">
                    <a :href="`{{ url('/incidents/create') }}?vehicle=${v.id}`" class="h-11 flex items-center justify-center rounded-xl border-2 border-red-500 text-red-700 font-bold">إضافة بلاغ</a>
                    <a :href="`{{ url('/vehicles') }}/${v.id}/edit`" class="h-11 flex items-center justify-center rounded-xl border-2 border-slate-300 text-slate-600 font-medium">تعديل البيانات</a>
                </div>
            </article>
        </template>
    </section>
</div>
@endif
<a href="{{ route('incidents.create') }}" class="fixed bottom-5 start-5 z-40 h-14 px-5 rounded-full bg-red-600 text-white font-extrabold shadow-lg flex items-center gap-2">بلاغ جديد</a>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce }}">
function fieldApp(initialZones) {
    const csrf = document.querySelector('meta[name=csrf-token]').content;
    const uuid = () => (window.crypto && crypto.randomUUID) ? crypto.randomUUID()
        : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => { const r = Math.random() * 16 | 0; return (c === 'x' ? r : (r & 3 | 8)).toString(16); });

    async function api(url, method = 'GET', body = null) {
        const res = await fetch(url, {
            method, credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: body ? JSON.stringify(body) : null,
        });
        let data = {}; try { data = await res.json(); } catch (e) {}
        return { ok: res.ok, status: res.status, data };
    }

    return {
        zones: initialZones, zoneId: '', q: '', results: [], loading: false, searched: false,
        online: navigator.onLine, msg: null, timer: null, seq: 0, msgTimer: null,
        adjustTimers: {}, pendingAdjustments: {}, sendingAdjustments: {},

        init() {
            this.zoneId = '';
            window.addEventListener('online', () => { this.online = true; this.refreshZones(); });
            window.addEventListener('offline', () => this.online = false);
            setInterval(() => this.refreshZones(), 5000);
        },
        get zone() { return this.zones.find(z => String(z.id) === String(this.zoneId)); },

        flash(text, ok = true) {
            this.msg = { text, ok }; clearTimeout(this.msgTimer);
            this.msgTimer = setTimeout(() => this.msg = null, 3500);
        },

        async refreshZones() {
            if (!this.online) return;
            if (Object.values(this.sendingAdjustments).some(Boolean) || Object.values(this.pendingAdjustments).some(Boolean)) return;
            try { const r = await api('/api/zones/state'); if (r.ok) this.zones = r.data.zones; } catch (e) { this.online = false; }
        },

        updateCount(zone, count) {
            const safeCount = Math.max(0, Number(count));
            const percent = zone.capacity > 0 ? Math.round(safeCount / zone.capacity * 100) : 0;
            const status = zone.capacity > 0 && safeCount > zone.capacity ? 'over'
                : zone.capacity > 0 && safeCount === zone.capacity ? 'full'
                : percent >= zone.threshold ? 'warning' : 'ok';
            Object.assign(zone, { count: safeCount, remaining: Math.max(0, zone.capacity - safeCount), percent, status });
        },

        syncZone(serverZone, queuedDelta = 0) {
            const zone = this.zones.find(z => String(z.id) === String(serverZone.id));
            if (!zone) return;
            Object.assign(zone, serverZone);
            this.updateCount(zone, Number(serverZone.count) + queuedDelta);
        },

        adjust(zoneId, delta) {
            const key = String(zoneId);
            const zone = this.zones.find(z => String(z.id) === key);
            if (!zone || (delta < 0 && zone.count === 0)) return;

            this.updateCount(zone, zone.count + delta);
            this.pendingAdjustments[key] = (this.pendingAdjustments[key] || 0) + delta;
            clearTimeout(this.adjustTimers[key]);
            this.adjustTimers[key] = setTimeout(() => this.flushAdjustment(key), 140);
        },

        async flushAdjustment(key) {
            if (this.sendingAdjustments[key]) return;
            const delta = this.pendingAdjustments[key] || 0;
            if (!delta) return;

            this.pendingAdjustments[key] = 0;
            this.sendingAdjustments[key] = true;
            let refreshAfterFailure = false;
            try {
                const r = await api(`/api/zones/${key}/adjust`, 'POST', { delta, client_uuid: uuid() });
                const queued = this.pendingAdjustments[key] || 0;
                if (r.ok && r.data.zone) {
                    this.syncZone(r.data.zone, queued);
                } else {
                    const zone = this.zones.find(z => String(z.id) === key);
                    if (zone) this.updateCount(zone, zone.count - delta);
                    this.flash(r.data.message || 'تعذّر تحديث العدّاد', false);
                }
            } catch (e) {
                const zone = this.zones.find(z => String(z.id) === key);
                if (zone) this.updateCount(zone, zone.count - delta);
                this.flash('تعذّر الاتصال — أعد المحاولة بعد عودة الشبكة', false);
                refreshAfterFailure = true;
            } finally {
                this.sendingAdjustments[key] = false;
                if (this.pendingAdjustments[key]) this.flushAdjustment(key);
                else if (refreshAfterFailure) this.refreshZones();
            }
        },

        onQuery() { clearTimeout(this.timer); this.timer = setTimeout(() => this.search(), 250); },
        async search() {
            const q = this.q.trim();
            if (q.length < 2) { this.results = []; this.searched = false; return; }
            const my = ++this.seq; this.loading = true;
            try {
                const r = await api('/api/vehicles/search?q=' + encodeURIComponent(q));
                if (my !== this.seq) return;
                this.results = r.ok ? r.data.vehicles : []; this.searched = true;
            } catch (e) { this.flash('تعذّر البحث — تحقق من الاتصال', false); }
            finally { if (my === this.seq) this.loading = false; }
        },

        async move(v, type, force = false) {
            if (!this.zoneId) return this.flash('اختر منطقتك أولاً', false);
            let r;
            try { r = await api(`/api/vehicles/${v.id}/movement`, 'POST', { zone_id: this.zoneId, type, force, client_uuid: uuid() }); }
            catch (e) { return this.flash('لا يوجد اتصال — لم تُسجَّل العملية', false); }

            if (r.ok) {
                this.zones = r.data.zones;
                Object.assign(v, r.data.vehicle);
                return this.flash((type === 'entry' ? 'تم تسجيل دخول ' : 'تم تسجيل خروج ') + v.plate);
            }
            if (r.status === 422 && r.data.confirm && confirm(r.data.message + '\nهل تريد المتابعة رغم ذلك؟')) {
                return this.move(v, type, true);
            }
            this.flash(r.data.message || 'تعذّر تنفيذ العملية', false);
        },

        async setCount() {
            const v = prompt('العدد الفعلي الآن في ' + this.zone.name + ':', this.zone.count);
            if (v === null || v.trim() === '' || isNaN(+v) || +v < 0) return;
            const r = await api(`/api/zones/${this.zoneId}/set`, 'POST', { count: parseInt(v, 10) });
            if (r.ok) { this.zones = r.data.zones; this.flash('تم تصحيح العدّاد'); } else this.flash(r.data.message || 'تعذّر التصحيح', false);
        },

        statusLabel: s => ({ ok: 'متاح', warning: 'يقارب الامتلاء', full: 'ممتلئ', over: 'تجاوز السعة' })[s],
        statusClass: s => ({ ok: 'bg-green-100 text-green-800', warning: 'bg-yellow-100 text-yellow-800', full: 'bg-red-100 text-red-800', over: 'bg-red-700 text-white' })[s],
        barClass: s => ({ ok: 'bg-green-500', warning: 'bg-yellow-500', full: 'bg-red-500', over: 'bg-red-800' })[s],
        noteClass: l => ({ info: 'bg-sky-100 border-sky-500 text-sky-900', allow: 'bg-green-100 border-green-600 text-green-900',
                            warning: 'bg-yellow-100 border-yellow-500 text-yellow-900', deny: 'bg-red-100 border-red-600 text-red-900' })[l],
    };
}
</script>
@endpush
