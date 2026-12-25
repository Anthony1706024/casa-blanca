<?php

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Subcategoria;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Coca Cola 1.5L en Gaseosas (pedido del dueño, 2026-12-25): no salía en la carta ni en "Hacer pedido".
// Si ya existe en Bebidas y no se puede vender, se le carga stock para STOCK unidades (y su foto si no tiene):
// si es directa, en su stock; si va con receta, en los insumos que solo usa ella (la botella), no en los compartidos.
// Si no existe, se crea como directa a S/ 12, el mismo precio que la Inca Kola 1.5L.
// En una base sin productos no hace nada.
return new class extends Migration
{
    private const NOMBRE = 'Coca Cola 1.5L';

    private const PRECIO = 12;

    private const STOCK = 50;

    private const FOTO = 'productos/233f14c1-84b5-4807-91e4-ab8ba9e8dda9.webp';

    public function up(): void
    {
        if (! DB::table('productos')->exists()) {
            return;
        }

        DB::transaction(function () {
            $categoria = Categoria::firstOrCreate(['nombre' => 'Bebidas'], ['descripcion' => 'Bebidas']);
            $subcategoria = Subcategoria::firstOrCreate(['nombre' => 'Gaseosas y Aguas', 'categoria_id' => $categoria->id], ['descripcion' => 'Gaseosas y Aguas']);

            $producto = Producto::with('insumos')->where('categoria_id', $categoria->id)
                ->whereRaw("LOWER(REPLACE(nombre, ' ', '')) = ?", [mb_strtolower(str_replace(' ', '', self::NOMBRE))])
                ->first();

            if ($producto) {
                $cambios = [];
                if ($producto->disponible < 1) {
                    if ($producto->esPlato()) {
                        foreach ($producto->insumos as $insumo) {
                            $soloEsta = ! DB::table('producto_insumo')->where('insumo_id', $insumo->id)->where('producto_id', '!=', $producto->id)->exists();
                            if ($soloEsta) {
                                $insumo->update(['stock' => max(0, (float) $insumo->stock) + $insumo->pivot->cantidad * self::STOCK]);
                            }
                        }
                    } else {
                        $cambios['stock'] = self::STOCK;
                    }
                }
                if (blank($producto->imagen)) {
                    $cambios['imagen'] = self::FOTO;
                }
                if (blank($producto->precio_venta)) {
                    $cambios['precio_venta'] = self::PRECIO;
                }
                if ($cambios) {
                    $producto->fill($cambios)->save();
                }

                return;
            }

            $ultimo = Producto::where('codigo', 'like', 'BEB%')->pluck('codigo')
                ->map(fn ($codigo) => (int) substr($codigo, 3))
                ->max() ?? 0;

            Producto::create([
                'codigo' => 'BEB'.str_pad($ultimo + 1, 3, '0', STR_PAD_LEFT),
                'nombre' => self::NOMBRE,
                'descripcion' => null,
                'tipo' => Producto::DIRECTO,
                'cocina' => 'bebidas',
                'destacado' => false,
                'categoria_id' => $categoria->id,
                'subcategoria_id' => $subcategoria->id,
                'stock' => self::STOCK,
                'precio_compra' => 0,
                'precio_venta' => self::PRECIO,
                'imagen' => self::FOTO,
            ]);
        });
    }

    public function down(): void
    {
        // El stock cargado se queda: puede haberse vendido ya
    }
};
