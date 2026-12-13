<?php

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Subcategoria;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Cobros que no son comida, cada uno con su sección en "Hacer pedido" (pedido del dueño, 2026-12-13):
// Otros (tupper), Entrada y Piscina, con precio de adulto y de niño.
// Se venden como directos y no salen en ningún ticket de cocina (Producto::SIN_COCINA).
// Solo agrega lo que falte (por nombre). En una base sin productos (instalación nueva o pruebas) no hace nada.
return new class extends Migration
{
    // categoría => [prefijo de código, [nombre => [precio, stock]]]
    // Entradas y piscina no se acaban: stock alto para que nunca desaparezcan del pedido.
    private const PRODUCTOS = [
        'Otros' => ['OTR', [
            'Tupper' => [2, 200],
        ]],
        'Entrada' => ['ENT', [
            'Entrada adulto' => [10, 9999],
            'Entrada niño (menor de 6 años)' => [5, 9999],
        ]],
        'Piscina' => ['PIS', [
            'Piscina adulto' => [10, 9999],
            'Piscina niño (menor de 9 años)' => [5, 9999],
        ]],
    ];

    public function up(): void
    {
        if (! DB::table('productos')->exists()) {
            return;
        }

        DB::transaction(function () {
            foreach (self::PRODUCTOS as $nombreCategoria => [$prefijo, $productos]) {
                $categoria = Categoria::firstOrCreate(['nombre' => $nombreCategoria], ['descripcion' => $nombreCategoria]);
                $subcategoria = Subcategoria::firstOrCreate(
                    ['nombre' => $nombreCategoria, 'categoria_id' => $categoria->id],
                    ['descripcion' => $nombreCategoria],
                );

                $ultimo = Producto::where('codigo', 'like', $prefijo.'%')->pluck('codigo')
                    ->map(fn ($codigo) => (int) substr($codigo, strlen($prefijo)))
                    ->max() ?? 0;

                foreach ($productos as $nombre => [$precio, $stock]) {
                    if (Producto::whereRaw('LOWER(nombre) = ?', [mb_strtolower($nombre)])->exists()) {
                        continue;
                    }

                    Producto::create([
                        'codigo' => $prefijo.str_pad(++$ultimo, 3, '0', STR_PAD_LEFT),
                        'nombre' => $nombre,
                        'descripcion' => null,
                        'tipo' => Producto::DIRECTO,
                        'cocina' => Producto::SIN_COCINA,
                        'destacado' => false,
                        'categoria_id' => $categoria->id,
                        'subcategoria_id' => $subcategoria->id,
                        'stock' => $stock,
                        'precio_compra' => 0,
                        'precio_venta' => $precio,
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        // Quita solo los que nunca se vendieron
        $nombres = collect(self::PRODUCTOS)->flatMap(fn ($datos) => array_keys($datos[1]))->all();

        Producto::whereIn('nombre', $nombres)->whereDoesntHave('pedidoItems')->get()->each->delete();
    }
};
