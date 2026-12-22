@extends('layouts.app')
@section('title', 'بلاغ جديد')
@section('content')
@if(!$event)
    <div class="rounded-xl bg-yellow-100 border border-yellow-400 p-4">لا توجد فعالية نشطة، لا يمكن إنشاء بلاغ.</div>
@else
<div x-data="incidentForm({{ Js::from(['zones' => $zones, 'types' => \App\Models\Incident::TYPES, 'vehicle' => $vehicle]) }})" x-init="init()" x-cloak class="max-w-2xl mx-auto space-y-4">
    <h1 class="text-2xl font-extrabold">بلاغ جديد</h1>

    <div x-show="error" class="rounded-xl bg-red-100 border border-red-400 text-red-900 px-4 py-3 whitespace-pre-line" x-text="error"></div>
    <div x-show="!online" class="rounded-xl bg-red-100 border border-red-400 text-red-900 px-4 py-3 font-bold">ما فيه اتصال. البلاغ ما راح ينرسل لين يرجع الاتصال. بياناتك محفوظة بالصفحة، لا تقفلها.</div>

    {{-- 1. نوع البلاغ --}}
    <section class="bg-white rounded-2xl shadow p-4">
        <div class="font-bold mb-3">1) نوع البلاغ</div>
        <div class="grid grid-cols-2 gap-3">
            <template x-for="(label, key) in types" :key="key">
                <button type="button" @click="type = key"
                        class="min-h-[64px] rounded-2xl border-2 px-3 py-3 text-base font-bold leading-snug"
                        :class="type === key ? 'border-red-600 bg-red-50 text-red-800' : 'border-slate-300 bg-white'" x-text="label"></button>
            </template>
        </div>
    </section>

    {{-- 2. المركبة --}}
    <section class="bg-white rounded-2xl shadow p-4 space-y-3">
        <div class="font-bold">2) المركبة</div>

        <template x-if="vehicle">
            <div class="rounded-2xl border-2 border-slate-400 p-3 space-y-2">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="text-2xl font-extrabold" dir="auto" x-text="vehicle.plate"></div>
                        <div class="text-slate-600"><span x-text="vehicle.type_label"></span><span x-show="vehicle.driver_name"> · <span x-text="vehicle.driver_name"></span></span></div>
                    </div>
                    <button type="button" @click="clearVehicle()" class="text-sm underline text-slate-600">تغيير</button>
                </div>
                <div x-show="vehicle.notes" class="rounded-xl border-s-8 px-3 py-2 font-medium" :class="noteClass(vehicle.note_level)" x-text="vehicle.notes"></div>
                <p x-show="vehicle.note_level === 'allow'" class="text-sm text-green-800 font-bold">تنبيه: لهذه المركبة ملاحظة «مسموح» — تأكد قبل رفع بلاغ.</p>
            </div>
        </template>

        <template x-if="!vehicle">
            <div class="space-y-2">
                <input x-model="plateText" @input="onPlate()" autocomplete="off" dir="auto" autocapitalize="characters"
                       placeholder="رقم اللوحة (اختياري إن وصفت الحالة)"
                       class="w-full rounded-xl border-2 border-slate-300 focus:border-slate-900 px-4 py-3 text-xl outline-none">
                <template x-for="v in matches" :key="v.id">
                    <button type="button" @click="pick(v)" class="w-full text-start rounded-xl border-2 border-slate-300 px-3 py-2 flex items-center justify-between">
                        <span><b dir="auto" x-text="v.plate"></b> <span class="text-slate-500 text-sm" x-text="v.type_label + (v.driver_name ? ' · ' + v.driver_name : '')"></span></span>
                        <span class="text-sm text-slate-600">اختيار</span>
                    </button>
                </template>
                <p class="text-xs text-slate-500">إذا كانت اللوحة مسجّلة، نربطها بالبلاغ. وإذا ما كانت، نحفظها مثل ما كتبتها.</p>
            </div>
        </template>
    </section>

    {{-- 3. الموقع --}}
    <section class="bg-white rounded-2xl shadow p-4 space-y-3">
        <div class="font-bold">3) الموقع والمنطقة</div>
        <select x-model="zoneId" @change="localStorage.setItem('ops_zone_id', zoneId)" class="w-full rounded-xl border border-slate-300 px-3 py-3 text-lg">
            <option value="">— المنطقة (اختياري) —</option>
            <template x-for="z in zones" :key="z.id"><option :value="z.id" x-text="z.name"></option></template>
        </select>
        <div class="flex items-center justify-between gap-3">
            <span class="text-sm" :class="lat ? 'text-green-700 font-bold' : 'text-slate-600'" x-text="geoMsg"></span>
            <button type="button" @click="locate()" class="rounded-xl bg-slate-800 text-white px-4 py-2 font-bold whitespace-nowrap">تحديد الموقع</button>
        </div>
    </section>

    {{-- 4. الصور --}}
    <section class="bg-white rounded-2xl shadow p-4 space-y-3">
        <div class="font-bold">4) الصور (حتى 4)</div>
        <div class="grid grid-cols-2 gap-2" x-show="photos.length < 4">
            <label class="h-14 rounded-xl bg-slate-900 text-white font-bold flex items-center justify-center cursor-pointer">
                الكاميرا
                <input type="file" accept="image/*" capture="environment" class="hidden" @change="addPhotos($event)">
            </label>
            <label class="h-14 rounded-xl bg-slate-200 font-bold flex items-center justify-center cursor-pointer">
                من المعرض
                <input type="file" accept="image/*" multiple class="hidden" @change="addPhotos($event)">
            </label>
        </div>
        <div class="grid grid-cols-4 gap-2">
            <template x-for="(p, i) in photos" :key="p.url">
                <div class="relative aspect-square rounded-xl overflow-hidden bg-slate-200">
                    <img :src="p.url" class="w-full h-full object-cover" alt="">
                    <button type="button" @click="removePhoto(i)" class="absolute top-1 end-1 bg-black/70 text-white rounded-full w-7 h-7 leading-7 text-center">✕</button>
                </div>
            </template>
        </div>
    </section>

    {{-- 5. الوصف --}}
    <section class="bg-white rounded-2xl shadow p-4 space-y-2">
        <div class="font-bold">5) وصف مختصر</div>
        <textarea x-model="description" rows="3" maxlength="1000" class="w-full rounded-xl border border-slate-300 px-3 py-3"
                  placeholder="مثال: شاحنة تعيق مدخل منطقة التحميل 1"></textarea>
    </section>

    <button type="button" @click="submit()" :disabled="submitting || !online"
            class="w-full h-16 rounded-2xl bg-red-600 active:bg-red-700 disabled:opacity-50 text-white text-xl font-extrabold"
            x-text="submitting ? 'جاري الإرسال…' : 'إرسال البلاغ'"></button>
