<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Services\CartaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeladosTest extends TestCase
{
    use RefreshDatabase;

    private function migrar(): void
    {
        (require database_path('migrations/2026_11_29_000001_agregar_helados_y_fotos_de_cremoladas.php'))->up();
    }

    private function cremoladas(): Categoria
    {
        return Categoria::create(['nombre' => 'Cremoladas']);
    }

    public function test_en_una_base_vacia_no_agrega_nada(): void
    {
        $this->migrar();

        $this->assertSame(0, Producto::count());
        $this->assertNull(Categoria::where('nombre', 'Helados')->first());
    }

    public function test_agrega_los_helados_con_su_precio_foto_y_60_de_stock(): void
    {
        $this->cremoladas();
        Producto::create(['codigo' => 'BEB001', 'nombre' => 'Inca Kola 500ml', 'tipo' => 'directo', 'stock' => 10, 'precio_venta' => 4,
            'categoria_id' => Categoria::create(['nombre' => 'Bebidas'])->id]);

        $this->migrar();
        $this->migrar();

        $helados = Producto::whereHas('categoria', fn ($q) => $q->where('nombre', 'Helados'))->get();
        $this->assertCount(21, $helados, 'La segunda vez no duplica');
        $helados->each(function ($producto) {
            $this->assertSame(Producto::DIRECTO, $producto->tipo, $producto->nombre);
            $this->assertSame(60, $producto->disponible, $producto->nombre);
            $this->assertSame('bebidas', $producto->cocina);
            $this->assertStringStartsWith('productos/', $producto->imagen);
        });

        $precio = fn ($nombre) => (float) Producto::where('nombre', $nombre)->value('precio_venta');
        $this->assertSame(7.0, $precio('Cono Frío Rico'));
        $this->assertSame(2.0, $precio('TurboMax'));
        $this->assertSame(5.0, $precio('Sándwich D\'Onofrio grande'));
        $this->assertSame('HEL001', Producto::where('nombre', 'Paleta Frío Rico')->value('codigo'));
        $this->assertSame('Vainilla, fresa o maracuyá', Producto::where('nombre', 'Paleta Frío Rico')->value('descripcion'));
    }

    public function test_cremoladas_cambia_precio_y_foto_solo_en_su_categoria_y_agrega_las_que_faltan(): void
    {
        $cremoladas = $this->cremoladas();
        $bebidas = Categoria::create(['nombre' => 'Bebidas']);
        Producto::create(['codigo' => 'CRE003', 'nombre' => 'Maracuyá', 'tipo' => 'plato', 'stock' => 0, 'precio_venta' => 5,
            'categoria_id' => $cremoladas->id, 'imagen' => 'productos/vieja.webp']);
        Producto::create(['codigo' => 'BEB009', 'nombre' => 'Maracuyá', 'tipo' => 'directo', 'stock' => 5, 'precio_venta' => 20,
            'categoria_id' => $bebidas->id, 'imagen' => 'productos/jugo.webp']);

        $this->migrar();
        $this->migrar();

        $cremolada = Producto::where('codigo', 'CRE003')->first();
        $this->assertSame(6.0, (float) $cremolada->precio_venta);
        $this->assertSame('plato', $cremolada->tipo, 'No cambia cómo se vende');
        $this->assertNotSame('productos/vieja.webp', $cremolada->imagen);

        $jugo = Producto::where('codigo', 'BEB009')->first();
        $this->assertSame(20.0, (float) $jugo->precio_venta, 'El jugo con el mismo nombre no se toca');
        $this->assertSame('productos/jugo.webp', $jugo->imagen);

        $this->assertSame(9, Producto::where('categoria_id', $cremoladas->id)->count());
        $lucuma = Producto::where('categoria_id', $cremoladas->id)->where('nombre', 'Lúcuma')->first();
        $this->assertSame(Producto::DIRECTO, $lucuma->tipo);
        $this->assertSame(60, $lucuma->disponible);
        $this->assertSame(6.0, (float) $lucuma->precio_venta);
        $this->assertStringStartsWith('CRE', $lucuma->codigo);
        $this->assertSame(1, Producto::where('codigo', $lucuma->codigo)->count(), 'Código sin repetir');
    }

    public function test_carga_stock_para_50_cremoladas_de_lucuma_sin_tocar_insumos_compartidos(): void
    {
        $cremoladas = $this->cremoladas();
        $frutas = \App\Models\CategoriaInsumo::create(['nombre' => 'Frutas'])->id;
        $lucuma = \App\Models\Insumo::create(['nombre' => 'Lúcuma', 'unidad' => 'g', 'stock' => 0, 'categoria_insumo_id' => $frutas]);
        $hielo = \App\Models\Insumo::create(['nombre' => 'Hielo', 'unidad' => 'g', 'stock' => 15000, 'categoria_insumo_id' => $frutas]);
        $cremolada = Producto::create(['codigo' => 'CRE009', 'nombre' => 'Lúcuma', 'tipo' => 'plato', 'stock' => 0, 'precio_venta' => 6,
            'categoria_id' => $cremoladas->id]);
        $cremolada->insumos()->attach([$lucuma->id => ['cantidad' => 150], $hielo->id => ['cantidad' => 200]]);
        $otra = Producto::create(['codigo' => 'CRE001', 'nombre' => 'Coco', 'tipo' => 'plato', 'stock' => 0, 'precio_venta' => 6,
            'categoria_id' => $cremoladas->id]);
        $otra->insumos()->attach([$hielo->id => ['cantidad' => 200]]);

        (require database_path('migrations/2026_11_29_000003_stock_de_cremolada_de_lucuma.php'))->up();

        $this->assertSame(7500.0, (float) $lucuma->fresh()->stock);
        $this->assertSame(15000.0, (float) $hielo->fresh()->stock, 'El hielo lo usan otras cremoladas');
        $this->assertSame(50, Producto::with('insumos')->find($cremolada->id)->disponible);
    }

    public function test_agrega_cremolada_de_tamarindo_a_6_soles(): void
    {
        $tamarindo = fn () => (require database_path('migrations/2026_12_26_000008_agregar_cremolada_de_tamarindo.php'))->up();
        $tamarindo();
        $this->assertSame(0, Producto::count(), 'Sin la sección Cremoladas no hace nada');

        $cremoladas = $this->cremoladas();
        Producto::create(['codigo' => 'CRE009', 'nombre' => 'Lúcuma', 'tipo' => 'directo', 'stock' => 5, 'precio_venta' => 6,
            'categoria_id' => $cremoladas->id]);
        $tamarindo();
        $tamarindo();

        $producto = Producto::where('nombre', 'Tamarindo')->sole();
        $this->assertSame(6.0, (float) $producto->precio_venta);
        $this->assertSame($cremoladas->id, $producto->categoria_id);
        $this->assertSame('CRE010', $producto->codigo);
        $this->assertSame('bebidas', $producto->cocina);
        $this->assertSame(500, $producto->disponible);
    }

    public function test_la_carta_tiene_el_boton_helados(): void
    {
        Producto::create(['codigo' => 'CRE001', 'nombre' => 'Coco', 'tipo' => 'directo', 'stock' => 5, 'precio_venta' => 6,
            'categoria_id' => $this->cremoladas()->id]);
        $this->migrar();

        $chips = collect(app(CartaService::class)->secciones(Producto::disponiblesParaVenta()))->pluck('chip');
        $this->assertContains('Helados', $chips);

        $this->get(route('carta.index'))->assertOk()->assertSee('Helados')->assertSee('Emoticaritas');
    }
}
