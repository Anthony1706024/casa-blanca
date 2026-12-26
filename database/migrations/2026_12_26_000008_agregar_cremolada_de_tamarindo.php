<?php

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Subcategoria;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Cremolada de Tamarindo a S/ 6 (pedido del dueño, 2026-12-26). Directo con 500 unidades,
// sale en el ticket de bebidas como las demás cremoladas. Si ya existe en Cremoladas solo se le pone el precio.
// En una base sin la sección Cremoladas no hace nada.
return new class extends Migration
{
    private const NOMBRE = 'Tamarindo';

    private const PRECIO = 6;

    public function up(): void
    {
        $categoria = Categoria::where('nombre', 'Cremoladas')->first();
        if (! $categoria) {
            return;
        }

        $existente = Producto::where('categoria_id', $categoria->id)
            ->whereRaw('LOWER(nombre) = ?', [mb_strtolower(self::NOMBRE)])->first();
        if ($existente) {
            if ((float) $existente->precio_venta !== (float) self::PRECIO) {
                $existente->update(['precio_venta' => self::PRECIO]);
            }

            return;
        }

        DB::transaction(function () use ($categoria) {
            $subcategoria = Subcategoria::firstOrCreate(
                ['nombre' => 'Cremoladas', 'categoria_id' => $categoria->id],
                ['descripcion' => 'Cremoladas'],
            );

            $ultimo = Producto::where('codigo', 'like', 'CRE%')->pluck('codigo')
                ->map(fn ($codigo) => (int) substr($codigo, 3))
                ->max() ?? 0;

            Producto::create([
                'codigo' => 'CRE'.str_pad($ultimo + 1, 3, '0', STR_PAD_LEFT),
                'nombre' => self::NOMBRE,
                'tipo' => Producto::DIRECTO,
                'cocina' => 'bebidas',
                'destacado' => false,
                'categoria_id' => $categoria->id,
                'subcategoria_id' => $subcategoria->id,
                'stock' => 500,
                'precio_compra' => 0,
                'precio_venta' => self::PRECIO,
            ]);
        });
    }

    public function down(): void
    {
        Producto::where('codigo', 'like', 'CRE%')->where('nombre', self::NOMBRE)->whereDoesntHave('pedidoItems')->get()->each->delete();
    }
};
