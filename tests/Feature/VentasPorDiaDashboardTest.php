<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Recibo;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class VentasPorDiaDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_admin_ve_el_total_de_cada_dia_y_caja_no_entra(): void
    {
        Process::fake();
        $this->travelTo(now()->setDate(2026, 12, 26)->setTime(15, 0));

        $cajera = User::factory()->create(['role_id' => Role::create(['nombre' => 'cajera'])->id]);
        $admin = User::factory()->create(['role_id' => Role::create(['nombre' => 'admin'])->id]);
        $ceviche = Producto::create(['codigo' => 'M1', 'nombre' => 'Ceviche mixto', 'tipo' => 'directo', 'cocina' => 'cocina_1',
            'categoria_id' => Categoria::create(['nombre' => 'Carta'])->id, 'stock' => 20, 'precio_venta' => 50]);

        foreach ([1, 2, 3] as $cantidad) {
            $this->actingAs($cajera)->post(route('cajera.pedidos.store'), ['mesa' => (string) $cantidad, 'items' => [$ceviche->id => $cantidad]])
                ->assertSessionHasNoErrors();
            $this->post(route('cajera.pedidos.cobrar', Pedido::latest('id')->first()->id), ['pagos' => [['metodo' => 'efectivo', 'monto' => 50 * $cantidad]]])
                ->assertSessionHasNoErrors();
        }

        // Los dos primeros recibos son del 25 (S/ 150), el último de hoy (S/ 150)
        Recibo::orderBy('id')->take(2)->get()->each(fn ($recibo) => $recibo->forceFill(['created_at' => now()->setDate(2026, 12, 25)->setTime(20, 0)])->save());

        $this->actingAs($cajera)->get(route('admin.dashboard'))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Ventas por día')
            ->assertSeeInOrder(['26/12/2026', '(hoy)', 'S/ 150.00', '25/12/2026', 'S/ 150.00'])
            ->assertSee('viernes')
            ->assertSee('S/ 300.00')
            ->assertSee('fecha=2026-12-25', false);
    }
}
