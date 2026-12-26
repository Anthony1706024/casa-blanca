<?php

use App\Models\Producto;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Reparto de cocinas rectificado por el dueño (2026-12-26): en Cocina 1 (marinos) solo van estos platos
// y porciones; toda otra comida pasa a Cocina 2 (criollos). Bebidas y cobros sin cocina no se tocan.
// Idempotente; en una base sin productos no hace nada.
return new class extends Migration
{
    private const COCINA_1 = [
        // Platos marinos
        'Arroz con mariscos', 'Fuente de arroz con mariscos',
        'Brocheta de camarón', 'Brocheta de pollo', 'Brocheta hawaiana', 'Brocheta mixta',
        'Camarones en salsa de piña', 'Fuente de camarones en salsa de piña',
        'Camarón al ajo', 'Fuente de camarón al ajo',
        'Ceviche de camarón', 'Fuente de ceviche de camarón',
        'Ceviche de pescado', 'Fuente de ceviche de pescado',
        'Ceviche de trucha', 'Fuente de ceviche de trucha',
        'Ceviche mixto', 'Fuente de ceviche mixto',
        'Chicharrón de camarón', 'Fuente de chicharrón de camarón',
        'Chicharrón de pescado', 'Fuente de chicharrón de pescado',
        'Chupe de camarón', 'Fuente de chupe de camarón',
        'Picante de camarón', 'Fuente de picante de camarón',
        'Tallarines verdes con camarones', 'Fuente de tallarines verdes con camarones',
        'Tortilla de camarón', 'Fuente de tortilla de camarón',
        'Leche de Tigre Afrodisíaca', 'Leche de Tigre Clásica', 'Leche de Tigre Mixta',
        'Spaghetti en salsa de mariscos',
        'Trilogía de camarones',
        // Porciones
        'Choclo', 'Huevo frito', 'Papa frita', 'Camote', 'Ensalada criolla',
    ];

    public function up(): void
    {
        $nombres = array_map('mb_strtolower', self::COCINA_1);

        DB::transaction(function () use ($nombres) {
            Producto::whereIn('cocina', ['cocina_1', 'cocina_2'])->get()->each(function (Producto $producto) use ($nombres) {
                $cocina = in_array(mb_strtolower(trim($producto->nombre)), $nombres, true) ? 'cocina_1' : 'cocina_2';
                if ($producto->cocina !== $cocina) {
                    $producto->update(['cocina' => $cocina]);
                }
            });
        });
    }

    public function down(): void
    {
        // Sin vuelta atrás: el reparto anterior estaba mal
    }
};
