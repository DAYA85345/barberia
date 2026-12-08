<?php

namespace App\Http\Controllers;

use App\Models\Barbero;
use App\Models\Servicio;
use App\Services\Reglas;
use App\Services\ReservaException;
use App\Services\ReservaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class ReservaController extends Controller
{
    public function create(Request $request)
    {
        $servicios = Servicio::where('activo', 1)->orderBy('nombre')->get();
        $barberos = Barbero::where('activo', 1)->orderBy('nombre')->get();

        // Lo elegido en el paso 1 (GET). Se valida contra la lista real.
        $sid = filter_var($request->query('s'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $bid = filter_var($request->query('b'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $fecha = (string) $request->query('f', '');
        $servicio = $sid ? $servicios->firstWhere('id', $sid) : null;
        $barbero = $bid ? $barberos->firstWhere('id', $bid) : null;

        $errorFecha = null;
        $horas = [];
        if ($servicio && $barbero && $fecha !== '') {
            $errorFecha = Reglas::errorFecha($fecha);
            if ($errorFecha === null) {
                $horas = ReservaService::horasLibres($barbero->id, $servicio->id, $fecha);
            }
        }
        return view('reservar', [
            'servicios' => $servicios, 'barberos' => $barberos, 'servicio' => $servicio, 'barbero' => $barbero,
            'sid' => $sid, 'bid' => $bid, 'fecha' => $fecha, 'errorFecha' => $errorFecha, 'horas' => $horas,
            'fechaMax' => Reglas::fechaMax(),
            'atendiendo' => ReservaService::atendiendoAhora(),
        ]);
    }

    public function store(Request $request)
    {
        // Campo trampa para bots: las personas no lo ven y no lo llenan.
        if (trim((string) $request->input('sitio_web')) !== '') {
            return redirect()->route('inicio');
        }

        $request->merge([
            'nombre'   => preg_replace('/\s+/u', ' ', trim((string) $request->input('nombre'))),
            'telefono' => Reglas::telefonoLimpio($request->input('telefono')),
            'email'    => trim((string) $request->input('email')) ?: null,
        ]);

        $d = $request->validate([
            'servicio_id' => ['required', 'integer', 'exists:servicios,id'],
            'barbero_id'  => ['required', 'integer', 'exists:barberos,id'],
            'fecha'       => ['required', 'date_format:Y-m-d'],
            'hora'        => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'nombre'      => ['required', 'string', 'min:2', 'max:80', "regex:/^[\\pL][\\pL\\s.'-]*$/u"],
            'telefono'    => ['required', 'regex:/^(\+51)?9[0-9]{8}$/'],
            'email'       => ['nullable', 'email', 'max:120'],
        ]);

        $volver = ['s' => $d['servicio_id'], 'b' => $d['barbero_id'], 'f' => $d['fecha']];

        if ($e = Reglas::errorFecha($d['fecha'])) {
            return redirect()->route('reservar', $volver)->withInput()->with('error', $e);
        }

        // Límite anti-abuso: 5 reservas cada 10 minutos por conexión.
        $clave = 'reservas|' . $request->ip();
        if (RateLimiter::tooManyAttempts($clave, 5)) {
            return redirect()->route('reservar', $volver)->withInput()
                ->with('error', 'Hiciste varias reservas seguidas. Espera unos minutos o llama a la barbería.');
        }
        RateLimiter::hit($clave, 600);

        try {
            $r = ReservaService::reservar([
                'servicio_id' => (int) $d['servicio_id'], 'barbero_id' => (int) $d['barbero_id'],
                'fecha' => $d['fecha'], 'hora' => $d['hora'], 'nombre' => $d['nombre'],
                'telefono' => $d['telefono'], 'email' => $d['email'] ?? null,
            ]);
        } catch (ReservaException $e) {
            return redirect()->route('reservar', $volver)->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('reservar', $volver)->withInput()
                ->with('error', 'Ocurrió un error inesperado. Inténtalo de nuevo.');
        }

        session(['ultima_reserva' => ['codigo' => $r['codigo'], 'telefono' => $d['telefono']]]);
        return redirect()->route('reservar.confirmacion');
    }

    public function confirmacion()
    {
        $r = session('ultima_reserva');
        $cita = $r ? ReservaService::porCodigo($r['codigo'], $r['telefono']) : null;
        if (! $cita) {
            return redirect()->route('reservar');
        }
        return view('confirmacion', compact('cita'));
    }
}
