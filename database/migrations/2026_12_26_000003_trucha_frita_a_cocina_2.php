<?php

use App\Models\Producto;
use Illuminate\Database\Migrations\Migration;

// La Trucha frita se prepara en la cocina de criollos (Cocina 2), no con los marinos (pedido del dueño, 2026-12-26).
// Así sale en el mismo ticket que los platos criollos. En una base sin el plato no hace nada.
return new class extends Migration
{
    public function up(): void
    {
        Producto::whereRaw('LOWER(nombre) = ?', ['trucha frita'])
            ->where('cocina', '!=', 'cocina_2')
            ->get()
            ->each(fn (Producto $producto) => $producto->update(['cocina' => 'cocina_2']));
    }

    public function down(): void
    {
        Producto::whereRaw('LOWER(nombre) = ?', ['trucha frita'])->update(['cocina' => 'cocina_1']);
    }
};
