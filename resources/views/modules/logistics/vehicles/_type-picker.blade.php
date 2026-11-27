{{--
    Selector Carro / Moto con dos botones grandes (cómodo en celular).
    Parámetros: $prefix (prefijo de ids), $selected (valor marcado, por defecto 'carro')
--}}
@php($selected = old('type', $selected ?? 'carro'))
<fieldset>
    <legend class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Tipo</legend>
    <div class="grid grid-cols-2 gap-3">
        @foreach(\App\Modules\Logistics\Fleet\Infrastructure\Models\Vehicle::TYPES as $value => $text)
            <label for="{{ $prefix }}type_{{ $value }}" class="cursor-pointer">
                <input type="radio" name="type" value="{{ $value }}" id="{{ $prefix }}type_{{ $value }}"
                       class="peer sr-only" @checked($selected === $value) required>
                <span class="flex items-center justify-center gap-2 py-4 rounded-2xl bg-gray-50 border-2 border-transparent text-sm font-black uppercase tracking-wider text-gray-500
                             peer-checked:border-reversso peer-checked:bg-orange-50 peer-checked:text-reversso peer-focus-visible:ring-2 peer-focus-visible:ring-reversso transition-all">
                    @if($value === 'moto')
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="5.5" cy="17" r="3"/><circle cx="18.5" cy="17" r="3"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 17h5l3-6h-4l-2-3H8M15 6h3l1 3"/>
                        </svg>
                    @else
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13l2-5a2 2 0 012-1h10a2 2 0 012 1l2 5v4a1 1 0 01-1 1h-1M3 13v4a1 1 0 001 1h1m-2-5h18"/>
                            <circle cx="7.5" cy="17.5" r="1.5"/><circle cx="16.5" cy="17.5" r="1.5"/>
                        </svg>
                    @endif
                    {{ $text }}
                </span>
            </label>
        @endforeach
    </div>
</fieldset>
