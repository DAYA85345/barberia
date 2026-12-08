<?php

namespace App\Services;

use DateTimeImmutable;

/**
 * Reglas del negocio para reservar. Deben coincidir con la migración
 * 2025_01_01_000003_reglas_de_reservas.php (la base de datos las vuelve a exigir).
 */
final class Reglas
{
    public const PASO_MIN           = 15;   // las citas empiezan en :00, :15, :30, :45
    public const ANTICIPACION_MIN   = 60;   // minutos mínimos de anticipación
    public const DIAS_MAX           = 30;   // días máximos hacia adelante
    public const MAX_CITAS_ACTIVAS  = 3;    // por cliente
    public const CANCELAR_ANTES_MIN = 120;  // el cliente cancela hasta 2 h antes

    public static function minutos(string $hhmm): int
    {
        [$h, $m] = array_map('intval', explode(':', substr($hhmm, 0, 5)));
        return $h * 60 + $m;
    }

    public static function hhmm(int $min): string
    {
        return sprintf('%02d:%02d', intdiv($min, 60), $min % 60);
    }

    public static function fechaMax(): string
    {
        return (new DateTimeImmutable('today'))->modify('+' . self::DIAS_MAX . ' days')->format('Y-m-d');
    }

    /** Lunes = 1 … domingo = 7 (igual que horarios_barbero.dia_semana). */
    public static function diaSemana(string $fecha): int
    {
        return (int) (new DateTimeImmutable($fecha))->format('N');
    }

    /** Devuelve un mensaje de error o null si la fecha es válida para reservar. */
    public static function errorFecha(string $valor): ?string
    {
        $d = \DateTime::createFromFormat('Y-m-d', $valor);
        if (! $d || $d->format('Y-m-d') !== $valor) {
            return 'La fecha no es válida.';
        }
        if ($valor < date('Y-m-d')) {
            return 'No puedes reservar en una fecha pasada.';
        }
        if ($valor > self::fechaMax()) {
            return 'Solo puedes reservar hasta ' . self::DIAS_MAX . ' días por adelantado.';
        }
        return null;
    }

    /** Teléfono limpio: sin espacios ni guiones. */
    public static function telefonoLimpio(?string $valor): string
    {
        return preg_replace('/[\s-]+/', '', trim((string) $valor)) ?? '';
    }
}
