<?php

namespace App\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Citas: horas libres, reservar sin cruces, consultar, cancelar, agenda y reportes.
 * La reserva se hace en una transacción que bloquea la fila del barbero (SELECT … FOR UPDATE):
 * si dos personas reservan a la vez, la segunda espera y luego ve el horario ya ocupado.
 * Los triggers de MySQL repiten las reglas como última barrera.
 */
class ReservaService
{
    private const TRANSICIONES = [
        'pendiente'  => ['confirmada', 'atendida', 'cancelada'],
        'confirmada' => ['atendida', 'cancelada'],
    ];

    // ------------------------- Horas libres -------------------------

    /** @return string[] horas de inicio libres ("09:00", "09:15", …) */
    public static function horasLibres(int $barberoId, int $servicioId, string $fecha): array
    {
        if (Reglas::errorFecha($fecha) !== null) {
            return [];
        }
        $dur = DB::table('servicios')->where('id', $servicioId)->where('activo', 1)->value('duracion_min');
        $barberoOk = DB::table('barberos')->where('id', $barberoId)->where('activo', 1)->exists();
        if ($dur === null || ! $barberoOk) {
            return [];
        }
        $dur = (int) $dur;

        $bloques = DB::table('horarios_barbero')
            ->where('barbero_id', $barberoId)->where('dia_semana', Reglas::diaSemana($fecha))
            ->orderBy('hora_inicio')->get(['hora_inicio', 'hora_fin']);

        $ocupadas = DB::table('citas')
            ->where('barbero_id', $barberoId)->where('fecha', $fecha)->where('estado', '<>', 'cancelada')
            ->get(['hora_inicio', 'hora_fin'])
            ->map(fn ($c) => [Reglas::minutos($c->hora_inicio), Reglas::minutos($c->hora_fin)])->all();

        // Si es hoy, no se ofrecen horas que ya pasaron ni las de la próxima hora.
        $minimo = 0;
        if ($fecha === date('Y-m-d')) {
            $segundos = (int) date('G') * 3600 + (int) date('i') * 60 + (int) date('s');
            $minimo = (int) ceil(($segundos + Reglas::ANTICIPACION_MIN * 60) / 60);
        }

        $libres = [];
        foreach ($bloques as $b) {
            $ini = Reglas::minutos($b->hora_inicio);
            $fin = Reglas::minutos($b->hora_fin);
            $t = (int) (ceil($ini / Reglas::PASO_MIN) * Reglas::PASO_MIN);   // primer inicio alineado a 15 min
            for (; $t + $dur <= $fin; $t += Reglas::PASO_MIN) {
                if ($t < $minimo) {
                    continue;
                }
                $cruza = false;
                foreach ($ocupadas as [$oi, $of]) {
                    if ($t < $of && $t + $dur > $oi) {
                        $cruza = true;
                        break;
                    }
                }
                if (! $cruza) {
                    $libres[] = Reglas::hhmm($t);
                }
            }
        }
        return $libres;
    }

    // ------------------------- Reservar -------------------------

    /**
     * @param array{servicio_id:int,barbero_id:int,fecha:string,hora:string,nombre:string,telefono:string,email:?string} $d
     * @return array{codigo:string,id:int}
     */
    public static function reservar(array $d): array
    {
        try {
            return DB::transaction(function () use ($d) {
                // 1) Bloquea al barbero: reservas simultáneas de ese barbero se ponen en fila.
                $barbero = DB::table('barberos')->where('id', $d['barbero_id'])->where('activo', 1)->lockForUpdate()->first();
                if (! $barbero) {
                    throw new ReservaException('Ese barbero no está disponible.');
                }
                $srv = DB::table('servicios')->where('id', $d['servicio_id'])->where('activo', 1)->first();
                if (! $srv) {
                    throw new ReservaException('Ese servicio no está disponible.');
                }

                // 2) La hora debe seguir libre (con el barbero bloqueado, esto ya es definitivo).
                if (! in_array($d['hora'], self::horasLibres($d['barbero_id'], $d['servicio_id'], $d['fecha']), true)) {
                    throw new ReservaException('Esa hora ya no está disponible. Elige otra.');
                }
                $fin = Reglas::hhmm(Reglas::minutos($d['hora']) + (int) $srv->duracion_min);

                // 3) Cliente: se identifica por teléfono (único). No se pisa el nombre de uno existente.
                $clienteId = self::clienteId($d['nombre'], $d['telefono'], $d['email']);

                // 4) Inserta con un código único.
                for ($i = 0; $i < 8; $i++) {
                    $codigo = self::generarCodigo();
                    try {
                        $id = DB::table('citas')->insertGetId([
                            'codigo' => $codigo, 'cliente_id' => $clienteId, 'barbero_id' => $d['barbero_id'],
                            'servicio_id' => $d['servicio_id'], 'fecha' => $d['fecha'],
                            'hora_inicio' => $d['hora'] . ':00', 'hora_fin' => $fin . ':00',
                            'precio_cobrado' => $srv->precio,
                        ]);
                        return ['codigo' => $codigo, 'id' => (int) $id];
                    } catch (QueryException $e) {
                        if (($e->errorInfo[1] ?? 0) === 1062 && str_contains((string) ($e->errorInfo[2] ?? ''), 'uq_citas_codigo')) {
                            continue;   // código repetido: genera otro
                        }
                        throw $e;
                    }
                }
                throw new ReservaException('No se pudo generar el código de la cita. Inténtalo de nuevo.');
            });
        } catch (QueryException $e) {
            throw self::traducir($e);
        }
    }

