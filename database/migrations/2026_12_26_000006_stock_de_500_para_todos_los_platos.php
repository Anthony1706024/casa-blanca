<?php

use App\Models\Insumo;
use App\Models\Producto;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Cada plato con receta queda con al menos 500 unidades disponibles (pedido del dueño, 2026-12-26).
// Los insumos se comparten entre platos (arroz, papa...), así que cada insumo sube hasta lo que gasta
// en 500 unidades el plato que más usa de él; nunca se baja un stock que ya alcanza.
// Los productos directos (bebidas, helados...) no cambian. En una base sin platos no hace nada.
return new class extends Migration
{
    private const UNIDADES = 500;

    public function up(): void
    {
        $necesario = [];

        Producto::where('tipo', Producto::PLATO)->with('insumos')->get()
            ->each(function (Producto $plato) use (&$necesario) {
                foreach ($plato->insumos as $insumo) {
                    $cantidad = (float) $insumo->pivot->cantidad * self::UNIDADES;
                    $necesario[$insumo->id] = max($necesario[$insumo->id] ?? 0, $cantidad);
                }
            });

        if (! $necesario) {
            return;
        }

        DB::transaction(function () use ($necesario) {
            Insumo::whereIn('id', array_keys($necesario))->lockForUpdate()->get()
                ->each(function (Insumo $insumo) use ($necesario) {
                    if ((float) $insumo->stock < $necesario[$insumo->id]) {
                        $insumo->update(['stock' => $necesario[$insumo->id]]);
                    }
                });
        });
    }

    public function down(): void
    {
        // El stock cargado se queda: puede haberse vendido ya
    }
};
