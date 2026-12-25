<?php

use App\Models\Producto;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Carga stock para 500 pato guisados más (pedido del dueño, 2026-12-25).
// Si es plato: suma a cada insumo de su receta lo que gastan 500 platos (pato, arroz, papa...).
// Si es directo: suma 500 al stock.
// Se ejecuta una sola vez (tabla migrations). En una base sin el plato no hace nada.
return new class extends Migration
{
    private const UNIDADES = 500;

    public function up(): void
    {
        $producto = Producto::whereRaw('LOWER(nombre) = ?', ['pato guisado'])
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
                $insumo->increment('stock', $insumo->pivot->cantidad * self::UNIDADES);
            }
        });
    }

    public function down(): void
    {
        // El stock cargado se queda: puede haberse vendido ya
    }
};
