<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de ventas {{ $fecha->format('d/m/Y') }} | Casa Blanca</title>

    @use('App\Services\ReporteDiaService')
    @php
        $ancho58 = $ancho === '58';
        $volver = auth()->user()->isAdmin() ? route('admin.ventas.index') : route('cajera.recibos.index');
        $conAncho = fn ($valor) => route('recibos.reporte', ['fecha' => $fecha->toDateString(), 'ancho' => $valor]);
    @endphp

    {{-- Sin estilos externos: se imprime igual sin internet --}}
    <style>
        @page { size: {{ $ancho }}mm auto; margin: 0; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #e5e7eb; font-family: Arial, Helvetica, sans-serif; color: #000; }

        .acciones { max-width: 420px; margin: 16px auto; padding: 0 16px; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: space-between; font-size: 14px; }
        .acciones a, .acciones button, .acciones input { font: inherit; border: 0; border-radius: 8px; padding: 9px 14px; cursor: pointer; text-decoration: none; }
        .acciones input { background: #fff; color: #111; padding: 7px 10px; }
        .acciones form { display: flex; gap: 8px; }
        .volver { color: #374151; background: transparent; }
        .imprimir { background: #f97316; color: #fff; font-weight: 600; }
        .imprimir:hover { background: #ea580c; }
        .secundario { background: #fff; color: #374151; }
        .papel { color: #374151; background: #fff; }
        .papel.activo { background: #1f2937; color: #fff; }
        .aviso { max-width: 388px; margin: 0 auto 12px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; border-radius: 8px; padding: 10px 14px; font-size: 14px; }
        .aviso.error { background: #fef2f2; border-color: #fecaca; color: #991b1b; }

        /* 80 mm de papel imprimen ~72 mm; 58 mm imprimen ~48 mm */
        .ticket { width: {{ $ancho58 ? '48mm' : '72mm' }}; margin: 0 auto 24px; background: #fff; padding: 5mm {{ $ancho58 ? '2mm' : '3mm' }};
                  font-family: 'Lucida Console', 'Courier New', monospace; font-size: {{ $ancho58 ? '9.5px' : '11px' }}; line-height: 1.4; box-shadow: 0 2px 10px rgba(0, 0, 0, .15); }
        .centro { text-align: center; }
        .grande { font-size: 1.9em; line-height: 1.15; }
        .medio { font-size: 1.4em; }
        .linea, .doble { overflow: hidden; white-space: nowrap; line-height: 1; margin: 5px 0; }
        .linea::before { content: '----------------------------------------------------------------------------------------'; }
        .doble::before { content: '========================================================================================'; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th { text-align: left; font-weight: normal; }
        td { padding-top: 2px; white-space: nowrap; overflow: hidden; }
        .monto { text-align: right; width: {{ $ancho58 ? '7.5em' : '8em' }}; }
        .fila { display: flex; justify-content: space-between; }

        @media print {
            body { background: #fff; }
            .acciones, .aviso { display: none !important; }
            .ticket { margin: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="acciones">
        <a href="{{ $volver }}" class="volver" data-volver>← Volver</a>
        <button type="button" class="secundario" data-cerrar hidden onclick="window.close()">✕ Cerrar</button>
        <form method="GET" action="{{ route('recibos.reporte') }}">
            <input type="date" name="fecha" value="{{ $fecha->toDateString() }}" aria-label="Fecha del reporte" onchange="this.form.submit()">
            <input type="hidden" name="ancho" value="{{ $ancho }}">
        </form>
        <span>
            <a href="{{ $conAncho('80') }}" class="papel {{ $ancho === '80' ? 'activo' : '' }}">80 mm</a>
            <a href="{{ $conAncho('58') }}" class="papel {{ $ancho58 ? 'activo' : '' }}">58 mm</a>
        </span>
        @if($ticketera)
            <form method="POST" action="{{ route('recibos.reporte.imprimir') }}">
                @csrf
                <input type="hidden" name="fecha" value="{{ $fecha->toDateString() }}">
                <button type="submit" class="imprimir">Imprimir en ticketera</button>
            </form>
        @endif
        <button type="button" class="{{ $ticketera ? 'secundario' : 'imprimir' }}" onclick="window.print()">Imprimir{{ $ticketera ? ' en otra impresora' : '' }}</button>
    </div>
    <script>
        if (window.opener) {
            document.querySelector('[data-volver]').hidden = true;
            document.querySelector('[data-cerrar]').hidden = false;
        }
    </script>

    @if(session('impreso'))<div class="aviso">{{ session('impreso') }}</div>@endif
    @if(session('error'))<div class="aviso error">{{ session('error') }}</div>@endif

    <div class="ticket">
        <div class="centro">
            <div class="grande">REPORTE<br>CASA BLANCA</div>
            <div class="doble"></div>
            <div>VENTAS DEL DÍA</div>
            <div class="grande">{{ mb_strtoupper(ReporteDiaService::dia($fecha)) }}</div>
            <div>{{ $fecha->format('d/m/Y') }}</div>
            <div>{{ ReporteDiaService::fechaLarga($fecha) }}</div>
        </div>
        <div class="linea"></div>

        <table>
            <thead>
                <tr>
                    <th style="width: {{ $ancho58 ? '6.5em' : '6em' }};">Recibo</th>
                    @unless($ancho58)<th style="width: 6.5em;">Fecha</th>@endunless
                    <th>Hora</th>
                    <th class="monto">Monto</th>
                </tr>
                <tr><td colspan="{{ $ancho58 ? 3 : 4 }}" style="padding: 0;"><div class="linea"></div></td></tr>
            </thead>
            <tbody>
                @forelse($recibos as $recibo)
                    <tr>
                        <td>{{ $recibo->numero }}</td>
                        @unless($ancho58)<td>{{ $recibo->created_at->format('d/m/Y') }}</td>@endunless
                        <td>{{ $ancho58 ? $recibo->created_at->format('H:i') : ReporteDiaService::hora($recibo->created_at) }}</td>
                        <td class="monto">S/ {{ number_format($recibo->total, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $ancho58 ? 3 : 4 }}">No hay recibos este día.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="doble"></div>
        <div class="fila"><span>Recibos emitidos:</span><span>{{ $recibos->count() }}</span></div>
        <div class="centro" style="margin-top: 4px;">
            <div>TOTAL DEL DÍA</div>
            <div class="grande">S/ {{ number_format($recibos->sum('total'), 2) }}</div>
        </div>
        <div class="doble"></div>
        <div>Impreso: {{ now()->format('d/m/Y') }} {{ ReporteDiaService::hora(now()) }}</div>
    </div>
</body>
</html>
