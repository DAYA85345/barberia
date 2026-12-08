<?php

namespace App\Http\Controllers;

use App\Services\ReservaService;
use Illuminate\Http\Request;

class ReporteController extends Controller
{
    public function index(Request $request)
    {
        $hoy = date('Y-m-d');
        $desde = (string) $request->query('desde', date('Y-m-01'));
        $hasta = (string) $request->query('hasta', $hoy);

        $error = null;
        $dd = \DateTime::createFromFormat('Y-m-d', $desde);
        $hh = \DateTime::createFromFormat('Y-m-d', $hasta);
        if (! $dd || $dd->format('Y-m-d') !== $desde || ! $hh || $hh->format('Y-m-d') !== $hasta) {
            $error = 'Las fechas no son válidas.';
        } elseif ($desde > $hasta) {
            $error = 'La fecha «desde» no puede ser mayor que «hasta».';
        } elseif ($dd->diff($hh)->days > 366) {
            $error = 'El rango no puede ser mayor a un año.';
        }
        if ($error !== null) {
            $desde = date('Y-m-01');
            $hasta = $hoy;
        }
        $r = ReservaService::reporte($desde, $hasta);
        return view('reportes.index', compact('r', 'desde', 'hasta', 'error'));
    }
}
