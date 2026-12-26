<?php

use App\Models\Producto;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Segunda cocina opcional: el plato sale también en ese ticket (pedido del dueño, 2026-12-26).
// Tallarines verdes con pollo: el tallarín se hace en Cocina 1 y el pollo en Cocina 2.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->string('cocina_extra', 20)->nullable()->after('cocina');
        });

        Producto::whereRaw('LOWER(nombre) = ?', ['tallarines verdes con pollo'])
            ->get()
            ->each(fn (Producto $producto) => $producto->update(['cocina' => 'cocina_1', 'cocina_extra' => 'cocina_2']));
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn('cocina_extra');
        });
    }
};
