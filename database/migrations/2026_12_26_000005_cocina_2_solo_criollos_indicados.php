<?php

use App\Models\Producto;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Reparto final de cocinas (dueño, 2026-12-26): en Cocina 2 (criollos) solo van estos platos y porciones;
// toda otra comida va a Cocina 1 (marinos, incluidos Lomo saltado, Bistec a lo pobre, Chicharrón de pollo,
// Fetuccini y los tallarines, además de Camote y Ensalada criolla). Bebidas y cobros sin cocina no se tocan.
// Idempotente; en una base sin productos no hace nada.
return new class extends Migration
{
    private const COCINA_2 = [
        // Platos criollos
        'Arroz con pato', 'Pato guisado',
        'Cabrito a la norteña',
        'Cecina de cerdo', 'Cecina de res', 'Cecina mixta',
        'Chicharrón de cuy', 'Cuy frito', 'Cuy guisado',
        'Chuleta de cerdo', 'Frito de chancho',
        'Jamón otuzcano',
        'Pollo a la plancha', 'Pollo saltado',
        'Ronda Casa Blanca',
        'Trucha frita', 'Tilapia frita',
        // Porciones
        'Arroz blanco', 'Arroz de trigo', 'Frejol', 'Papa sancochada', 'Yuca frita', 'Yuca sancochada',
    ];

    public function up(): void
    {
        $nombres = array_map('mb_strtolower', self::COCINA_2);

        DB::transaction(function () use ($nombres) {
            Producto::whereIn('cocina', ['cocina_1', 'cocina_2'])->get()->each(function (Producto $producto) use ($nombres) {
                $cocina = in_array(mb_strtolower(trim($producto->nombre)), $nombres, true) ? 'cocina_2' : 'cocina_1';
                if ($producto->cocina !== $cocina) {
                    $producto->update(['cocina' => $cocina]);
                }
            });
        });
    }

    public function down(): void
    {
        // Sin vuelta atrás: es el reparto que pidió el dueño
    }
};
