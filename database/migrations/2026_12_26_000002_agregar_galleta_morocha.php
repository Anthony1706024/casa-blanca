<?php

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Subcategoria;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Galleta Morocha a S/ 2 en Golosinas (pedido del dueño, 2026-12-26), como las demás galletas:
// directo, 60 unidades, sale en el ticket de bebidas. Si ya existe solo se le pone el precio.
// En una base sin productos no hace nada.
return new class extends Migration
{
    private const NOMBRE = 'Galleta Morocha';

    private const PRECIO = 2;

    public function up(): void
    {
        if (! DB::table('productos')->exists()) {
            return;
        }

        $existente = Producto::whereRaw('LOWER(nombre) = ?', [mb_strtolower(self::NOMBRE)])->first();
        if ($existente) {
            if ((float) $existente->precio_venta !== (float) self::PRECIO) {
                $existente->update(['precio_venta' => self::PRECIO]);
            }

            return;
        }

        DB::transaction(function () {
            $categoria = Categoria::firstOrCreate(['nombre' => 'Golosinas'], ['descripcion' => 'Galletas, chocolates y dulces']);
            $subcategoria = Subcategoria::firstOrCreate(
                ['nombre' => 'Golosinas', 'categoria_id' => $categoria->id],
                ['descripcion' => 'Galletas, chocolates y dulces'],
            );

            $ultimo = Producto::where('codigo', 'like', 'GOL%')->pluck('codigo')
                ->map(fn ($codigo) => (int) substr($codigo, 3))
                ->max() ?? 0;

            Producto::create([
                'codigo' => 'GOL'.str_pad($ultimo + 1, 3, '0', STR_PAD_LEFT),
                'nombre' => self::NOMBRE,
                'tipo' => Producto::DIRECTO,
                'cocina' => 'bebidas',
                'destacado' => false,
                'categoria_id' => $categoria->id,
                'subcategoria_id' => $subcategoria->id,
                'stock' => 60,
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
