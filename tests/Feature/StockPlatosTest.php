<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\CategoriaInsumo;
use App\Models\Insumo;
use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockPlatosTest extends TestCase
{
    use RefreshDatabase;

    private function migrar(): void
    {
        (require database_path('migrations/2026_12_26_000006_stock_de_500_para_todos_los_platos.php'))->up();
    }

    public function test_en_una_base_vacia_no_hace_nada(): void
    {
        $this->migrar();

        $this->assertSame(0, Insumo::count());
    }

    public function test_cada_plato_queda_con_al_menos_500_y_no_baja_stock_ni_toca_directos(): void
    {
        $categoria = CategoriaInsumo::create(['nombre' => 'Varios'])->id;
        $pato = Insumo::create(['nombre' => 'Pato', 'unidad' => 'presa', 'stock' => 3, 'categoria_insumo_id' => $categoria]);
        $trucha = Insumo::create(['nombre' => 'Trucha', 'unidad' => 'g', 'stock' => 900000, 'categoria_insumo_id' => $categoria]);
        $arroz = Insumo::create(['nombre' => 'Arroz', 'unidad' => 'g', 'stock' => 100, 'categoria_insumo_id' => $categoria]);
        $platos = Categoria::create(['nombre' => 'Platos'])->id;

        $guisado = Producto::create(['codigo' => 'PLA001', 'nombre' => 'Pato guisado', 'tipo' => 'plato', 'stock' => 0, 'precio_venta' => 30, 'categoria_id' => $platos]);
        $guisado->insumos()->attach([$pato->id => ['cantidad' => 1], $arroz->id => ['cantidad' => 150]]);
        $frita = Producto::create(['codigo' => 'PLA002', 'nombre' => 'Trucha frita', 'tipo' => 'plato', 'stock' => 0, 'precio_venta' => 30, 'categoria_id' => $platos]);
        $frita->insumos()->attach([$trucha->id => ['cantidad' => 350], $arroz->id => ['cantidad' => 200]]);
        $gaseosa = Producto::create(['codigo' => 'BEB001', 'nombre' => 'Inca Kola', 'tipo' => 'directo', 'stock' => 12, 'precio_venta' => 5, 'categoria_id' => $platos]);

        $this->migrar();

        $this->assertSame(500.0, (float) $pato->fresh()->stock);
        $this->assertSame(100000.0, (float) $arroz->fresh()->stock);   // el que más gasta: 200 g x 500
        $this->assertSame(900000.0, (float) $trucha->fresh()->stock);  // ya alcanzaba
        $this->assertSame(500, Producto::with('insumos')->find($guisado->id)->disponible);
        $this->assertSame(500, Producto::with('insumos')->find($frita->id)->disponible);
        $this->assertSame(12, $gaseosa->fresh()->disponible);
    }

    public function test_la_paleta_donofrio_pasa_a_6_soles_y_queda_en_el_historial(): void
    {
        (require database_path('migrations/2026_12_26_000005_paleta_donofrio_a_6_soles.php'))->up();

        $paleta = Producto::create(['codigo' => 'HEL018', 'nombre' => "Paleta D'Onofrio con palito", 'tipo' => 'directo', 'stock' => 60,
            'precio_venta' => 4, 'categoria_id' => Categoria::create(['nombre' => 'Helados'])->id]);

        (require database_path('migrations/2026_12_26_000005_paleta_donofrio_a_6_soles.php'))->up();

        $this->assertSame(6.0, (float) $paleta->fresh()->precio_venta);
        $this->assertSame(1, $paleta->historialPrecios()->count());
    }
}
