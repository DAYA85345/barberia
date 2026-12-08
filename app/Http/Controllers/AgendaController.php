<?php

namespace App\Http\Controllers;

use App\Models\Barbero;
use App\Services\ReservaException;
use App\Services\ReservaService;
use Illuminate\Http\Request;

/** Agenda del día: el barbero ve la suya; el administrador ve la de todos. */
class AgendaController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $fecha = $this->fecha((string) $request->query('f', date('Y-m-d')));

        if ($user->esAdmin()) {
            $barberos = Barbero::where('activo', 1)->orderBy('nombre')->get();
            $bid = filter_var($request->query('b'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
            if ($bid && ! $barberos->contains('id', $bid)) {
                $bid = null;
            }
            $citas = ReservaService::agenda($fecha, $bid);
            return view('agenda.index', compact('citas', 'fecha', 'barberos', 'bid') + ['esAdmin' => true, 'sinBarbero' => false]);
        }

        $barbero = Barbero::where('user_id', $user->id)->where('activo', 1)->first();
        $citas = $barbero ? ReservaService::agenda($fecha, $barbero->id) : collect();
        return view('agenda.index', ['citas' => $citas, 'fecha' => $fecha, 'barberos' => collect(), 'bid' => null,
            'esAdmin' => false, 'sinBarbero' => $barbero === null]);
    }

    public function estado(Request $request, int $id)
    {
        $user = $request->user();
        $d = $request->validate([
            'estado' => ['required', 'in:confirmada,atendida,cancelada'],
            'f'      => ['nullable', 'date_format:Y-m-d'],
        ]);

        $soloBarbero = null;
        if (! $user->esAdmin()) {
            $soloBarbero = Barbero::where('user_id', $user->id)->where('activo', 1)->value('id');
            abort_if($soloBarbero === null, 403, 'Tu cuenta no está vinculada a un barbero activo.');
        }

        try {
            ReservaService::cambiarEstado($id, $d['estado'], $soloBarbero ? (int) $soloBarbero : null);
            session()->flash('ok', 'Cita actualizada: ' . $d['estado'] . '.');
        } catch (ReservaException $e) {
            session()->flash('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            session()->flash('error', 'Ocurrió un error inesperado.');
        }
        return redirect()->route('agenda.index', ['f' => $d['f'] ?? date('Y-m-d')]);
    }

    private function fecha(string $f): string
    {
        $d = \DateTime::createFromFormat('Y-m-d', $f);
        return ($d && $d->format('Y-m-d') === $f) ? $f : date('Y-m-d');
    }
}
