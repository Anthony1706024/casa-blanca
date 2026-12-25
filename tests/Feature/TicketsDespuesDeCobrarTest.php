<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Impresion;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Recibo;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class TicketsDespuesDeCobrarTest extends TestCase
{
    use RefreshDatabase;

    private User $cajera;

    private Pedido $pedido;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.ticketera.modo' => 'cola', 'services.ticketera.clave' => 'clave-de-prueba-0123456789']);
        Process::fake();

        $this->cajera = User::factory()->create(['role_id' => Role::create(['nombre' => 'cajera'])->id]);
        $ceviche = Producto::create(['codigo' => 'M1', 'nombre' => 'Ceviche mixto', 'tipo' => 'directo', 'cocina' => 'cocina_1',
            'categoria_id' => Categoria::create(['nombre' => 'Carta'])->id, 'stock' => 20, 'precio_venta' => 50]);

        $this->actingAs($this->cajera)->post(route('cajera.pedidos.store'), ['mesa' => '7', 'items' => [$ceviche->id => 1]])
            ->assertSessionHasNoErrors();
        $this->pedido = Pedido::firstOrFail();
    }

    private function cobrar()
    {
        return $this->post(route('cajera.pedidos.cobrar', $this->pedido->id), ['pagos' => [['metodo' => 'efectivo', 'monto' => 50]]])
            ->assertSessionHasNoErrors();
    }

    public function test_despues_de_cobrar_hay_boton_de_tickets_de_cocina(): void
    {
        $this->cobrar();
        $ver = route('cajera.pedidos.comanda.ver', $this->pedido->id);

        $this->withSession(['recibo_id' => Recibo::firstOrFail()->id])->get(route('cajera.pedidos.index'))
            ->assertSee('Imprimir tickets de cocina')->assertSee($ver, false);

        $this->get(route('cajera.recibos.index'))->assertOk()->assertSee($ver, false);
        $this->get(route('recibos.show', Recibo::firstOrFail()->id))->assertOk()->assertSee('Imprimir tickets de cocina')->assertSee($ver, false);
    }

    public function test_un_pedido_cobrado_imprime_sus_tickets_de_cocina(): void
    {
        $this->cobrar();
        $antes = Impresion::where('tipo', Impresion::COMANDA)->count();

        $this->get(route('cajera.pedidos.comanda.ver', $this->pedido->id))->assertOk()->assertSee('Ceviche mixto');

        // Lo que no salió a cocina se imprime; si ya salió, se reimprime todo
        $this->post(route('cajera.pedidos.comanda', $this->pedido->id))->assertRedirect(route('cajera.pedidos.comanda.ver', $this->pedido->id));
        $this->post(route('cajera.pedidos.comanda', $this->pedido->id), ['todo' => 1]);

        $this->assertSame($antes + 2, Impresion::where('tipo', Impresion::COMANDA)->count());
    }

    public function test_el_administrador_no_ve_el_boton_porque_los_tickets_son_de_caja(): void
    {
        $this->cobrar();
        $admin = User::factory()->create(['role_id' => Role::create(['nombre' => 'admin'])->id]);

        $this->actingAs($admin)->get(route('admin.ventas.index'))->assertOk()
            ->assertDontSee(route('cajera.pedidos.comanda.ver', $this->pedido->id), false);
    }
}
