<?php

namespace App\Http\Controllers\Cajera;

use App\Http\Controllers\Controller;
use App\Models\Pago;
use App\Models\Recibo;
use App\Services\TicketeraService;
use App\Services\VentaService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// "Venta varios / sin detalle": cobros de monto libre que no pasaron por un pedido.
// Quedan como regularización (cajera, fecha y hora del recibo), no descuentan stock y suman en el día.
class VentaVariosController extends Controller
{
    public function create()
    {
        $metodos = array_intersect_key(Pago::METODOS, array_flip(Recibo::METODOS_VARIOS));
        $ultimas = Recibo::with(['pagos', 'cajero'])->where('regularizacion', true)
            ->whereDate('created_at', today())->orderByDesc('id')->get();

        return view('cajera.ventas-varios.create', compact('metodos', 'ultimas'));
    }

    public function store(Request $request, VentaService $ventas, TicketeraService $ticketera)
    {
        $datos = $request->validate([
            'monto' => 'required|numeric|gt:0|max:99999',
            'metodo' => ['required', Rule::in(Recibo::METODOS_VARIOS)],
            'nota' => 'required|string|min:3|max:255',
            'numero_operacion' => 'nullable|string|max:50',
        ], [
            'monto.required' => 'Indica el monto.',
            'monto.numeric' => 'El monto debe ser un número.',
            'monto.gt' => 'El monto debe ser mayor a cero.',
            'monto.max' => 'El monto es demasiado alto.',
            'metodo.required' => 'Selecciona el medio de pago.',
            'metodo.in' => 'El medio de pago debe ser efectivo o Yape.',
            'nota.required' => 'La nota es obligatoria: explica qué se vendió o por qué se regulariza.',
            'nota.min' => 'La nota es muy corta: explica qué se vendió o por qué se regulariza.',
        ]);

        $recibo = $ventas->ventaVarios((float) $datos['monto'], $datos['metodo'], $datos['nota'], $datos['numero_operacion'] ?? null, $request->user());

        $mensaje = "Venta varios registrada como regularización: {$recibo->numero} por S/ ".number_format((float) $recibo->total, 2).'.';
        $redireccion = redirect()->route('cajera.ventas-varios.create')->with('recibo_id', $recibo->id);

        if (! $request->boolean('imprimir') || ! $ticketera->configurada()) {
            return $redireccion->with('success', $mensaje);
        }

        // Si falla la ticketera, la venta ya quedó registrada: solo se avisa
        return $ticketera->imprimirVoucher($recibo)
            ? $redireccion->with('success', $mensaje.($ticketera->enCola() ? ' Comprobante enviado a la ticketera.' : ' Comprobante impreso.'))
            : $redireccion->with('success', $mensaje)
                ->with('error', 'No se pudo imprimir el comprobante. Reimprímelo desde «Recibos emitidos».');
    }
}
