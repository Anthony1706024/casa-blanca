<?php

use App\Models\Producto;
use Illuminate\Database\Migrations\Migration;

// La Paleta D'Onofrio con palito pasa de S/ 4 a S/ 6 (pedido del dueño, 2026-12-26).
// Se guarda con el modelo para que quede en el historial de precios. En una base sin el helado no hace nada.
return new class extends Migration
{
    private const PRECIO = 6;

    public function up(): void
    {
        Producto::whereRaw('LOWER(nombre) = ?', [mb_strtolower("Paleta D'Onofrio con palito")])
            ->get()
            ->reject(fn (Producto $producto) => (float) $producto->precio_venta === (float) self::PRECIO)
            ->each(fn (Producto $producto) => $producto->update(['precio_venta' => self::PRECIO]));
    }

    public function down(): void
    {
        // El precio se cambia desde el admin si hace falta volver atrás
    }
};
