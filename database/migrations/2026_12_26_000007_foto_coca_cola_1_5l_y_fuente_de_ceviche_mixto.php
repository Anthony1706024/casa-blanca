<?php

use App\Models\Producto;
use Illuminate\Database\Migrations\Migration;

// Pedido del dueño (2026-12-26):
// - La Coca Cola 1.5L tenía la foto de la Inca Kola: pasa a usar la de la Coca Cola (la misma de la Coca Cola 1L).
//   Solo si tiene esa foto o ninguna, para no pisar una que se haya subido desde el admin.
// - La Fuente de ceviche mixto pasa a S/ 90 (estaba en S/ 99); el ceviche mixto personal no cambia.
// Se guardan con el modelo para que el precio quede en el historial. En una base sin esos productos no hace nada.
return new class extends Migration
{
    private const FOTO_INCA_KOLA = 'productos/233f14c1-84b5-4807-91e4-ab8ba9e8dda9.webp';

    private const FOTO_COCA_COLA = 'productos/45f339e9-b459-41ca-b045-b0417a46fd03.webp';

    private const PRECIO_FUENTE = 90;

    public function up(): void
    {
        Producto::whereRaw("LOWER(REPLACE(nombre, ' ', '')) = ?", ['cocacola1.5l'])->get()
            ->filter(fn (Producto $producto) => blank($producto->imagen) || $producto->imagen === self::FOTO_INCA_KOLA)
            ->each(fn (Producto $producto) => $producto->update(['imagen' => self::FOTO_COCA_COLA]));

        Producto::whereRaw('LOWER(nombre) = ?', ['fuente de ceviche mixto'])->get()
            ->reject(fn (Producto $producto) => (float) $producto->precio_venta === (float) self::PRECIO_FUENTE)
            ->each(fn (Producto $producto) => $producto->update(['precio_venta' => self::PRECIO_FUENTE]));
    }

    public function down(): void
    {
        // Foto y precio se cambian desde el admin si hace falta volver atrás
    }
};
