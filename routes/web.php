<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventTeamController;
use App\Http\Controllers\FieldController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MyEventsController;
use App\Http\Controllers\OccupancyController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\ZoneController;
use App\Http\Middleware\EnsureProfileComplete;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

// الأدوار: admin / control / supervisor / gate / marshal
$role = fn (string ...$roles) => EnsureRole::class . ':' . implode(',', $roles);

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () use ($role) {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // الملف الشخصي: متاح دائماً (وهو الصفحة الإلزامية عند أول دخول)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // كل ما عداه يتطلب اكتمال الملف الشخصي
    Route::middleware(EnsureProfileComplete::class)->group(function () use ($role) {
        Route::get('/', HomeController::class)->name('home');

        // الميدان + بيانات القراءة (كل الأدوار)
        Route::get('/field', [FieldController::class, 'index'])->name('field');
        Route::get('/api/vehicles/search', [VehicleController::class, 'search'])->middleware('throttle:60,1')->name('api.vehicles.search');
        Route::get('/api/zones/state', [OccupancyController::class, 'state'])->middleware('throttle:60,1')->name('api.zones.state');

        // تسجيل الحركة والعدّ
        Route::middleware([$role('admin', 'control', 'supervisor', 'gate'), 'throttle:120,1'])->group(function () {
            Route::post('/api/vehicles/{vehicle}/movement', [OccupancyController::class, 'movement']);
            Route::post('/api/zones/{zone}/adjust', [OccupancyController::class, 'adjust']);
        });
        Route::post('/api/zones/{zone}/set', [OccupancyController::class, 'set'])
            ->middleware([$role('admin', 'control', 'supervisor'), 'throttle:30,1']);

        // غرفة العمليات
        Route::get('/board', [OccupancyController::class, 'board'])->name('board')
            ->middleware($role('admin', 'control'));

        // سجل المركبات
        Route::middleware($role('admin', 'control', 'supervisor', 'gate'))->group(function () {
            Route::resource('vehicles', VehicleController::class)->except(['show', 'destroy']);
        });
        Route::delete('/vehicles/{vehicle}', [VehicleController::class, 'destroy'])
            ->name('vehicles.destroy')->middleware($role('admin'));

        // البلاغات والمخالفات (منظم الحركة يرى بلاغاته فقط)
        Route::middleware($role('admin', 'control', 'supervisor', 'gate', 'marshal'))->group(function () {
            Route::get('/incidents', [IncidentController::class, 'index'])->name('incidents.index');
            Route::get('/incidents/create', [IncidentController::class, 'create'])->name('incidents.create');
            Route::post('/incidents', [IncidentController::class, 'store'])->middleware('throttle:15,1')->name('incidents.store');
            Route::get('/incidents/{incident}', [IncidentController::class, 'show'])->whereNumber('incident')->name('incidents.show');
            Route::post('/incidents/{incident}/comments', [IncidentController::class, 'comment'])->whereNumber('incident')->middleware('throttle:30,1')->name('incidents.comments');
            Route::get('/incident-photos/{photo}', [IncidentController::class, 'photo'])->whereNumber('photo')->name('incidents.photo');
        });
        Route::post('/incidents/{incident}/status', [IncidentController::class, 'status'])
            ->whereNumber('incident')->name('incidents.status')->middleware([$role('admin', 'control', 'supervisor'), 'throttle:30,1']);
        Route::middleware($role('admin', 'control'))->group(function () {
            Route::get('/incidents/export', [IncidentController::class, 'export'])->name('incidents.export');
            Route::get('/api/incidents/open', [IncidentController::class, 'open'])->middleware('throttle:60,1')->name('api.incidents.open');
        });

        // ---- الفعاليات من جهة العضو: دعوات، طلبات انضمام، حضوري ----
        Route::get('/my-events', [MyEventsController::class, 'index'])->name('my-events');
        Route::post('/events/{event}/join', [MyEventsController::class, 'requestJoin'])->whereNumber('event')->name('events.join');
        Route::post('/event-members/{member}/respond', [MyEventsController::class, 'respond'])->whereNumber('member')->name('event-members.respond');
        Route::post('/event-members/{member}/withdraw', [MyEventsController::class, 'withdraw'])->whereNumber('member')->name('event-members.withdraw');

        Route::get('/attendance', [AttendanceController::class, 'mine'])->name('attendance.mine');
        Route::post('/shifts/{shift}/check-in', [AttendanceController::class, 'checkIn'])->whereNumber('shift')->middleware('throttle:10,1')->name('shifts.check-in');
        Route::post('/shifts/{shift}/check-out', [AttendanceController::class, 'checkOut'])->whereNumber('shift')->middleware('throttle:10,1')->name('shifts.check-out');

        // ---- إدارة الفريق (أدمن + غرفة العمليات) ----
        Route::middleware($role('admin', 'control'))->group(function () {
            Route::get('/members', [MemberController::class, 'index'])->name('members.index');
            Route::get('/events/{event}/team', [EventTeamController::class, 'show'])->whereNumber('event')->name('events.team');
            Route::post('/events/{event}/invite', [EventTeamController::class, 'invite'])->whereNumber('event')->name('events.invite');
            Route::post('/event-members/{member}/decide', [EventTeamController::class, 'decide'])->whereNumber('member')->name('event-members.decide');

            Route::post('/events/{event}/shifts', [ShiftController::class, 'store'])->whereNumber('event')->name('shifts.store');
            Route::get('/events/{event}/shifts/export', [ShiftController::class, 'export'])->whereNumber('event')->name('shifts.export');
            Route::delete('/shifts/{shift}', [ShiftController::class, 'destroy'])->whereNumber('shift')->name('shifts.destroy');
        });

        // ---- المشرف أيضاً: ملف العضو، التقييم، الحضور اليدوي ----
        Route::middleware($role('admin', 'control', 'supervisor'))->group(function () {
            Route::get('/members/{user}', [MemberController::class, 'show'])->whereNumber('user')->name('members.show');
            Route::post('/event-members/{member}/rating', [EventTeamController::class, 'rate'])->whereNumber('member')->name('event-members.rating');
            Route::get('/events/{event}/shifts', [ShiftController::class, 'index'])->whereNumber('event')->name('shifts.index');
            Route::post('/shifts/{shift}/mark', [ShiftController::class, 'mark'])->whereNumber('shift')->name('shifts.mark');
        });

        // الإدارة (أدمن)
        Route::middleware($role('admin'))->group(function () {
            Route::resource('zones', ZoneController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::resource('events', EventController::class)->only(['index', 'store', 'update']);
            Route::resource('users', UserController::class)->only(['index', 'store', 'update']);
        });
    });
});
