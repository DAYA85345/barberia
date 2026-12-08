<?php

namespace App\Http\Controllers;

use App\Services\Reglas;
use App\Services\ReservaException;
use App\Services\ReservaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/** El cliente consulta o cancela su cita con código + teléfono (sin cuenta). */
class ConsultaController extends Controller
{
    public function form()
    {
        return view('consultar', ['cita' => null]);
    }

    public function buscar(Request $request)
    {
        [$codigo, $tel] = $this->datos($request);
        if (! $this->dentroDelLimite($request)) {
            return back()->withInput()->with('error', 'Demasiados intentos. Espera unos minutos.');
        }
        $cita = ReservaService::porCodigo($codigo, $tel);
        if (! $cita) {
            // Mismo mensaje exista o no el código: no se revela si un código es real.
            return back()->withInput()->with('error', 'No encontramos una cita con ese código y teléfono.');
        }
        return view('consultar', ['cita' => $cita, 'tel' => $tel]);
    }

    public function cancelar(Request $request)
    {
        [$codigo, $tel] = $this->datos($request);
        if (! $this->dentroDelLimite($request)) {
            return back()->withInput()->with('error', 'Demasiados intentos. Espera unos minutos.');
        }
        try {
            ReservaService::cancelarCliente($codigo, $tel);
            session()->flash('ok', 'Tu cita fue cancelada. El horario quedó libre.');
        } catch (ReservaException $e) {
            session()->flash('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            session()->flash('error', 'Ocurrió un error inesperado. Inténtalo de nuevo.');
        }
        $cita = ReservaService::porCodigo($codigo, $tel);
        return view('consultar', ['cita' => $cita, 'tel' => $tel]);
    }

    private function datos(Request $request): array
    {
        $request->merge([
            'codigo'   => strtoupper(trim((string) $request->input('codigo'))),
            'telefono' => Reglas::telefonoLimpio($request->input('telefono')),
        ]);
        $d = $request->validate([
            'codigo'   => ['required', 'regex:/^[A-Z0-9]{8}$/'],
            'telefono' => ['required', 'regex:/^\+?[0-9]{7,14}$/'],
        ]);
        return [$d['codigo'], $d['telefono']];
    }

    private function dentroDelLimite(Request $request): bool
    {
        $clave = 'consultas|' . $request->ip();
        if (RateLimiter::tooManyAttempts($clave, 10)) {
            return false;
        }
        RateLimiter::hit($clave, 600);
        return true;
    }
}
