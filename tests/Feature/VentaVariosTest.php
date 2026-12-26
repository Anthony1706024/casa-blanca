<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Impresion;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Recibo;
use App\Models\Role;
use App\Models\User;
use App\Services\FinanzasService;
use App\Services\ReporteDiaService;
use App\Services\TicketeraService;
use App\Support\Periodo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class VentaVariosTest extends TestCase
{
    use RefreshDatabase;

    private User $cajera;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cajera = User::factory()->create(['name' => 'Nicole Prueba', 'role_id' => Role::create(['nombre' => 'cajera'])->id]);
    }

    private function registrar(array $datos = [])
    {
        return $this->actingAs($this->cajera)->post(route('cajera.ventas-varios.store'), $datos + [
            'monto' => '35.50', 'metodo' => 'yape', 'nota' => 'Cobro de consumo sin pedido, mesa 4',
        ]);
    }

    public function test_registra_la_venta_como_regularizacion_con_cajera_fecha_y_hora(): void
    {
        $this->travelTo(now()->setTime(15, 20));

        $this->registrar(['numero_operacion' => '998877'])
            ->assertRedirect(route('cajera.ventas-varios.create'))->assertSessionHasNoErrors()->assertSessionHas('recibo_id');

        $recibo = Recibo::with(['pagos', 'pedido'])->firstOrFail();
        $this->assertTrue($recibo->regularizacion);
        $this->assertSame('Cobro de consumo sin pedido, mesa 4', $recibo->nota);
        $this->assertSame(35.5, (float) $recibo->total);
        $this->assertSame($this->cajera->id, $recibo->cajero_id);
        $this->assertSame('15:20', $recibo->created_at->format('H:i'));
        $this->assertCount(1, $recibo->pagos);
        $this->assertSame('yape', $recibo->pagos[0]->metodo);
        $this->assertSame('998877', $recibo->pagos[0]->numero_operacion);
        $this->assertSame(Pedido::PAGADO, $recibo->pedido->estado);
        $this->assertCount(0, $recibo->pedido->items, 'Sin productos');

        $this->get(route('cajera.ventas-varios.create'))->assertOk()
            ->assertSee('Regularizaciones de hoy')->assertSee('Cobro de consumo sin pedido, mesa 4')->assertSee('S/ 35.50');
    }

    public function test_no_descuenta_stock(): void
    {
        $producto = Producto::create(['codigo' => 'B1', 'nombre' => 'Gaseosa', 'tipo' => 'directo', 'stock' => 10, 'precio_venta' => 5,
            'categoria_id' => Categoria::create(['nombre' => 'Bebidas'])->id]);

        $this->registrar()->assertSessionHasNoErrors();

        $this->assertSame(10, $producto->fresh()->stock);
    }

    public function test_suma_en_el_total_del_dia(): void
    {
        $pedido = Pedido::create(['origen' => 'caja', 'estado' => Pedido::PAGADO, 'total' => 20]);
        $normal = Recibo::create(['pedido_id' => $pedido->id, 'cajero_id' => $this->cajera->id, 'total' => 20]);
        $normal->pagos()->create(['metodo' => 'efectivo', 'monto' => 20]);

        $this->registrar(['metodo' => 'efectivo'])->assertSessionHasNoErrors();

        $hoy = app(ReporteDiaService::class)->recibos(now());
        $this->assertSame(55.5, (float) $hoy->sum('total'));

        $finanzas = app(FinanzasService::class)->resumen(Periodo::de('dia', now()));
        $this->assertSame(55.5, (float) $finanzas['ingresos']);

        $this->get(route('cajera.dashboard'))->assertOk()->assertSee('55.50');
    }

    public function test_la_nota_y_el_medio_de_pago_son_obligatorios(): void
    {
        $this->registrar(['nota' => ''])->assertSessionHasErrors('nota');
        $this->registrar(['nota' => '  '])->assertSessionHasErrors('nota');
        $this->registrar(['metodo' => ''])->assertSessionHasErrors('metodo');
        $this->registrar(['metodo' => 'tarjeta'])->assertSessionHasErrors('metodo');
        $this->registrar(['monto' => '0'])->assertSessionHasErrors('monto');
        $this->registrar(['monto' => 'abc'])->assertSessionHasErrors('monto');

        $this->assertSame(0, Recibo::count());
        $this->assertSame(0, Pedido::count());
    }

    public function test_las_ventas_ya_registradas_no_cambian(): void
    {
        $pedido = Pedido::create(['origen' => 'caja', 'estado' => Pedido::PAGADO, 'total' => 20]);
        $normal = Recibo::create(['pedido_id' => $pedido->id, 'cajero_id' => $this->cajera->id, 'total' => 20]);

        $this->registrar()->assertSessionHasNoErrors();

        $normal->refresh();
        $this->assertFalse($normal->regularizacion);
        $this->assertNull($normal->nota);
        $this->assertSame(20.0, (float) $normal->total);
    }

    public function test_el_comprobante_dice_regularizacion_venta_varios_nota_y_cajera(): void
    {
        $this->registrar()->assertSessionHasNoErrors();
        $recibo = Recibo::firstOrFail();

        $this->get(route('recibos.show', $recibo->id))->assertOk()
            ->assertSee('REGULARIZACIÓN')->assertSee('Venta varios / sin detalle')
            ->assertSee('Nota: Cobro de consumo sin pedido, mesa 4')->assertSee('Cajera: Nicole')
            ->assertDontSee('Imprimir tickets de cocina');

        $this->get(route('cajera.recibos.index'))->assertOk()
            ->assertSee('Regularización')->assertSee('Cobro de consumo sin pedido, mesa 4')
            ->assertDontSee(route('cajera.pedidos.comanda.ver', $recibo->pedido_id), false);

        $bytes = app(TicketeraService::class)->voucher($recibo->fresh());
        $this->assertStringContainsString('REGULARIZACION', $bytes);
        $this->assertStringContainsString('Venta varios / sin detalle', $bytes);
        $this->assertStringContainsString('Cajera: Nicole', $bytes);
        $this->assertStringContainsString('35.50', $bytes);
    }

    public function test_se_imprime_en_la_ticketera_si_se_pide(): void
    {
        config(['services.ticketera.modo' => 'cola', 'services.ticketera.clave' => 'clave-de-prueba-0123456789']);
        Process::fake();

        $this->registrar(['imprimir' => '1'])->assertSessionHasNoErrors();

        $this->assertSame(1, Impresion::where('recibo_id', Recibo::firstOrFail()->id)->count());
    }

    public function test_solo_caja_la_registra(): void
    {
        $mozo = User::factory()->create(['role_id' => Role::create(['nombre' => 'mozo'])->id]);
        $admin = User::factory()->create(['role_id' => Role::create(['nombre' => 'admin'])->id]);

        $this->actingAs($mozo)->get(route('cajera.ventas-varios.create'))->assertForbidden();
        $this->actingAs($admin)->post(route('cajera.ventas-varios.store'), ['monto' => 5, 'metodo' => 'efectivo', 'nota' => 'prueba'])->assertForbidden();
        $this->assertSame(0, Recibo::count());
    }
}
