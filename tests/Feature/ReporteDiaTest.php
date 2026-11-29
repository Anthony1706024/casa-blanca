<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Impresion;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Recibo;
use App\Models\Role;
use App\Models\User;
use App\Services\ReporteDiaService;
use App\Services\TicketeraService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class ReporteDiaTest extends TestCase
{
    use RefreshDatabase;

    private User $cajera;

    protected function setUp(): void
    {
        parent::setUp();
        Process::fake();
        $this->travelTo(now()->setDate(2026, 11, 29)->setTime(21, 0));

        $this->cajera = User::factory()->create(['role_id' => Role::create(['nombre' => 'cajera'])->id]);
        Role::create(['nombre' => 'admin']);

        $ceviche = Producto::create(['codigo' => 'M1', 'nombre' => 'Ceviche mixto', 'tipo' => 'directo', 'cocina' => 'cocina_1',
            'categoria_id' => Categoria::create(['nombre' => 'Carta'])->id, 'stock' => 20, 'precio_venta' => 50]);

        foreach ([1, 2, 1] as $cantidad) {
            $this->actingAs($this->cajera)->post(route('cajera.pedidos.store'), ['mesa' => '3', 'items' => [$ceviche->id => $cantidad]])
                ->assertSessionHasNoErrors();
            $pedido = Pedido::latest('id')->first();
            $this->post(route('cajera.pedidos.cobrar', $pedido->id), ['pagos' => [['metodo' => 'efectivo', 'monto' => 50 * $cantidad]]])
                ->assertSessionHasNoErrors();
        }

        // El último recibo es de ayer: no entra en el reporte de hoy
        Recibo::latest('id')->first()->forceFill(['created_at' => now()->subDay()])->save();
    }

    public function test_el_reporte_muestra_dia_fecha_montos_y_total_sin_platos(): void
    {
        $this->get(route('recibos.reporte', ['fecha' => '2026-11-29']))->assertOk()
            ->assertSee('REPORTE')
            ->assertSee('CASA BLANCA')
            ->assertSee('VENTAS DEL DÍA')
            ->assertSee('DOMINGO')
            ->assertSee('29/11/2026')
            ->assertSee('29 de noviembre de 2026')
            ->assertSee('S/ 50.00')
            ->assertSee('S/ 100.00')
            ->assertSee('S/ 150.00')
            ->assertDontSee('Ceviche');
    }

    public function test_sin_fecha_usa_hoy(): void
    {
        $this->get(route('recibos.reporte'))->assertOk()->assertSee('DOMINGO')->assertSee('S/ 150.00');
    }

    public function test_se_imprime_en_la_ticketera_con_el_total_del_dia(): void
    {
        config(['services.ticketera.modo' => 'cola', 'services.ticketera.clave' => 'clave-de-prueba-0123456789']);

        $this->post(route('recibos.reporte.imprimir'), ['fecha' => '2026-11-29'])
            ->assertSessionHas('impreso');

        $impresion = Impresion::where('tipo', Impresion::REPORTE)->sole();
        $this->assertSame('Reporte de ventas del 29/11/2026', $impresion->descripcion);
        $bytes = $impresion->bytes;
        $this->assertStringContainsString('REPORTE', $bytes);
        $this->assertStringContainsString('CASA BLANCA', $bytes);
        $this->assertStringContainsString('VENTAS DEL DIA', $bytes);
        $this->assertStringContainsString('DOMINGO', $bytes);
        $this->assertStringContainsString('29/11/2026', $bytes);
        $this->assertStringContainsString('S/ 150.00', $bytes);
        $this->assertStringNotContainsString('Ceviche', $bytes);

        // Ninguna línea pasa del ancho del papel (48 columnas en 80 mm)
        $texto = str_replace(["\x1B\x40", "\x1B\x74\x02", "\x1B\x61\x01", "\x1B\x61\x00", "\x1D\x21\x11", "\x1D\x21\x00", "\x1D\x56\x42\x00"], '', $bytes);
        foreach (explode("\n", $texto) as $linea) {
            $this->assertLessThanOrEqual(48, strlen($linea), $linea);
        }
    }

    public function test_los_botones_estan_en_recibos_y_ventas(): void
    {
        $this->get(route('cajera.recibos.index'))->assertOk()->assertSee('Imprimir reporte del día');
    }

    public function test_solo_caja_y_administrador_lo_ven_e_imprimen(): void
    {
        $admin = User::factory()->create(['role_id' => Role::where('nombre', 'admin')->value('id')]);
        $this->actingAs($admin)->get(route('recibos.reporte'))->assertOk();
        $this->actingAs($admin)->get(route('admin.ventas.index'))->assertOk()->assertSee('Imprimir reporte del día');

        $mozo = User::factory()->create(['role_id' => Role::create(['nombre' => 'mozo'])->id]);
        $this->actingAs($mozo)->get(route('recibos.reporte'))->assertForbidden();
        $this->actingAs($mozo)->post(route('recibos.reporte.imprimir'), ['fecha' => '2026-11-29'])->assertForbidden();
        $this->assertSame(0, Impresion::where('tipo', Impresion::REPORTE)->count());

        auth()->logout();
        $this->get(route('recibos.reporte'))->assertRedirect(route('login'));
    }

    public function test_dia_de_la_semana_en_castellano(): void
    {
        $this->assertSame('domingo', ReporteDiaService::dia(app(ReporteDiaService::class)->fecha('2026-11-29')));
        $this->assertSame('sábado', ReporteDiaService::dia(app(ReporteDiaService::class)->fecha('2026-11-28')));
    }
}
