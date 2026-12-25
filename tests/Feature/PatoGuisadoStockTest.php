<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\CategoriaInsumo;
use App\Models\Insumo;
use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatoGuisadoStockTest extends TestCase
{
    use RefreshDatabase;

    private function migrar(): void
    {
        (require database_path('migrations/2026_12_25_000002_stock_de_pato_guisado.php'))->up();
    }

    public function test_en_una_base_vacia_no_hace_nada(): void
    {
        $this->migrar();

        $this->assertSame(0, Producto::count());
        $this->assertSame(0, Insumo::count());
    }

    public function test_carga_los_insumos_para_500_pato_guisados_mas(): void
    {
        $categoria = CategoriaInsumo::create(['nombre' => 'Carnes y aves'])->id;
        $pato = Insumo::create(['nombre' => 'Pato', 'unidad' => 'presa', 'stock' => 47, 'categoria_insumo_id' => $categoria]);
        $arroz = Insumo::create(['nombre' => 'Arroz', 'unidad' => 'g', 'stock' => 7050, 'categoria_insumo_id' => $categoria]);
        $plato = Producto::create(['codigo' => 'PLA001', 'nombre' => 'Pato guisado', 'tipo' => 'plato', 'stock' => 0, 'precio_venta' => 30,
            'categoria_id' => Categoria::create(['nombre' => 'Platos Criollos'])->id]);
        $plato->insumos()->attach([$pato->id => ['cantidad' => 1], $arroz->id => ['cantidad' => 150]]);

        $this->migrar();

        $this->assertSame(547.0, (float) $pato->fresh()->stock);
        $this->assertSame(82050.0, (float) $arroz->fresh()->stock);
        $this->assertSame(547, Producto::with('insumos')->find($plato->id)->disponible);
    }

    public function test_si_es_directo_suma_500_al_stock(): void
    {
        $plato = Producto::create(['codigo' => 'PLA001', 'nombre' => 'Pato guisado', 'tipo' => 'directo', 'stock' => 10, 'precio_venta' => 30,
            'categoria_id' => Categoria::create(['nombre' => 'Platos Criollos'])->id]);

        $this->migrar();

        $this->assertSame(510, $plato->fresh()->disponible);
    }
}
