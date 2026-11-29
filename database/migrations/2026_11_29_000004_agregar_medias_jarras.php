<?php

use App\Models\Producto;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Media jarra de cada jarra de Bebidas, a S/ 10 (pedido del dueño, 2026-11-29).
// Copia de la jarra: misma categoría, subcategoría, cocina y foto; receta y costo a la mitad;
// directo con STOCK_INICIAL unidades. La sangría (Cócteles) queda fuera.
// Solo agrega las que falten (por nombre). En una base sin las jarras no hace nada.
return new class extends Migration
{
    private const STOCK_INICIAL = 60;

    private const PRECIO = 10;

    public function up(): void
    {
        $jarras = Producto::with('insumos')
            ->whereHas('categoria', fn ($q) => $q->where('nombre', 'Bebidas'))
            ->where('nombre', 'like', 'Jarra de %')
            ->orderBy('codigo')
            ->get();

        DB::transaction(function () use ($jarras) {
            $ultimo = Producto::where('codigo', 'like', 'BEB%')->pluck('codigo')
                ->map(fn ($codigo) => (int) substr($codigo, 3))
                ->max() ?? 0;

            foreach ($jarras as $jarra) {
                $nombre = 'Media jarra'.mb_substr($jarra->nombre, mb_strlen('Jarra'));
                if (Producto::whereRaw('LOWER(nombre) = ?', [mb_strtolower($nombre)])->exists()) {
                    continue;
                }

                $media = Producto::create([
                    'codigo' => 'BEB'.str_pad(++$ultimo, 3, '0', STR_PAD_LEFT),
                    'nombre' => $nombre,
                    'descripcion' => $jarra->descripcion,
                    'tipo' => Producto::DIRECTO,
                    'cocina' => $jarra->cocina,
                    'destacado' => false,
                    'categoria_id' => $jarra->categoria_id,
                    'subcategoria_id' => $jarra->subcategoria_id,
                    'stock' => self::STOCK_INICIAL,
                    'precio_compra' => round($jarra->precio_compra / 2, 2),
                    'precio_venta' => self::PRECIO,
                    'imagen' => $jarra->imagen,
                ]);

                $media->insumos()->attach($jarra->insumos->mapWithKeys(fn ($insumo) => [$insumo->id => [
                    'cantidad' => $insumo->pivot->cantidad / 2,
                    'visible_cliente' => $insumo->pivot->visible_cliente,
                ]])->all());
            }
        });
    }

    public function down(): void
    {
        // Quita solo las medias jarras que nunca se vendieron
        Producto::where('nombre', 'like', 'Media jarra de %')
            ->whereDoesntHave('pedidoItems')
            ->get()
            ->each->delete();
    }
};
