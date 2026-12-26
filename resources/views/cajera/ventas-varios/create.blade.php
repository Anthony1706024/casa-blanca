@extends('layouts.panel', ['nav' => 'cajera.nav'])

@section('titulo', 'Venta varios / sin detalle')
@section('icono', 'fa-hand-holding-usd')
@section('subtitulo', 'Cobros de monto libre que no pasaron por un pedido. Quedan como regularización.')

@section('contenido')
    @if(session('recibo_id'))
        <div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-6 flex flex-wrap items-center gap-3">
            <a href="{{ route('recibos.show', session('recibo_id')) }}" target="recibo-{{ session('recibo_id') }}"
               onclick="window.open(this.href, this.target, 'width=480,height=860'); return false;"
               class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm font-semibold">
                <i class="fas fa-receipt mr-1"></i> Abrir comprobante
            </a>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <form method="POST" action="{{ route('cajera.ventas-varios.store') }}"
              class="bg-white rounded-lg p-4 md:p-6 border border-gray-200 shadow-sm space-y-4"
              onsubmit="return confirm('¿Registrar esta venta varios como regularización? Suma en el total del día y no descuenta stock.')">
            @csrf

            <div class="bg-amber-50 border border-amber-200 text-amber-800 rounded-lg p-3 text-sm">
                <i class="fas fa-exclamation-triangle mr-1"></i>
                Úsalo solo para cobros sin detalle de productos. Queda marcado como <strong>regularización</strong>
                con la fecha, la hora y tu nombre. No descuenta stock.
            </div>

            <div>
                <label class="etiqueta" for="monto">Monto (S/)</label>
                <input type="number" name="monto" id="monto" value="{{ old('monto') }}" step="0.01" min="0.01" max="99999" required class="campo" inputmode="decimal">
            </div>

            <div>
                <span class="etiqueta">Medio de pago</span>
                <div class="flex gap-3">
                    @foreach($metodos as $clave => $nombre)
                        <label class="flex-1 flex items-center gap-2 border border-gray-300 rounded-lg px-3 py-2 cursor-pointer has-[:checked]:border-orange-500 has-[:checked]:bg-orange-50">
                            <input type="radio" name="metodo" value="{{ $clave }}" required @checked(old('metodo') === $clave)>
                            <span>{{ $nombre }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="etiqueta" for="numero_operacion">N.º de operación (opcional, para Yape)</label>
                <input type="text" name="numero_operacion" id="numero_operacion" value="{{ old('numero_operacion') }}" maxlength="50" class="campo">
            </div>

            <div>
                <label class="etiqueta" for="nota">Nota (obligatoria)</label>
                <textarea name="nota" id="nota" rows="3" minlength="3" maxlength="255" required class="campo"
                          placeholder="Qué se vendió o por qué se regulariza">{{ old('nota') }}</textarea>
            </div>

            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="imprimir" value="1" @checked(old('imprimir', true))>
                Imprimir el comprobante en la ticketera
            </label>

            <button type="submit" class="w-full bg-orange-500 hover:bg-orange-600 text-white px-6 py-3 rounded-lg font-semibold transition">
                <i class="fas fa-check mr-2"></i> Registrar venta varios
            </button>
        </form>

        <div class="bg-white rounded-lg p-4 md:p-6 border border-gray-200 shadow-sm">
            <h2 class="font-bold text-black mb-4">Regularizaciones de hoy</h2>
            @forelse($ultimas as $recibo)
                <div class="border-b border-gray-100 py-2 text-sm">
                    <div class="flex justify-between">
                        <span class="font-mono text-orange-600">{{ $recibo->numero }}</span>
                        <span class="font-semibold">S/ {{ number_format($recibo->total, 2) }}</span>
                    </div>
                    <div class="text-gray-500">
                        {{ $recibo->created_at->format('d/m/Y H:i') }} · {{ $recibo->cajero->name ?? '—' }}
                        · {{ $recibo->pagos->pluck('metodo_nombre')->implode(', ') }}
                    </div>
                    <div class="text-gray-700">{{ $recibo->nota }}</div>
                </div>
            @empty
                <p class="text-gray-400 text-sm">Todavía no hay ventas varios hoy.</p>
            @endforelse
            @if($ultimas->isNotEmpty())
                <div class="flex justify-between pt-3 font-semibold">
                    <span>Total regularizado hoy</span>
                    <span>S/ {{ number_format($ultimas->sum('total'), 2) }}</span>
                </div>
            @endif
        </div>
    </div>
@endsection
