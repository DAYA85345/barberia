<?php

use App\Http\Controllers\Admin\BarberoController;
use App\Http\Controllers\Admin\HorarioController;
use App\Http\Controllers\Admin\ServicioController;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\ConsultaController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\ReservaController;
use Illuminate\Support\Facades\Route;

// ---------- Público (sin cuenta) ----------
Route::get('/', [CatalogoController::class, 'index'])->name('inicio');
Route::get('/reservar', [ReservaController::class, 'create'])->name('reservar');
Route::post('/reservar', [ReservaController::class, 'store'])->name('reservar.store');
Route::get('/reserva-confirmada', [ReservaController::class, 'confirmacion'])->name('reservar.confirmacion');
Route::get('/mi-cita', [ConsultaController::class, 'form'])->name('consulta');
Route::post('/mi-cita', [ConsultaController::class, 'buscar'])->name('consulta.buscar');
Route::post('/mi-cita/cancelar', [ConsultaController::class, 'cancelar'])->name('consulta.cancelar');

// ---------- Acceso del personal ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'form'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ---------- Administrador y barbero: agenda ----------
Route::middleware(['auth', 'rol:admin,barbero'])->group(function () {
    Route::get('/agenda', [AgendaController::class, 'index'])->name('agenda.index');
});
// Cambiar el estado de una cita: SOLO el administrador (el barbero únicamente consulta).
Route::post('/agenda/{id}/estado', [AgendaController::class, 'estado'])
    ->middleware(['auth', 'rol:admin'])->whereNumber('id')->name('agenda.estado');

// ---------- Solo administrador ----------
Route::middleware(['auth', 'rol:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::view('/', 'admin.inicio')->name('inicio');
    Route::resource('servicios', ServicioController::class)->except(['show']);
    Route::resource('barberos', BarberoController::class)->only(['index', 'store', 'edit', 'update']);
    Route::get('barberos/{barbero}/horarios', [HorarioController::class, 'index'])->name('barberos.horarios');
    Route::post('barberos/{barbero}/horarios', [HorarioController::class, 'store'])->name('barberos.horarios.store');
    Route::delete('barberos/{barbero}/horarios/{horario}', [HorarioController::class, 'destroy'])->name('barberos.horarios.destroy');
    Route::get('reportes', [ReporteController::class, 'index'])->name('reportes');
});
