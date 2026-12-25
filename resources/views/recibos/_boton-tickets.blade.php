{{-- Tickets de cocina de un pedido (también ya cobrado): abre la vista del ticket en otra ventana, desde donde
     se imprime lo que falte o se reimprime todo. Solo caja (las rutas de comanda son de cajera).
     $pedidoId; opcional $texto y $clase. --}}
@if(auth()->user()?->isCajera())
    <a href="{{ route('cajera.pedidos.comanda.ver', $pedidoId) }}" target="ticket-pedido-{{ $pedidoId }}"
       onclick="window.open(this.href, this.target, 'width=480,height=860'); return false;"
       title="Imprimir tickets de cocina" aria-label="Imprimir tickets de cocina del pedido"
       class="{{ $clase ?? 'inline-block text-gray-800 bg-gray-100 hover:bg-gray-200 px-2 py-1 rounded' }}">
        <i class="fas fa-utensils"></i>@isset($texto) {{ $texto }}@endisset
    </a>
@endif