    private static function clienteId(string $nombre, string $telefono, ?string $email): int
    {
        $c = DB::table('clientes')->where('telefono', $telefono)->lockForUpdate()->first();
        if ($c) {
            if ($email !== null && ($c->email === null || $c->email === '')) {
                DB::table('clientes')->where('id', $c->id)->update(['email' => $email]);
            }
            return (int) $c->id;
        }
        return (int) DB::table('clientes')->insertGetId(['nombre' => $nombre, 'telefono' => $telefono, 'email' => $email]);
    }

    private static function generarCodigo(): string
    {
        $alfabeto = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';   // sin O, I, 0, 1 para no confundir
        $c = '';
        for ($i = 0; $i < 8; $i++) {
            $c .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
        }
        return $c;
    }

    /** Convierte errores de MySQL en mensajes claros para el usuario. */
    private static function traducir(QueryException $e): \Throwable
    {
        $estado = (string) ($e->errorInfo[0] ?? '');
        $codigo = (int) ($e->errorInfo[1] ?? 0);
        if ($estado === '45000') {                       // mensajes escritos por nosotros en los triggers
            return new ReservaException((string) $e->errorInfo[2], 0, $e);
        }
        if ($codigo === 1062) {                          // llave única: ese horario ya lo tomaron
            return new ReservaException('Esa hora ya fue tomada por otra persona. Elige otra.', 0, $e);
        }
        if ($codigo === 1213 || $codigo === 1205) {      // deadlock / tiempo de espera
            return new ReservaException('El sistema está ocupado. Inténtalo de nuevo.', 0, $e);
        }
        return $e;   // error inesperado: se registra y se muestra un mensaje genérico
    }

    // ------------------------- Consultar y cancelar -------------------------

