<?php

namespace App\Services;

use App\Models\Recibo;
use Carbon\Carbon;
use Illuminate\Support\Collection;

// Reporte de ventas de un día: cada recibo con su hora y monto (sin platos) y el total.
class ReporteDiaService
{
    private const DIAS = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];

    private const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

    // Fecha pedida (Y-m-d) o hoy si falta o no es válida
    public function fecha(?string $texto): Carbon
    {
        if ($texto && preg_match('/^\d{4}-\d{2}-\d{2}$/', $texto)) {
            try {
                return Carbon::createFromFormat('!Y-m-d', $texto);
            } catch (\Throwable) {
            }
        }

        return now()->startOfDay();
    }

    public function recibos(Carbon $fecha): Collection
    {
        return Recibo::whereDate('created_at', $fecha->toDateString())->orderBy('id')->get();
    }

    public static function dia(Carbon $fecha): string
    {
        return self::DIAS[$fecha->dayOfWeek];
    }

    // "29 de noviembre de 2026"
    public static function fechaLarga(Carbon $fecha): string
    {
        return $fecha->day.' de '.self::MESES[$fecha->month - 1].' de '.$fecha->year;
    }

    public static function hora(Carbon $fecha): string
    {
        return $fecha->format('h:i').($fecha->format('A') === 'AM' ? ' a. m.' : ' p. m.');
    }
}
