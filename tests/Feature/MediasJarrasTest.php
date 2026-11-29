<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\CategoriaInsumo;
use App\Models\Insumo;
use App\Models\Producto;
use App\Models\Subcategoria;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MediasJarrasTest extends TestCase
{
    use RefreshDatabase;

    private function migrar(): void
    {
        (require database_path('migrations/2026_11_29_000004_agregar_medias_jarras.php'))->up();
    }

    public function test_en_una_base_vacia_no_agrega_nada(): void
    {
        $this->migrar();

        $this->assertSame(0, Producto::count());
    }

    public function test_agrega_media_jarra_de_cada_jarra_de_bebidas_a_10_soles(): void
    {
        $bebidas = Categoria::create(['nombre' => 'Bebidas']);
        $jugos = Subcategoria::create(['nombre' => 'Jugos Naturales', 'categoria_id' => $bebidas->id]);
        $cocteles = Categoria::create(['nombre' => 'Cócteles']);
        $maracuya = Insumo::create(['nombre' => 'Maracuyá', 'unidad' => 'g', 'stock' => 1000,
            'categoria_insumo_id' => CategoriaInsumo::create(['nombre' => 'Frutas'])->id]);

        $jarra = Producto::create(['codigo' => 'BEB016', 'nombre' => 'Jarra de maracuyá', 'tipo' => 'directo', 'stock' => 60,
            'precio_venta' => 20, 'precio_compra' => 13, 'cocina' => 'bebidas', 'imagen' => 'productos/jarra.webp',
            'categoria_id' => $bebidas->id, 'subcategoria_id' => $jugos->id]);
        $jarra->insumos()->attach($maracuya->id, ['cantidad' => 250, 'visible_cliente' => true]);
        Producto::create(['codigo' => 'BEB022', 'nombre' => 'Agua', 'tipo' => 'directo', 'stock' => 5, 'precio_venta' => 2,
            'categoria_id' => $bebidas->id]);
        Producto::create(['codigo' => 'COC016', 'nombre' => 'Jarra de sangría', 'tipo' => 'directo', 'stock' => 60,
            'precio_venta' => 70, 'categoria_id' => $cocteles->id]);

        $this->migrar();
        $this->migrar();

        $media = Producto::where('nombre', 'Media jarra de maracuyá')->first();
        $this->assertSame(1, Producto::where('nombre', 'Media jarra de maracuyá')->count(), 'La segunda vez no duplica');
        $this->assertSame('BEB023', $media->codigo);
        $this->assertSame(10.0, (float) $media->precio_venta);
        $this->assertSame(6.5, (float) $media->precio_compra);
        $this->assertSame(60, $media->disponible);
        $this->assertSame($jugos->id, $media->subcategoria_id);
        $this->assertSame('productos/jarra.webp', $media->imagen);
        $this->assertSame(125.0, (float) $media->insumos->first()->pivot->cantidad);
        $this->assertNull(Producto::where('nombre', 'Media jarra de sangría')->first(), 'La sangría no');

        $this->get(route('carta.index'))->assertOk()->assertSee('Media jarra de maracuyá');
    }
}
