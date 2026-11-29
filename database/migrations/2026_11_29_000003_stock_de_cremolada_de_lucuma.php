<?php

use App\Models\Producto;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Carga stock para 50 cremoladas de lúcuma (pedido del dueño, 2026-11-29).
// Si es plato: suma a cada insumo que solo usa esta cremolada (la Lúcuma) lo que gastan 50 unidades.
// Los insumos compartidos (azúcar, hielo) no se tocan. Si es directo: suma 50 al stock.
// Se ejecuta una sola vez (tabla migrations). En una base sin la cremolada no hace nada.
return new class extends Migration
{
    private const UNIDADES = 50;

    public function up(): void
    {
        $producto = Producto::whereHas('categoria', fn ($q) => $q->where('nombre', 'Cremoladas'))
            ->whereRaw('LOWER(nombre) = ?', ['lúcuma'])
            ->with('insumos')
            ->first();

        if (! $producto) {
            return;
        }

        DB::transaction(function () use ($producto) {
            if (! $producto->esPlato()) {
                $producto->increment('stock', self::UNIDADES);

                return;
            }

            foreach ($producto->insumos as $insumo) {
                $usadoPorOtros = DB::table('producto_insumo')
                    ->where('insumo_id', $insumo->id)
                    ->where('producto_id', '!=', $producto->id)
                    ->exists();

                if (! $usadoPorOtros) {
                    $insumo->increment('stock', $insumo->pivot->cantidad * self::UNIDADES);
                }
            }
        });
    }

    public function down(): void
    {
        // El stock cargado se queda: puede haberse vendido ya
    }
};
