{{-- Reporte de ventas del día para imprimir (solo montos y total). Se abre en otra ventana, esta lista no se pierde. --}}
<form method="GET" action="{{ route('recibos.reporte') }}" target="reporte-dia"
      onsubmit="window.open('', this.target, 'width=480,height=860');"
      class="bg-white rounded-lg p-4 md:p-6 border border-gray-200 shadow-sm mb-6 flex flex-col sm:flex-row gap-4 sm:items-end">
    <div class="flex-1">
        <label class="etiqueta">Reporte de ventas del día <span class="text-gray-400 font-normal">solo montos y total, sin platos</span></label>
        <input type="date" name="fecha" value="{{ $fecha }}" class="campo" required>
    </div>
    <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white px-6 py-2.5 rounded-lg font-semibold transition text-sm">
        <i class="fas fa-print mr-2"></i> Imprimir reporte del día
    </button>
</form>
