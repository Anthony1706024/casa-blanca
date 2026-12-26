<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// "Venta varios / sin detalle": cobro de monto libre que caja registra como regularización.
// Los recibos ya emitidos quedan como estaban (regularizacion = false, sin nota).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recibos', function (Blueprint $table) {
            $table->boolean('regularizacion')->default(false)->after('total');
            $table->string('nota', 255)->nullable()->after('regularizacion');
        });
    }

    public function down(): void
    {
        Schema::table('recibos', function (Blueprint $table) {
            $table->dropColumn(['regularizacion', 'nota']);
        });
    }
};
