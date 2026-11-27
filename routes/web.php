<?php

use App\Modules\Logistics\Presentation\Http\Controllers\AdminAttendanceController;
use App\Modules\Logistics\Presentation\Http\Controllers\AttendanceReportController;
use App\Modules\Logistics\Presentation\Http\Controllers\DashboardController;
use App\Modules\Logistics\Presentation\Http\Controllers\DriverAttendanceController;
use App\Modules\Logistics\Presentation\Http\Controllers\LogisticsAdminController;
use App\Modules\Logistics\Presentation\Http\Controllers\TimeTrackingController;
use App\Modules\Logistics\Presentation\Http\Controllers\VehicleController;
use App\Modules\Users\Presentation\Http\Controllers\AuthController;
use App\Modules\Users\Presentation\Http\Controllers\ProfileController;
use App\Modules\Users\Presentation\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

// Autenticación
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
// Límite por correo+IP dentro del controlador (5/min, con mensaje claro).
// Este throttle por IP es solo un tope general contra ataques masivos.
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1');

Route::middleware(['auth', 'active'])->group(function () {

    /**
     * ==========================================================
     * DASHBOARD (según rol)
     * - Conductor: ve home con asistencia (crm.home)
     * - Administrador: ve home admin (crm.admin_home) SIN asistencia
     * ==========================================================
     */
    Route::get('/dashboard', function () {

        $user = auth()->user();

        // ✅ Conductor: home operativo con asistencia
        if ($user->hasRole('Conductor')) {
            return app(DashboardController::class)->index();
        }

        // ✅ Admin: home administrativo sin check-in/out
        if ($user->hasRole('Administrador')) {
            return view('crm.admin_home', [
                'user' => $user,
            ]);
        }

        // ✅ Cualquier otro rol: restringido
        abort(403);

    })->name('dashboard');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Mantiene viva la sesión mientras la app está abierta (lo llama el layout).
    Route::get('/keep-alive', fn () => response()->noContent())->name('keep-alive');

    // ==========================================================
    // MI PERFIL (todos los usuarios autenticados)
    // ==========================================================
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    // ==========================================================
    // MÓDULO: ASISTENCIA
    // ==========================================================
    Route::prefix('attendance')->name('attendance.')->group(function () {

        // ✅ Solo Conductor marca asistencia
        Route::middleware(['role:Conductor'])->group(function () {
            Route::post('/check-in', [DriverAttendanceController::class, 'checkIn'])->name('checkin');
            Route::post('/check-out', [DriverAttendanceController::class, 'checkOut'])->name('checkout');
            Route::post('/manual', [DriverAttendanceController::class, 'manualAttendance'])->name('manual');
            Route::delete('/manual/{id}', [DriverAttendanceController::class, 'deleteManual'])->name('manual.delete');
            Route::put('/{id}', [DriverAttendanceController::class, 'update'])->whereNumber('id')->name('update');
            Route::get('/my-history', [DriverAttendanceController::class, 'myHistory'])->name('my-history');
        });

        // Reportes solo para Administrador
        Route::middleware(['role:Administrador'])->group(function () {
            Route::get('/report', [AttendanceReportController::class, 'index'])->name('report');
            Route::get('/export', [AttendanceReportController::class, 'export'])->name('export');
            Route::get('/export-excel', [AttendanceReportController::class, 'exportExcel'])->name('export-excel');
            Route::get('/refresh-cache/{userId}', [AttendanceReportController::class, 'refreshCache'])->name('refresh-cache');

            // Corrección de jornadas por el admin (con motivo + historial)
            Route::get('/admin/{id}/edit', [AdminAttendanceController::class, 'edit'])->whereNumber('id')->name('admin.edit');
            Route::put('/admin/{id}', [AdminAttendanceController::class, 'update'])->whereNumber('id')->name('admin.update');
            Route::delete('/admin/{id}', [AdminAttendanceController::class, 'destroy'])->whereNumber('id')->name('admin.destroy');
        });
    });

    // ==========================================================
    // MÓDULO: LOGÍSTICA
    // - Conductor: opera (start/end/history)
    // - Administrador: solo observa
    // ==========================================================
    Route::prefix('logistics')->name('logistics.')->group(function () {

        // Vista principal: cambia según rol
        Route::get('/', function (Request $request) {
            return auth()->user()->hasRole('Administrador')
                ? app(LogisticsAdminController::class)->index($request)
                : app(DashboardController::class)->logisticsModule($request);
        })->name('index');

        // ------------------------------------------
        // Acciones del CONDUCTOR (operativas)
        // ------------------------------------------
        Route::middleware(['role:Conductor'])->group(function () {
            Route::post('/start', [TimeTrackingController::class, 'start'])->name('start');
            Route::post('/end', [TimeTrackingController::class, 'end'])->name('end');
            Route::post('/manual-trip', [TimeTrackingController::class, 'manualTrip'])->name('manual-trip');
            Route::delete('/manual-trip/{id}', [TimeTrackingController::class, 'deleteManualTrip'])->name('manual-trip.delete');
            Route::put('/my-trip/{id}', [TimeTrackingController::class, 'updateTrip'])->whereNumber('id')->name('my-trip.update');
        });

        // ------------------------------------------
        // Acciones del ADMINISTRADOR (solo observar)
        // ------------------------------------------
        Route::middleware(['role:Administrador'])->group(function () {
            Route::get('/export/tracking', [LogisticsAdminController::class, 'exportTracking'])->name('export.tracking');
            Route::post('/approve/{id}', [LogisticsAdminController::class, 'approve'])->name('approve');
            Route::post('/approve-bulk', [LogisticsAdminController::class, 'approveBulk'])->name('approve-bulk');
            Route::post('/disapprove/{id}', [LogisticsAdminController::class, 'disapprove'])->name('disapprove');
            Route::get('/trip/{id}', [LogisticsAdminController::class, 'showTrip'])->name('trip.show');
        });
    });

    // ==========================================================
    // MÓDULO: VEHÍCULOS
    // - Conductor y admin: agregar un carro que no está en la lista
    // - Admin: catálogo, descripción, activar/desactivar
    // ==========================================================
    Route::prefix('vehicles')->name('vehicles.')->group(function () {
        Route::post('/', [VehicleController::class, 'store'])->name('store');

        Route::middleware(['role:Administrador'])->group(function () {
            Route::get('/', [VehicleController::class, 'index'])->name('index');
            Route::put('/{id}', [VehicleController::class, 'update'])->whereNumber('id')->name('update');
            Route::post('/{id}/toggle-active', [VehicleController::class, 'toggleActive'])->whereNumber('id')->name('toggle-active');
        });
    });

    // ==========================================================
    // MÓDULO: USUARIOS (Admin)
    // ==========================================================
    Route::middleware(['role:Administrador'])->prefix('users')->name('users.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::get('/create', [UserController::class, 'create'])->name('create');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [UserController::class, 'edit'])->name('edit');
        Route::put('/{id}', [UserController::class, 'update'])->name('update');
        Route::post('/{id}/toggle-active', [UserController::class, 'toggleActive'])->name('toggle-active');
        Route::get('/{id}/password', [UserController::class, 'editPassword'])->name('password.edit');
        Route::put('/{id}/password', [UserController::class, 'updatePassword'])->name('password.update');
    });
});
