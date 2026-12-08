<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barbero;
use App\Models\Horario;
use App\Services\Reglas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Bloques de atención de cada barbero (RF-03). */
class HorarioController extends Controller
{
    public function index(Barbero $barbero)
    {
        return view('admin.barberos.horarios', ['barbero' => $barbero->load('horarios'), 'dias' => Horario::DIAS]);
    }

    public function store(Request $request, Barbero $barbero)
    {
        $hora = ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'];
        $d = $request->validate([
            'dia_semana'  => ['required', 'integer', 'between:1,7'],
            'hora_inicio' => $hora,
            'hora_fin'    => $hora,
        ]);
        $ini = Reglas::minutos($d['hora_inicio']);
        $fin = Reglas::minutos($d['hora_fin']);

        if ($ini % Reglas::PASO_MIN !== 0 || $fin % Reglas::PASO_MIN !== 0) {
            return back()->withInput()->with('error', 'Las horas deben ir en intervalos de 15 minutos (:00, :15, :30, :45).');
        }
        if ($fin <= $ini) {
            return back()->withInput()->with('error', 'La hora de fin debe ser mayor que la de inicio.');
        }
        if ($fin - $ini < 30) {
            return back()->withInput()->with('error', 'Cada bloque debe durar al menos 30 minutos.');
        }
        // Sin bloques que se crucen el mismo día.
        $cruza = Horario::where('barbero_id', $barbero->id)->where('dia_semana', $d['dia_semana'])
            ->where('hora_inicio', '<', $d['hora_fin'] . ':00')->where('hora_fin', '>', $d['hora_inicio'] . ':00')->exists();
        if ($cruza) {
            return back()->withInput()->with('error', 'Ese bloque se cruza con otro del mismo día.');
        }

        Horario::create(['barbero_id' => $barbero->id] + $d);
        return back()->with('ok', 'Horario agregado.');
    }

    public function destroy(Barbero $barbero, Horario $horario)
    {
        abort_unless($horario->barbero_id === $barbero->id, 404);

        // No se borra un bloque donde ya hay citas por venir.
        $hayCitas = DB::table('citas')
            ->where('barbero_id', $barbero->id)->whereIn('estado', ['pendiente', 'confirmada'])
            ->where('fecha', '>=', date('Y-m-d'))
            ->whereRaw('WEEKDAY(fecha) + 1 = ?', [$horario->dia_semana])
            ->where('hora_inicio', '>=', $horario->hora_inicio)->where('hora_fin', '<=', $horario->hora_fin)
            ->exists();
        if ($hayCitas) {
            return back()->with('error', 'Hay citas por venir dentro de este bloque. Cancélalas o atiéndelas primero.');
        }
        $horario->delete();
        return back()->with('ok', 'Horario eliminado.');
    }
}
