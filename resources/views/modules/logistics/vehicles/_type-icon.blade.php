{{-- Ícono de carro o moto. Parámetros: $type ('carro'|'moto'), $class (opcional) --}}
@if($type === 'moto')
    <svg class="{{ $class ?? 'w-5 h-5' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
        <circle cx="5.5" cy="17" r="3"/><circle cx="18.5" cy="17" r="3"/>
        <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 17h5l3-6h-4l-2-3H8M15 6h3l1 3"/>
    </svg>
@else
    <svg class="{{ $class ?? 'w-5 h-5' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M3 13l2-5a2 2 0 012-1h10a2 2 0 012 1l2 5v4a1 1 0 01-1 1h-1M3 13v4a1 1 0 001 1h1m-2-5h18"/>
        <circle cx="7.5" cy="17.5" r="1.5"/><circle cx="16.5" cy="17.5" r="1.5"/>
    </svg>
@endif
