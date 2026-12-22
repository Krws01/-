<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Incident;
use App\Models\IncidentComment;
use App\Models\IncidentPhoto;
use App\Models\ParkingZone;
use App\Models\Vehicle;
use App\Support\ExcelExporter;
use App\Support\IncidentFlow;
use App\Support\PlateNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class IncidentController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['open', 'closed', 'all'])],
            'type' => ['nullable', Rule::in(array_keys(Incident::TYPES))],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $event = Event::active();
        $filter = $filters['status'] ?? 'open';
        $type = $filters['type'] ?? null;
        $q = trim((string) ($filters['q'] ?? ''));

        $incidents = Incident::with(['zone', 'reporter', 'photos'])
            ->visibleTo($request->user())
            ->when($event, fn ($query) => $query->where('event_id', $event->id))
            ->when(!$event, fn ($query) => $query->whereRaw('1 = 0'))
            ->when($filter === 'open', fn ($query) => $query->open())
            ->when($filter === 'closed', fn ($query) => $query->where('status', 'closed'))
            ->when($type && isset(Incident::TYPES[$type]), fn ($query) => $query->where('incident_type', $type))
            ->when($q !== '', function ($query) use ($q) {
                $n = PlateNormalizer::normalize($q);
                $query->where(fn ($w) => $w->where('plate_normalized', 'like', "%{$n}%")
                    ->orWhere('description', 'like', "%{$q}%"));
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('incidents.index', compact('incidents', 'event', 'filter', 'type', 'q'));
    }

    public function create(Request $request)
    {
        $event = Event::active();
        $filters = $request->validate(['vehicle' => ['nullable', 'integer', 'exists:vehicles,id']]);
        $vehicle = !empty($filters['vehicle'])
            ? Vehicle::with('currentZone')->find($filters['vehicle'])
            : null;

        return view('incidents.create', [
            'event'   => $event,
            'zones'   => ParkingZone::stateForEvent($event),
            'vehicle' => $vehicle?->toCard(),
        ]);
    }

    /** يستقبل multipart من الجوال (fetch) ويردّ JSON. */
    public function store(Request $request): JsonResponse
    {
        $event = Event::active();
        if (!$event) {
            return response()->json(['message' => 'لا توجد فعالية نشطة.'], 422);
        }

        $data = $request->validate([
            'incident_type' => ['required', Rule::in(array_keys(Incident::TYPES))],
            'zone_id'       => ['nullable', 'integer', Rule::exists('parking_zones', 'id')->where('event_id', $event->id)],
            'vehicle_id'    => ['nullable', 'integer', 'exists:vehicles,id'],
            'plate_text'    => ['nullable', 'string', 'max:30'],
            'description'   => ['nullable', 'string', 'max:1000'],
            'lat'           => ['nullable', 'numeric', 'between:-90,90'],
            'lng'           => ['nullable', 'numeric', 'between:-180,180'],
            'accuracy'      => ['nullable', 'integer', 'min:0', 'max:100000'],
            'client_uuid'   => ['nullable', 'uuid'],
            'photos'        => ['nullable', 'array', 'max:4'],
            'photos.*'      => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'incident_type.required' => 'اختر نوع البلاغ.',
            'incident_type.in'       => 'نوع البلاغ غير صحيح.',
            'zone_id.exists'         => 'المنطقة غير تابعة للفعالية النشطة.',
            'photos.max'             => 'الحد الأقصى 4 صور.',
            'photos.*.image'         => 'الملف المرفق ليس صورة.',
            'photos.*.mimes'         => 'صيغة الصورة غير مدعومة (jpg / png / webp).',
            'photos.*.max'           => 'حجم الصورة كبير (الحد 10 ميجا).',
            'lat.between'            => 'إحداثيات الموقع غير صحيحة.',
            'lng.between'            => 'إحداثيات الموقع غير صحيحة.',
        ]);

        // إعادة إرسال نفس البلاغ (ضغطة مزدوجة / ضعف شبكة) لا تنشئ بلاغاً ثانياً
        if (!empty($data['client_uuid']) && ($existing = Incident::where('client_uuid', $data['client_uuid'])->first())) {
            return response()->json(['ok' => true, 'url' => route('incidents.show', $existing)]);
        }

        $plateText = PlateNormalizer::display($data['plate_text'] ?? '');
        $normalized = PlateNormalizer::normalize($plateText);
        $vehicle = !empty($data['vehicle_id']) ? Vehicle::find($data['vehicle_id']) : null;

        if (!$vehicle && strlen($normalized) >= 2) {
            $vehicle = Vehicle::where('plate_normalized', $normalized)->first(); // ربط تلقائي إن كانت مسجّلة
        }

        if (!$vehicle && $normalized === '' && trim((string) ($data['description'] ?? '')) === '') {
            throw ValidationException::withMessages(['plate_text' => 'أدخل رقم اللوحة أو اكتب وصفاً للحالة.']);
        }

        $incident = DB::transaction(function () use ($request, $data, $event, $vehicle, $plateText, $normalized) {
            $incident = Incident::create([
                'event_id'          => $event->id,
                'vehicle_id'        => $vehicle?->id,
                'plate_snapshot'    => $vehicle?->plate_number ?? ($plateText ?: null),
                'plate_normalized'  => $vehicle?->plate_normalized ?? ($normalized ?: null),
                'zone_id'           => $data['zone_id'] ?? null,
                'incident_type'     => $data['incident_type'],
                'description'       => $data['description'] ?? null,
                'lat'               => $data['lat'] ?? null,
                'lng'               => $data['lng'] ?? null,
                'location_accuracy' => $data['accuracy'] ?? null,
                'status'            => 'new',
                'reported_by'       => $request->user()->id,
                'client_uuid'       => $data['client_uuid'] ?? null,
            ]);

            foreach ($request->file('photos', []) as $file) {
                $incident->photos()->create(['path' => $file->store("incidents/{$incident->id}", 'local')]);
            }

            $incident->comments()->create([
                'user_id' => $request->user()->id,
                'type'    => 'status',
                'body'    => 'تم إنشاء البلاغ — الحالة: جديد',
            ]);

            return $incident;
        });

        return response()->json(['ok' => true, 'url' => route('incidents.show', $incident)]);
    }

    public function show(Request $request, Incident $incident)
    {
        $this->authorizeView($request, $incident);
        $incident->load(['zone', 'reporter', 'handler', 'photos', 'comments.user', 'vehicle.currentZone']);

        return view('incidents.show', ['incident' => $incident]);
    }

    /** تغيير الحالة: جديد ← قيد المعالجة ← مغلق. */
    public function status(Request $request, Incident $incident)
    {
        $isAdmin = $request->user()->hasRole('admin');

        $data = $request->validate([
            'status'     => ['required', Rule::in(['in_progress', 'closed'])],
            'resolution' => ['required_if:status,closed', 'nullable', Rule::in(array_keys(Incident::RESOLUTIONS))],
            'note'       => ['nullable', 'string', 'max:500'],
        ], [
            'resolution.required_if' => 'اختر نتيجة المعالجة عند إغلاق البلاغ.',
        ]);

        if (!IncidentFlow::canMove($incident->status, $data['status'], $isAdmin)) {
            return back()->withErrors(['status' => 'لا يمكن تغيير الحالة بهذه الصورة.']);
        }

        DB::transaction(function () use ($incident, $data, $request) {
            $closing = $data['status'] === 'closed';

            $incident->update([
                'status'     => $data['status'],
                'resolution' => $closing ? $data['resolution'] : null,
                'closed_at'  => $closing ? now() : null,
                'handled_by' => $incident->handled_by ?? $request->user()->id,
            ]);

            $label = Incident::STATUSES[$data['status']];
            $body = 'الحالة: ' . $label;
            if ($closing) {
                $body .= ' (' . Incident::RESOLUTIONS[$data['resolution']] . ')';
            }
            if (!empty($data['note'])) {
                $body .= ' — ' . $data['note'];
            }

            $incident->comments()->create(['user_id' => $request->user()->id, 'type' => 'status', 'body' => $body]);
        });

        return back()->with('status', 'تم تحديث حالة البلاغ.');
    }

    public function comment(Request $request, Incident $incident)
    {
        $this->authorizeView($request, $incident);

        $data = $request->validate(
            ['body' => ['required', 'string', 'max:1000']],
            ['body.required' => 'اكتب التعليق.']
        );

        $incident->comments()->create(['user_id' => $request->user()->id, 'type' => 'comment', 'body' => $data['body']]);

        return back()->with('status', 'تمت إضافة التعليق.');
    }

    /** الصور خاصة: لا تُخدم إلا لمستخدم مسجّل له حق رؤية البلاغ. */
    public function photo(Request $request, IncidentPhoto $photo)
    {
        $this->authorizeView($request, $photo->incident);
        abort_unless(Storage::disk('local')->exists($photo->path), 404);

        return Storage::disk('local')->response($photo->path);
    }

    /** للوحة غرفة العمليات: عدد البلاغات المفتوحة وآخرها. */
    public function open(): JsonResponse
    {
        $event = Event::active();
        $base = Incident::query()->when($event, fn ($q) => $q->where('event_id', $event->id))->when(!$event, fn ($q) => $q->whereRaw('1 = 0'));

        $items = (clone $base)->open()->with('zone')->latest('id')->limit(8)->get()->map(fn (Incident $i) => [
            'id'     => $i->id,
            'plate'  => $i->plate_snapshot ?: '—',
            'type'   => Incident::TYPES[$i->incident_type] ?? $i->incident_type,
            'zone'   => $i->zone?->name,
            'status' => $i->status,
            'age'    => $i->created_at->locale('ar')->diffForHumans(),
            'url'    => route('incidents.show', $i),
        ]);

        return response()->json([
            'new'         => (clone $base)->where('status', 'new')->count(),
            'in_progress' => (clone $base)->where('status', 'in_progress')->count(),
            'items'       => $items,
        ]);
    }

    /** تصدير تقرير Excel منسق باللغة العربية. */
    public function export()
    {
        $event = Event::active();
        abort_unless($event, 404);

        $rows = Incident::with(['zone', 'reporter', 'handler'])->where('event_id', $event->id)->orderBy('id');

        $exportRows = $rows->lazy()->map(fn (Incident $i) => [
            $i->id, $i->created_at->format('Y-m-d H:i'), Incident::TYPES[$i->incident_type] ?? $i->incident_type,
            Incident::STATUSES[$i->status] ?? $i->status, Incident::RESOLUTIONS[$i->resolution] ?? '',
            $i->plate_snapshot, $i->zone?->name, $i->description, $i->reporter?->name, $i->handler?->name,
            $i->closed_at?->format('Y-m-d H:i'), $i->lat, $i->lng,
        ]);

        return ExcelExporter::download(
            'incidents-' . now()->format('Ymd-His') . '.xlsx',
            'تقرير البلاغات — ' . $event->name,
            ['الرقم', 'الوقت', 'النوع', 'الحالة', 'النتيجة', 'اللوحة', 'المنطقة', 'الوصف', 'المبلّغ', 'المعالِج', 'وقت الإغلاق', 'خط العرض', 'خط الطول'],
            $exportRows,
        );
    }

    private function authorizeView(Request $request, Incident $incident): void
    {
        $user = $request->user();
        abort_if($user->hasRole('marshal') && $incident->reported_by !== $user->id, 403, 'لا تملك صلاحية عرض هذا البلاغ.');
    }
}
