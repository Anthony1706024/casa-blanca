<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Role;
use App\Models\User;
use App\Services\ComandaService;
use App\Services\VentaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EntradasPiscinaTest extends TestCase
{
    use RefreshDatabase;

    private function migrar(): void
    {
        (require database_path('migrations/2026_12_13_000001_agregar_entradas_piscina_y_tupper.php'))->up();
    }

    private function conCarta(): Producto
    {
        return Producto::create(['codigo' => 'M1', 'nombre' => 'Ceviche mixto', 'tipo' => 'directo', 'cocina' => 'cocina_1',
            'categoria_id' => Categoria::create(['nombre' => 'Platos Marinos'])->id, 'stock' => 20, 'precio_venta' => 50]);
    }

    public function test_en_una_base_vacia_no_agrega_nada(): void
    {
        $this->migrar();

        $this->assertSame(0, Producto::count());
    }

    public function test_agrega_tupper_entradas_y_piscina_con_sus_precios_sin_ticket_de_cocina(): void
    {
        $this->conCarta();

        $this->migrar();
        $this->migrar();

        $precio = fn ($nombre) => (float) Producto::where('nombre', $nombre)->value('precio_venta');
        $this->assertSame(2.0, $precio('Tupper'));
        $this->assertSame(10.0, $precio('Entrada adulto'));
        $this->assertSame(5.0, $precio('Entrada niño (menor de 6 años)'));
        $this->assertSame(10.0, $precio('Piscina adulto'));
        $this->assertSame(5.0, $precio('Piscina niño (menor de 9 años)'));
        $this->assertSame(6, Producto::count(), 'La segunda vez no duplica');

        $categoria = fn ($nombre) => Producto::where('nombre', $nombre)->first()->categoria->nombre;
        $this->assertSame('Otros', $categoria('Tupper'));
        $this->assertSame('Entrada', $categoria('Entrada adulto'));
        $this->assertSame('Piscina', $categoria('Piscina niño (menor de 9 años)'));

        $this->assertSame(5, Producto::where('cocina', Producto::SIN_COCINA)->count());
        $this->assertSame('ENT001', Producto::where('nombre', 'Entrada adulto')->value('codigo'));
    }

    public function test_agrega_ropa_de_bano_a_6_soles_en_piscina(): void
    {
        $this->conCarta();
        $this->migrar();
        $ropa = fn () => (require database_path('migrations/2026_12_13_000002_agregar_ropa_de_bano.php'))->up();
        $ropa();
        $ropa();

        $producto = Producto::where('nombre', 'Ropa de baño')->sole();
        $this->assertSame(6.0, (float) $producto->precio_venta);
        $this->assertSame('Piscina', $producto->categoria->nombre);
        $this->assertSame(Producto::SIN_COCINA, $producto->cocina);
        $this->assertSame('PIS003', $producto->codigo);
    }

    public function test_agrega_repelente_a_4_soles_en_otros(): void
    {
        $repelente = fn () => (require database_path('migrations/2026_12_26_000001_agregar_repelente.php'))->up();
        $repelente();
        $this->assertSame(0, Producto::count(), 'En una base vacía no agrega nada');

        $this->conCarta();
        $this->migrar();
        $repelente();
        $repelente();

        $producto = Producto::where('nombre', 'Repelente')->sole();
        $this->assertSame(4.0, (float) $producto->precio_venta);
        $this->assertSame('Otros', $producto->categoria->nombre);
        $this->assertSame(Producto::SIN_COCINA, $producto->cocina);
        $this->assertSame(Producto::DIRECTO, $producto->tipo);
        $this->assertSame(200, $producto->disponible);
        $this->assertSame('OTR002', $producto->codigo, 'Sigue al Tupper');
    }

    public function test_si_el_repelente_ya_existe_solo_le_pone_4_soles(): void
    {
        Producto::create(['codigo' => 'X1', 'nombre' => 'Repelente', 'tipo' => 'directo', 'stock' => 7, 'precio_venta' => 5,
            'categoria_id' => Categoria::create(['nombre' => 'Varios'])->id]);

        (require database_path('migrations/2026_12_26_000001_agregar_repelente.php'))->up();

        $producto = Producto::where('nombre', 'Repelente')->sole();
        $this->assertSame(4.0, (float) $producto->precio_venta);
        $this->assertSame(7, $producto->stock);
    }

    public function test_agrega_galleta_morocha_a_2_soles_en_golosinas(): void
    {
        $morocha = fn () => (require database_path('migrations/2026_12_26_000002_agregar_galleta_morocha.php'))->up();
        $morocha();
        $this->assertSame(0, Producto::count(), 'En una base vacía no agrega nada');

        $this->conCarta();
        (require database_path('migrations/2026_11_22_000007_agregar_golosinas.php'))->up();
        $morocha();
        $morocha();

        $producto = Producto::where('nombre', 'Galleta Morocha')->sole();
        $this->assertSame(2.0, (float) $producto->precio_venta);
        $this->assertSame('Golosinas', $producto->categoria->nombre);
        $this->assertSame('bebidas', $producto->cocina);
        $this->assertSame(60, $producto->disponible);
        $this->assertSame('GOL013', $producto->codigo);
    }

    public function test_trucha_frita_sale_en_el_ticket_de_criollos(): void
    {
        $marinos = Categoria::create(['nombre' => 'Platos Marinos'])->id;
        $criollos = Categoria::create(['nombre' => 'Platos Criollos'])->id;
        $trucha = Producto::create(['codigo' => 'MAR036', 'nombre' => 'Trucha frita', 'tipo' => 'directo', 'cocina' => 'cocina_1',
            'categoria_id' => $marinos, 'stock' => 10, 'precio_venta' => 30]);
        $ceviche = Producto::create(['codigo' => 'MAR033', 'nombre' => 'Ceviche de trucha', 'tipo' => 'directo', 'cocina' => 'cocina_1',
            'categoria_id' => $marinos, 'stock' => 10, 'precio_venta' => 30]);
        $jamon = Producto::create(['codigo' => 'CRI001', 'nombre' => 'Jamón otuzcano', 'tipo' => 'directo', 'cocina' => 'cocina_2',
            'categoria_id' => $criollos, 'stock' => 10, 'precio_venta' => 30]);

        (require database_path('migrations/2026_12_26_000003_trucha_frita_a_cocina_2.php'))->up();

        $this->assertSame('cocina_2', $trucha->fresh()->cocina);
        $this->assertSame('cocina_1', $ceviche->fresh()->cocina, 'El ceviche sigue con los marinos');

        $pedido = Pedido::create(['origen' => 'caja', 'mesa' => '6', 'estado' => Pedido::PENDIENTE, 'total' => 60]);
        foreach ([$trucha, $jamon] as $producto) {
            $pedido->items()->create(['producto_id' => $producto->id, 'producto_nombre' => $producto->nombre,
                'precio_unitario' => 30, 'cantidad' => 1, 'subtotal' => 30]);
        }

        $lote = app(ComandaService::class)->lote($pedido->fresh('items.producto'));
        $this->assertSame(['cocina_2'], array_keys($lote['tickets']), 'Un solo ticket: Cocina 2');
    }

    public function test_cocina_1_solo_tiene_los_marinos_y_porciones_indicados(): void
    {
        $categoria = Categoria::create(['nombre' => 'Carta'])->id;
        $crear = fn ($nombre, $cocina) => Producto::create(['codigo' => substr(md5($nombre), 0, 8), 'nombre' => $nombre, 'tipo' => 'directo',
            'cocina' => $cocina, 'categoria_id' => $categoria, 'stock' => 10, 'precio_venta' => 20]);
        $ceviche = $crear('Ceviche mixto', 'cocina_1');
        $lomo = $crear('Lomo saltado', 'cocina_1');
        $tilapia = $crear('Tilapia frita', 'cocina_1');
        $camote = $crear('Camote', 'cocina_2');
        $ensalada = $crear('Ensalada criolla', 'cocina_2');
        $cuy = $crear('Cuy frito', 'cocina_2');
        $gaseosa = $crear('Inca Kola', 'bebidas');
        $tupper = $crear('Tupper', Producto::SIN_COCINA);

        $migrar = fn () => (require database_path('migrations/2026_12_26_000004_rectificar_cocina_1_y_cocina_2.php'))->up();
        $migrar();
        $migrar();

        $this->assertSame('cocina_1', $ceviche->fresh()->cocina);
        $this->assertSame('cocina_1', $camote->fresh()->cocina);
        $this->assertSame('cocina_1', $ensalada->fresh()->cocina);
        $this->assertSame('cocina_2', $lomo->fresh()->cocina);
        $this->assertSame('cocina_2', $tilapia->fresh()->cocina);
        $this->assertSame('cocina_2', $cuy->fresh()->cocina);
        $this->assertSame('bebidas', $gaseosa->fresh()->cocina, 'Las bebidas no se tocan');
        $this->assertSame(Producto::SIN_COCINA, $tupper->fresh()->cocina);
    }

    public function test_reparto_final_cocina_2_solo_criollos_indicados(): void
    {
        $categoria = Categoria::create(['nombre' => 'Carta'])->id;
        $crear = fn ($nombre, $cocina) => Producto::create(['codigo' => substr(md5($nombre), 0, 8), 'nombre' => $nombre, 'tipo' => 'directo',
            'cocina' => $cocina, 'categoria_id' => $categoria, 'stock' => 10, 'precio_venta' => 20]);
        $lomo = $crear('Lomo saltado', 'cocina_2');
        $tallarines = $crear('Tallarines verdes con pollo', 'cocina_2');
        $camote = $crear('Camote', 'cocina_2');
        $ceviche = $crear('Ceviche mixto', 'cocina_1');
        $tilapia = $crear('Tilapia frita', 'cocina_1');
        $trucha = $crear('Trucha frita', 'cocina_1');
        $cuy = $crear('Cuy frito', 'cocina_1');
        $yuca = $crear('Yuca frita', 'cocina_1');
        $gaseosa = $crear('Inca Kola', 'bebidas');

        $migrar = fn () => (require database_path('migrations/2026_12_26_000005_cocina_2_solo_criollos_indicados.php'))->up();
        $migrar();
        $migrar();

        foreach ([$lomo, $tallarines, $camote, $ceviche] as $producto) {
            $this->assertSame('cocina_1', $producto->fresh()->cocina, $producto->nombre);
        }
        foreach ([$tilapia, $trucha, $cuy, $yuca] as $producto) {
            $this->assertSame('cocina_2', $producto->fresh()->cocina, $producto->nombre);
        }
        $this->assertSame('bebidas', $gaseosa->fresh()->cocina);
    }

    public function test_tallarines_verdes_con_pollo_salen_en_cocina_1_y_cocina_2(): void
    {
        $categoria = Categoria::create(['nombre' => 'Platos Criollos'])->id;
        $tallarines = Producto::create(['codigo' => 'CRI020', 'nombre' => 'Tallarines verdes con pollo', 'tipo' => 'directo', 'cocina' => 'cocina_2',
            'categoria_id' => $categoria, 'stock' => 10, 'precio_venta' => 25]);
        $ceviche = Producto::create(['codigo' => 'MAR001', 'nombre' => 'Ceviche mixto', 'tipo' => 'directo', 'cocina' => 'cocina_1',
            'categoria_id' => $categoria, 'stock' => 10, 'precio_venta' => 30]);
        $cuy = Producto::create(['codigo' => 'CRI001', 'nombre' => 'Cuy frito', 'tipo' => 'directo', 'cocina' => 'cocina_2',
            'categoria_id' => $categoria, 'stock' => 10, 'precio_venta' => 40]);

        // La columna ya existe (RefreshDatabase); se vuelve a aplicar solo el cambio de datos
        Producto::whereRaw('LOWER(nombre) = ?', ['tallarines verdes con pollo'])->update(['cocina' => 'cocina_1', 'cocina_extra' => 'cocina_2']);

        $pedido = Pedido::create(['origen' => 'caja', 'mesa' => '3', 'estado' => Pedido::PENDIENTE, 'total' => 95]);
        foreach ([[$tallarines, 2], [$ceviche, 1], [$cuy, 1]] as [$producto, $cantidad]) {
            $pedido->items()->create(['producto_id' => $producto->id, 'producto_nombre' => $producto->nombre,
                'precio_unitario' => $producto->precio_venta, 'cantidad' => $cantidad, 'subtotal' => $producto->precio_venta * $cantidad]);
        }

        $lote = app(ComandaService::class)->lote($pedido->fresh('items.producto'));

        $this->assertSame([
            ['cantidad' => 2, 'nombre' => 'Tallarines verdes con pollo'],
            ['cantidad' => 1, 'nombre' => 'Ceviche mixto'],
        ], $lote['tickets']['cocina_1']);
        $this->assertSame([
            ['cantidad' => 2, 'nombre' => 'Tallarines verdes con pollo'],
            ['cantidad' => 1, 'nombre' => 'Cuy frito'],
        ], $lote['tickets']['cocina_2']);
        $this->assertCount(3, $lote['items'], 'Cada línea se marca enviada una sola vez');
    }

    public function test_el_admin_pone_y_quita_la_segunda_cocina(): void
    {
        $admin = User::factory()->create(['role_id' => Role::create(['nombre' => 'admin'])->id]);
        $categoria = Categoria::create(['nombre' => 'Platos Criollos'])->id;
        $producto = Producto::create(['codigo' => 'CRI020', 'nombre' => 'Tallarines verdes con pollo', 'tipo' => 'directo', 'cocina' => 'cocina_1',
            'categoria_id' => $categoria, 'stock' => 10, 'precio_venta' => 25]);
        $datos = ['codigo' => 'CRI020', 'nombre' => 'Tallarines verdes con pollo', 'categoria_id' => $categoria, 'tipo' => 'directo',
            'cocina' => 'cocina_1', 'stock' => 10, 'precio_venta' => 25];

        $this->actingAs($admin)->get(route('admin.almacen.edit', $producto->id))->assertOk()->assertSee('También sale en');

        $this->put(route('admin.almacen.update', $producto->id), $datos + ['cocina_extra' => 'cocina_2'])->assertSessionHasNoErrors();
        $this->assertSame('cocina_2', $producto->fresh()->cocina_extra);

        $this->put(route('admin.almacen.update', $producto->id), $datos + ['cocina_extra' => 'cocina_1'])->assertSessionHasNoErrors();
        $this->assertNull($producto->fresh()->cocina_extra, 'Igual a la principal: no hace falta');

        $this->put(route('admin.almacen.update', $producto->id), $datos + ['cocina_extra' => ''])->assertSessionHasNoErrors();
        $this->assertNull($producto->fresh()->cocina_extra);
    }

    public function test_agrega_platano_frito_a_8_soles_en_guarniciones(): void
    {
        $platano = fn () => (require database_path('migrations/2026_12_27_000001_agregar_platano_frito.php'))->up();
        $platano();
        $this->assertSame(0, Producto::count(), 'Sin porciones no hace nada');

        $porciones = Categoria::firstOrCreate(['nombre' => 'Porciones']);
        Producto::create(['codigo' => 'CRI012', 'nombre' => 'Ensalada criolla', 'tipo' => 'directo', 'cocina' => 'cocina_1',
            'categoria_id' => $porciones->id, 'stock' => 5, 'precio_venta' => 6]);
        Producto::create(['codigo' => 'CRI030', 'nombre' => 'Cuy frito', 'tipo' => 'directo', 'cocina' => 'cocina_2',
            'categoria_id' => Categoria::create(['nombre' => 'Platos Criollos'])->id, 'stock' => 5, 'precio_venta' => 40]);
        $platano();
        $platano();

        $producto = Producto::where('nombre', 'Plátano frito')->sole();
        $this->assertSame(8.0, (float) $producto->precio_venta);
        $this->assertSame($porciones->id, $producto->categoria_id);
        $this->assertSame('CRI031', $producto->codigo, 'Código sin repetir');
        $this->assertSame('cocina_1', $producto->cocina);
        $this->assertSame(500, $producto->disponible);
    }

    public function test_agrega_hielo_a_5_soles_en_guarniciones(): void
    {
        $hielo = fn () => (require database_path('migrations/2026_12_27_000002_agregar_hielo.php'))->up();
        $hielo();
        $this->assertSame(0, Producto::count(), 'Sin porciones no hace nada');

        $porciones = Categoria::firstOrCreate(['nombre' => 'Porciones']);
        Producto::create(['codigo' => 'CRI012', 'nombre' => 'Ensalada criolla', 'tipo' => 'directo', 'cocina' => 'cocina_1',
            'categoria_id' => $porciones->id, 'stock' => 5, 'precio_venta' => 6]);
        $hielo();
        $hielo();

        $producto = Producto::where('nombre', 'Hielo')->sole();
        $this->assertSame(5.0, (float) $producto->precio_venta);
        $this->assertSame($porciones->id, $producto->categoria_id);
        $this->assertSame('CRI013', $producto->codigo);
        $this->assertSame('bebidas', $producto->cocina);
        $this->assertSame(500, $producto->disponible);
    }

    public function test_salen_en_hacer_pedido_y_no_van_al_ticket_de_cocina(): void
    {
        $ceviche = $this->conCarta();
        $this->migrar();
        $cajera = User::factory()->create(['role_id' => Role::create(['nombre' => 'cajera'])->id]);
        $piscina = Producto::where('nombre', 'Piscina adulto')->first();

        $this->actingAs($cajera)->get(route('cajera.pedidos.create'))->assertOk()
            ->assertSee('Otros')->assertSee('Tupper')
            ->assertSee('Entrada')->assertSee('Entrada niño (menor de 6 años)')
            ->assertSee('Piscina')->assertSee('Piscina niño (menor de 9 años)');

        $this->post(route('cajera.pedidos.store'), ['mesa' => '4', 'items' => [$ceviche->id => 1, $piscina->id => 2]])
            ->assertSessionHasNoErrors();
        $pedido = Pedido::firstOrFail();
        $this->assertSame(70.0, (float) $pedido->total);

        $lote = app(ComandaService::class)->lote($pedido->fresh());
        $this->assertSame(['cocina_1'], array_keys($lote['tickets']), 'La piscina no sale en ningún ticket');
        $this->assertSame(1, app(ComandaService::class)->porEnviar($pedido->fresh()), 'Solo el ceviche queda por enviar');

        // Una piscina agregada después no avisa como adicional por imprimir
        app(VentaService::class)->agregarItems($pedido->id, [$piscina->id => 1]);
        $this->assertCount(0, app(ComandaService::class)->adicionalesPorImprimir());
    }
}
