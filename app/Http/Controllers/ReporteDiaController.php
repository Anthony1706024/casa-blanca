<?php

namespace App\Http\Controllers;

use App\Models\Contenido;
use App\Services\ReporteDiaService;
use App\Services\TicketeraService;
use Illuminate\Http\Request;

// Reporte de ventas del día para imprimir: solo montos de los recibos y el total, sin platos
class ReporteDiaController extends Controller
{
    public function __construct(private ReporteDiaService $reporte) {}

    public function ver(Request $request)
    {
        $fecha = $this->reporte->fecha($request->query('fecha'));
        $recibos = $this->reporte->recibos($fecha);
        $negocio = Contenido::valores();
        $ancho = in_array($request->query('ancho'), ['58', '80'], true) ? $request->query('ancho') : ($negocio['ticket_ancho'] === '58' ? '58' : '80');
        $ticketera = app(TicketeraService::class)->configurada();

        return view('recibos.reporte', compact('fecha', 'recibos', 'ancho', 'ticketera'));
    }

    public function imprimir(Request $request, TicketeraService $ticketera)
    {
        $fecha = $this->reporte->fecha($request->input('fecha'));

        return $ticketera->imprimirReporteDia($fecha, $this->reporte->recibos($fecha))
            ? back()->with('impreso', 'Reporte enviado a la ticketera.')
            : back()->with('error', 'No se pudo imprimir. Revisa que la ticketera esté conectada, prendida y con papel.');
    }
}
