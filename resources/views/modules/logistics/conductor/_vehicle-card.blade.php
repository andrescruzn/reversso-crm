{{-- Tarjeta de un vehículo dentro de _vehicle-select. Parámetros: $v (array), $prefix, $checked --}}
<label for="{{ $prefix }}vp_{{ $v['plate'] }}" class="block cursor-pointer">
    <input type="radio" name="vehicle_plate" value="{{ $v['plate'] }}" id="{{ $prefix }}vp_{{ $v['plate'] }}"
           class="peer sr-only" required
           data-km="{{ $v['last_km'] }}" data-at="{{ $v['last_at'] }}"
           @checked($checked)>
    <span class="flex items-center gap-3 p-3 rounded-2xl border-2 border-gray-100 bg-gray-50 transition-all
                 peer-checked:border-reversso peer-checked:bg-orange-50 peer-focus-visible:ring-2 peer-focus-visible:ring-reversso">
        {{-- Placa --}}
        <span class="shrink-0 bg-yellow-300 text-gray-900 font-black text-sm tracking-widest px-2.5 py-1 rounded-md border-2 border-gray-900">
            {{ $v['plate'] }}
        </span>

        {{-- Tipo y descripción --}}
        <span class="flex-1 min-w-0">
            <span class="flex items-center gap-1.5 text-xs font-black uppercase tracking-wider text-gray-700">
                @include('modules.logistics.vehicles._type-icon', ['type' => $v['type'], 'class' => 'w-4 h-4 shrink-0'])
                {{ $v['type_label'] }}
                @if(!empty($v['owner_label']))
                    <span class="ml-1 px-2 py-0.5 rounded-full text-[9px] tracking-wider {{ ($v['ownership'] ?? '') === 'empresa' ? 'bg-reversso text-white' : 'bg-gray-200 text-gray-600' }}">
                        {{ $v['owner_label'] }}
                    </span>
                @endif
            </span>
            @if($v['description'])
                <span class="block text-[11px] font-bold text-gray-500 truncate">{{ $v['description'] }}</span>
            @endif
        </span>

        {{-- Último km --}}
        @if($v['last_km'] !== null)
            <span class="shrink-0 text-right">
                <span class="block text-sm font-black text-gray-900">{{ number_format((int) $v['last_km'], 0, ',', '.') }}</span>
                <span class="block text-[9px] font-black uppercase tracking-wider text-gray-400">último km</span>
            </span>
        @endif
    </span>
</label>
