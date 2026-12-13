<?php

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Subcategoria;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Ropa de baño a S/ 6 en la sección Piscina de "Hacer pedido" (pedido del dueño, 2026-12-13).
// Directo, sin ticket de cocina. Solo se agrega si falta. En una base sin productos no hace nada.
return new class extends Migration
{
    private const NOMBRE = 'Ropa de baño';

    public function up(): void
    {
        if (! DB::table('productos')->exists() || Producto::whereRaw('LOWER(nombre) = ?', [mb_strtolower(self::NOMBRE)])->exists()) {
            return;
        }

        DB::transaction(function () {
            $categoria = Categoria::firstOrCreate(['nombre' => 'Piscina'], ['descripcion' => 'Piscina']);
            $subcategoria = Subcategoria::firstOrCreate(['nombre' => 'Piscina', 'categoria_id' => $categoria->id], ['descripcion' => 'Piscina']);

            $ultimo = Producto::where('codigo', 'like', 'PIS%')->pluck('codigo')
                ->map(fn ($codigo) => (int) substr($codigo, 3))
                ->max() ?? 0;

            Producto::create([
                'codigo' => 'PIS'.str_pad($ultimo + 1, 3, '0', STR_PAD_LEFT),
                'nombre' => self::NOMBRE,
                'tipo' => Producto::DIRECTO,
                'cocina' => Producto::SIN_COCINA,
                'destacado' => false,
                'categoria_id' => $categoria->id,
                'subcategoria_id' => $subcategoria->id,
                'stock' => 200,
                'precio_compra' => 0,
                'precio_venta' => 6,
            ]);
        });
    }

    public function down(): void
    {
        Producto::where('nombre', self::NOMBRE)->whereDoesntHave('pedidoItems')->get()->each->delete();
    }
};