</div>
@endif
@endsection

@push('scripts')
<script nonce="{{ $cspNonce }}">
function incidentForm(cfg) {
    const csrf = document.querySelector('meta[name=csrf-token]').content;
    const uuid = () => (window.crypto && crypto.randomUUID) ? crypto.randomUUID()
        : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => { const r = Math.random() * 16 | 0; return (c === 'x' ? r : (r & 3 | 8)).toString(16); });

    // ضغط الصورة قبل الرفع (شبكة الميدان ضعيفة): أبعاد أقصاها 1600px و JPEG بجودة 0.8
    async function compress(file, max = 1600, quality = 0.8) {
        try {
            const bmp = await createImageBitmap(file, { imageOrientation: 'from-image' });
            const scale = Math.min(1, max / Math.max(bmp.width, bmp.height));
            const c = document.createElement('canvas');
            c.width = Math.round(bmp.width * scale); c.height = Math.round(bmp.height * scale);
            c.getContext('2d').drawImage(bmp, 0, 0, c.width, c.height);
            const blob = await new Promise(r => c.toBlob(r, 'image/jpeg', quality));
            return blob || file;
        } catch (e) { return file; }
    }

    return {
        zones: cfg.zones, types: cfg.types, vehicle: cfg.vehicle || null,
        type: '', plateText: '', matches: [], zoneId: '', description: '', photos: [],
        lat: null, lng: null, acc: null, geoMsg: 'الموقع غير محدد', error: '', submitting: false,
        online: navigator.onLine, timer: null, seq: 0, clientUuid: uuid(),

        init() {
            const saved = localStorage.getItem('ops_zone_id');
            if (this.zones.some(z => String(z.id) === saved)) this.zoneId = saved;
            if (this.vehicle && this.vehicle.zone) {
                const z = this.zones.find(z => z.name === this.vehicle.zone); if (z && !this.zoneId) this.zoneId = String(z.id);
            }
            window.addEventListener('online', () => this.online = true);
            window.addEventListener('offline', () => this.online = false);
            this.locate();
        },

        locate() {
            if (!window.isSecureContext) { this.geoMsg = 'تحديد الموقع يتطلب اتصالاً آمناً (HTTPS)'; return; }
            if (!navigator.geolocation) { this.geoMsg = 'الجهاز لا يدعم تحديد الموقع'; return; }
            this.geoMsg = 'جاري تحديد الموقع…';
            navigator.geolocation.getCurrentPosition(p => {
                this.lat = p.coords.latitude; this.lng = p.coords.longitude; this.acc = Math.round(p.coords.accuracy);
                this.geoMsg = `تم تحديد الموقع (دقة ±${this.acc} م)`;
            }, e => { this.geoMsg = e.code === 1 ? 'تم رفض إذن الموقع' : 'تعذّر تحديد الموقع'; },
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 10000 });
        },

        onPlate() {
            clearTimeout(this.timer);
            this.timer = setTimeout(async () => {
                const q = this.plateText.trim();
                if (q.length < 2) { this.matches = []; return; }
                const my = ++this.seq;
                try {
                    const res = await fetch('/api/vehicles/search?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                    const data = await res.json();
                    if (my === this.seq) this.matches = (data.vehicles || []).slice(0, 4);
                } catch (e) {}
            }, 250);
        },
        pick(v) { this.vehicle = v; this.plateText = ''; this.matches = []; },
        clearVehicle() { this.vehicle = null; },

        async addPhotos(ev) {
            const files = Array.from(ev.target.files || []); ev.target.value = '';
            for (const f of files) {
                if (this.photos.length >= 4) break;
                const blob = await compress(f);
                this.photos.push({ blob, url: URL.createObjectURL(blob) });
            }
        },
        removePhoto(i) { URL.revokeObjectURL(this.photos[i].url); this.photos.splice(i, 1); },

        async submit() {
            this.error = '';
            if (!this.type) { this.error = 'اختر نوع البلاغ.'; return window.scrollTo({ top: 0, behavior: 'smooth' }); }
            if (!this.vehicle && !this.plateText.trim() && !this.description.trim()) {
                this.error = 'أدخل رقم اللوحة أو اكتب وصفاً للحالة.'; return window.scrollTo({ top: 0, behavior: 'smooth' });
            }
            this.submitting = true;
            const fd = new FormData();
            fd.append('incident_type', this.type);
            fd.append('client_uuid', this.clientUuid);          // نفس المعرّف عند إعادة المحاولة: لا يتكرر البلاغ
            if (this.vehicle) fd.append('vehicle_id', this.vehicle.id); else if (this.plateText.trim()) fd.append('plate_text', this.plateText.trim());
            if (this.zoneId) fd.append('zone_id', this.zoneId);
            if (this.description.trim()) fd.append('description', this.description.trim());
            if (this.lat !== null) { fd.append('lat', this.lat); fd.append('lng', this.lng); if (this.acc !== null) fd.append('accuracy', this.acc); }
            this.photos.forEach((p, i) => fd.append('photos[]', p.blob, `photo-${i + 1}.jpg`));

            try {
                const res = await fetch('/incidents', { method: 'POST', body: fd, credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf } });
                let data = {}; try { data = await res.json(); } catch (e) {}
                if (res.ok && data.url) { location.href = data.url; return; }
                if (res.status === 419) this.error = 'انتهت الجلسة. حدّث الصفحة وسجّل الدخول (انسخ وصف البلاغ أولاً).';
                else if (data.errors) this.error = Object.values(data.errors).flat().join('\n');
                else this.error = data.message || 'تعذّر إرسال البلاغ، حاول مرة أخرى.';
            } catch (e) {
                this.error = 'تعذّر الاتصال بالخادم — لم يُرسل البلاغ. بياناتك ما زالت محفوظة، أعد المحاولة.';
            }
            this.submitting = false; window.scrollTo({ top: 0, behavior: 'smooth' });
        },

        noteClass: l => ({ info: 'bg-sky-100 border-sky-500 text-sky-900', allow: 'bg-green-100 border-green-600 text-green-900',
                            warning: 'bg-yellow-100 border-yellow-500 text-yellow-900', deny: 'bg-red-100 border-red-600 text-red-900' })[l],
    };
}
</script>
@endpush
