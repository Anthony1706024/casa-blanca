<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CocaCola15Test extends TestCase
{
    use RefreshDatabase;

    private function migrar(): void
    {
        (require database_path('migrations/2026_12_25_000001_agregar_coca_cola_1_5l.php'))->up();
    }

    private function bebidas(): Categoria
    {
        return Categoria::create(['nombre' => 'Bebidas']);
    }

    public function test_en_una_base_vacia_no_agrega_nada(): void
    {
        $this->migrar();

        $this->assertSame(0, Producto::count());
    }

    public function test_la_crea_a_12_soles_con_50_de_stock_si_no_existe(): void
    {
        Producto::create(['codigo' => 'BEB012', 'nombre' => 'Coca Cola 3L', 'tipo' => 'directo', 'stock' => 5, 'precio_venta' => 15,
            'categoria_id' => $this->bebidas()->id]);

        $this->migrar();
        $this->migrar();

        $coca = Producto::where('nombre', 'Coca Cola 1.5L')->sole();
        $this->assertSame('BEB013', $coca->codigo);
        $this->assertSame(12.0, (float) $coca->precio_venta);
        $this->assertSame(50, $coca->disponible);
        $this->assertSame('bebidas', $coca->cocina);
        $this->assertSame('Gaseosas y Aguas', $coca->subcategoria->nombre);

        $this->get(route('carta.index'))->assertOk()->assertSee('Coca Cola 1.5L');
    }

    public function test_si_va_con_receta_carga_la_botella_y_no_los_insumos_compartidos(): void
    {
        $insumo = fn ($nombre, $stock) => \App\Models\Insumo::create(['nombre' => $nombre, 'unidad' => 'unidad', 'stock' => $stock,
            'categoria_insumo_id' => \App\Models\CategoriaInsumo::create(['nombre' => 'Cat '.$nombre])->id]);
        $botella = $insumo('Coca Cola 1.5L', 0);
        $vaso = $insumo('Vaso', 3);
        $bebidas = $this->bebidas();
        $coca = Producto::create(['codigo' => 'BEB013', 'nombre' => 'Coca Cola 1.5L', 'tipo' => 'plato', 'stock' => 0, 'precio_venta' => 12, 'categoria_id' => $bebidas->id]);
        $coca->insumos()->attach([$botella->id => ['cantidad' => 1], $vaso->id => ['cantidad' => 1]]);
        $otra = Producto::create(['codigo' => 'BEB007', 'nombre' => 'Coca Cola 1L', 'tipo' => 'plato', 'stock' => 0, 'precio_venta' => 10, 'categoria_id' => $bebidas->id]);
        $otra->insumos()->attach([$vaso->id => ['cantidad' => 1]]);

        $this->migrar();

        $this->assertSame(50.0, (float) $botella->fresh()->stock);
        $this->assertSame(3.0, (float) $vaso->fresh()->stock, 'El vaso lo usa otra bebida');
    }

    public function test_si_existe_sin_stock_le_carga_50_y_respeta_su_precio(): void
    {
        $coca = Producto::create(['codigo' => 'BEB013', 'nombre' => 'Coca Cola 1.5 L', 'tipo' => 'directo', 'stock' => 0, 'precio_venta' => 11,
            'categoria_id' => $this->bebidas()->id, 'imagen' => 'productos/del-admin.webp']);

        $this->migrar();

        $coca->refresh();
        $this->assertSame(1, Producto::count(), 'No la duplica');
        $this->assertSame(50, (int) $coca->stock);
        $this->assertSame(11.0, (float) $coca->precio_venta);
        $this->assertSame('productos/del-admin.webp', $coca->imagen);
    }
}
