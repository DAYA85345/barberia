<?php

namespace App\Http\Controllers;

use App\Models\Barbero;
use App\Models\Horario;
use App\Models\Servicio;

class CatalogoController extends Controller
{
    public function index()
    {
        $servicios = Servicio::where('activo', 1)->orderBy('nombre')->get();
        $barberos = Barbero::where('activo', 1)->with('horarios')->orderBy('nombre')->get();

        // Resumen del horario: "Lunes: 09:00–13:00 / 15:00–19:00"
        $resumen = [];
        foreach ($barberos as $b) {
            $porDia = [];
            foreach ($b->horarios as $h) {
                $porDia[$h->dia_semana][] = substr($h->hora_inicio, 0, 5) . '–' . substr($h->hora_fin, 0, 5);
            }
            ksort($porDia);
            // Agrupa días con el mismo horario: "Lunes a Sábado: 09:00–13:00 / 15:00–19:00"
            $grupos = [];
            foreach ($porDia as $d => $t) {
                $grupos[implode(' / ', $t)][] = $d;
            }
            $lineas = [];
            foreach ($grupos as $horas => $dias) {
                $tramo = [$dias[0], $dias[0]];
                $tramos = [];
                foreach (array_slice($dias, 1) as $d) {
                    if ($d === $tramo[1] + 1) { $tramo[1] = $d; } else { $tramos[] = $tramo; $tramo = [$d, $d]; }
                }
                $tramos[] = $tramo;
                foreach ($tramos as [$i, $f]) {
                    $nombre = $i === $f ? Horario::DIAS[$i] : (Horario::DIAS[$i] . ' a ' . Horario::DIAS[$f]);
                    $lineas[] = $nombre . ': ' . $horas;
                }
            }
            $resumen[$b->id] = $lineas;
        }
        return view('catalogo', ['atendiendo' => \App\Services\ReservaService::atendiendoAhora()] + compact('servicios', 'barberos', 'resumen'));
    }
}
