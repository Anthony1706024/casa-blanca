<?php

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Porción de plátano frito a S/ 8 en Guarniciones (categoría Porciones) (pedido del dueño, 2026-12-27).
// Directo con 500 unidades; sale en el ticket de Cocina 1 (lo que no está en la lista de Cocina 2).
// Si ya existe solo se le pone el precio. En una base sin la categoría Porciones no hace nada.
return new class extends Migration
{
    private const NOMBRE = 'Plátano frito';

    private const PRECIO = 8;

    public function up(): void
    {
        // La categoría Porciones existe desde su migración aunque la base esté vacía: se exige que tenga productos
        $categoria = Categoria::where('nombre', 'Porciones')->first();
        if (! $categoria || ! Producto::where('categoria_id', $categoria->id)->exists()) {
            return;
        }

        $existente = Producto::whereRaw('LOWER(nombre) IN (?, ?)', [mb_strtolower(self::NOMBRE), 'platano frito'])->first();
        if ($existente) {
            if ((float) $existente->precio_venta !== (float) self::PRECIO) {
                $existente->update(['precio_venta' => self::PRECIO]);
            }

            return;
        }

        DB::transaction(function () use ($categoria) {
            // Mismo código que las demás porciones (CRI...), sin repetir ninguno
            $ultimo = Producto::where('codigo', 'like', 'CRI%')->pluck('codigo')
                ->map(fn ($codigo) => (int) substr($codigo, 3))
                ->max() ?? 0;

            Producto::create([
                'codigo' => 'CRI'.str_pad($ultimo + 1, 3, '0', STR_PAD_LEFT),
                'nombre' => self::NOMBRE,
                'tipo' => Producto::DIRECTO,
                'cocina' => 'cocina_1',
                'destacado' => false,
                'categoria_id' => $categoria->id,
                'subcategoria_id' => null,
                'stock' => 500,
                'precio_compra' => 0,
                'precio_venta' => self::PRECIO,
            ]);
        });
    }

    public function down(): void
    {
        Producto::where('nombre', self::NOMBRE)->whereDoesntHave('pedidoItems')->get()->each->delete();
    }
};