    public static function porCodigo(string $codigo, string $telefono): ?object
    {
        return DB::table('citas as c')
            ->join('clientes as cl', 'cl.id', '=', 'c.cliente_id')
            ->join('barberos as b', 'b.id', '=', 'c.barbero_id')
            ->join('servicios as s', 's.id', '=', 'c.servicio_id')
            ->where('c.codigo', $codigo)->where('cl.telefono', $telefono)
            ->selectRaw('c.id, c.codigo, c.fecha, c.estado, c.precio_cobrado,
                TIME_FORMAT(c.hora_inicio, "%H:%i") AS hora_inicio, TIME_FORMAT(c.hora_fin, "%H:%i") AS hora_fin,
                b.nombre AS barbero, s.nombre AS servicio, cl.nombre AS cliente')
            ->first();
    }

    public static function puedeCancelarCliente(object $cita): bool
    {
        if (! in_array($cita->estado, ['pendiente', 'confirmada'], true)) {
            return false;
        }
        return strtotime($cita->fecha . ' ' . $cita->hora_inicio) - time() >= Reglas::CANCELAR_ANTES_MIN * 60;
    }

    public static function cancelarCliente(string $codigo, string $telefono): void
    {
        try {
            DB::transaction(function () use ($codigo, $telefono) {
                $cita = self::porCodigo($codigo, $telefono);
                if (! $cita) {
                    throw new ReservaException('No encontramos esa cita.');
                }
                DB::table('citas')->where('id', $cita->id)->lockForUpdate()->first();
                $cita = self::porCodigo($codigo, $telefono);   // vuelve a leer con la fila bloqueada
                if (! self::puedeCancelarCliente($cita)) {
                    throw new ReservaException('Esta cita ya no se puede cancelar desde aquí (debe faltar al menos '
                        . (Reglas::CANCELAR_ANTES_MIN / 60) . ' horas). Llama a la barbería.');
                }
                DB::table('citas')->where('id', $cita->id)->whereIn('estado', ['pendiente', 'confirmada'])
                    ->update(['estado' => 'cancelada']);
            });
        } catch (QueryException $e) {
            throw self::traducir($e);
        }
    }

    // ------------------------- Agenda (personal) -------------------------

    public static function agenda(string $fecha, ?int $barberoId)
    {
        $q = DB::table('citas as c')
            ->join('clientes as cl', 'cl.id', '=', 'c.cliente_id')
            ->join('barberos as b', 'b.id', '=', 'c.barbero_id')
            ->join('servicios as s', 's.id', '=', 'c.servicio_id')
            ->where('c.fecha', $fecha)
            ->selectRaw('c.id, c.codigo, c.fecha, c.estado, c.precio_cobrado,
                TIME_FORMAT(c.hora_inicio, "%H:%i") AS hora_inicio, TIME_FORMAT(c.hora_fin, "%H:%i") AS hora_fin,
                b.nombre AS barbero, s.nombre AS servicio, cl.nombre AS cliente, cl.telefono');
        if ($barberoId !== null) {
            $q->where('c.barbero_id', $barberoId);
        }
        return $q->orderBy('c.hora_inicio')->orderBy('b.nombre')->get();
    }

    /** @return string[] estados a los que se puede pasar desde el actual */
    public static function transicionesPosibles(object $cita): array
    {
        $opciones = self::TRANSICIONES[$cita->estado] ?? [];
        // «atendida» solo cuando la hora de inicio ya llegó
        if (strtotime($cita->fecha . ' ' . $cita->hora_inicio) > time()) {
            $opciones = array_values(array_diff($opciones, ['atendida']));
        }
        return $opciones;
    }

    /** $soloBarberoId: si no es null, solo se pueden tocar citas de ese barbero. */
    /** IDs de barberos que en este momento tienen una cita en curso (pendiente o confirmada). */
    public static function atendiendoAhora(): array
    {
        return DB::table('citas')
            ->where('fecha', date('Y-m-d'))
            ->whereIn('estado', ['pendiente', 'confirmada'])
            ->where('hora_inicio', '<=', date('H:i:s'))
            ->where('hora_fin', '>', date('H:i:s'))
            ->pluck('barbero_id')->map(fn ($i) => (int) $i)->unique()->values()->all();
    }

    public static function cambiarEstado(int $id, string $nuevo, ?int $soloBarberoId): void
    {
        try {
            DB::transaction(function () use ($id, $nuevo, $soloBarberoId) {
                $cita = DB::table('citas')->where('id', $id)
                    ->selectRaw('id, barbero_id, estado, fecha, TIME_FORMAT(hora_inicio, "%H:%i") AS hora_inicio')
                    ->lockForUpdate()->first();
                if (! $cita || ($soloBarberoId !== null && (int) $cita->barbero_id !== $soloBarberoId)) {
                    throw new ReservaException('La cita no existe.');
                }
                if (! in_array($nuevo, self::transicionesPosibles($cita), true)) {
                    throw new ReservaException('No se puede pasar de «' . $cita->estado . '» a «' . $nuevo . '».');
                }
                DB::table('citas')->where('id', $id)->update(['estado' => $nuevo]);
            });
        } catch (QueryException $e) {
            throw self::traducir($e);
        }
    }

    // ------------------------- Reportes -------------------------

    public static function reporte(string $desde, string $hasta): array
    {
        $estados = array_fill_keys(['pendiente', 'confirmada', 'atendida', 'cancelada'], 0);
        foreach (DB::table('citas')->whereBetween('fecha', [$desde, $hasta])
                     ->selectRaw('estado, COUNT(*) AS n')->groupBy('estado')->get() as $r) {
            $estados[$r->estado] = (int) $r->n;
        }

        $barberos = DB::table('citas as c')->join('barberos as b', 'b.id', '=', 'c.barbero_id')
            ->where('c.estado', 'atendida')->whereBetween('c.fecha', [$desde, $hasta])
            ->selectRaw('b.nombre, COUNT(*) AS atendidas, COALESCE(SUM(c.precio_cobrado),0) AS ingresos')
            ->groupBy('b.id', 'b.nombre')->orderByDesc('ingresos')->get();

        $servicios = DB::table('citas as c')->join('servicios as s', 's.id', '=', 'c.servicio_id')
            ->where('c.estado', 'atendida')->whereBetween('c.fecha', [$desde, $hasta])
            ->selectRaw('s.nombre, COUNT(*) AS atendidas, COALESCE(SUM(c.precio_cobrado),0) AS ingresos')
            ->groupBy('s.id', 's.nombre')->orderByDesc('atendidas')->get();

        return [
            'estados'   => $estados,
            'barberos'  => $barberos,
            'servicios' => $servicios,
            'total'     => array_sum($estados),
            'ingresos'  => (float) $barberos->sum('ingresos'),
        ];
    }
}
