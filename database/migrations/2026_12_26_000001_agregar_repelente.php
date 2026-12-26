<?php

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Subcategoria;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Repelente a S/ 4 en la sección Otros de "Hacer pedido" (pedido del dueño, 2026-12-26).
// Directo, sin ticket de cocina. Si ya existe solo se le pone el precio. En una base sin productos no hace nada.
return new class extends Migration
{
    private const NOMBRE = 'Repelente';

    private const PRECIO = 4;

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
            $categoria = Categoria::firstOrCreate(['nombre' => 'Otros'], ['descripcion' => 'Otros']);
            $subcategoria = Subcategoria::firstOrCreate(['nombre' => 'Otros', 'categoria_id' => $categoria->id], ['descripcion' => 'Otros']);

            $ultimo = Producto::where('codigo', 'like', 'OTR%')->pluck('codigo')
                ->map(fn ($codigo) => (int) substr($codigo, 3))
                ->max() ?? 0;

            Producto::create([
                'codigo' => 'OTR'.str_pad($ultimo + 1, 3, '0', STR_PAD_LEFT),
                'nombre' => self::NOMBRE,
                'tipo' => Producto::DIRECTO,
                'cocina' => Producto::SIN_COCINA,
                'destacado' => false,
                'categoria_id' => $categoria->id,
                'subcategoria_id' => $subcategoria->id,
                'stock' => 200,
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
