{{--
    Selector de vehículo del catálogo, compartido por los modales de viaje.
    Parámetros:
      $prefix      prefijo de ids ('', 'mt_', 'et_')
      $autofill    true → al elegir el carro se llena el km inicial con su último km
      $returnModal modal al que se vuelve después de "Agregar vehículo" (null = sin botón)
--}}
<div>
    <div class="flex items-center justify-between mb-2 ml-2">
        <label for="{{ $prefix }}vehicle_plate" class="block text-[10px] font-black text-gray-400 uppercase tracking-widest">Vehículo</label>
        @if($returnModal)
            <button type="button" onclick="openAddVehicleModal('{{ $returnModal }}')"
                    class="text-[11px] font-black text-reversso uppercase tracking-wider hover:underline">
                + Agregar vehículo
            </button>
        @endif
    </div>

    <select
        name="vehicle_plate"
        id="{{ $prefix }}vehicle_plate"
        required
        data-vehicle-select
        data-km-target="{{ $prefix }}start_odometer"
        data-hint-target="{{ $prefix }}vehicle_hint"
        data-autofill="{{ $autofill ? '1' : '0' }}"
        class="w-full bg-gray-50 border-none rounded-2xl p-4 text-base font-bold focus:ring-2 focus:ring-reversso outline-none"
    >
        <option value="">Elige el vehículo…</option>
        @foreach($vehicleOptions as $v)
            <option value="{{ $v['plate'] }}"
                    data-km="{{ $v['last_km'] }}"
                    data-at="{{ $v['last_at'] }}"
                    @selected(old('vehicle_plate') === $v['plate'])>
                {{ $v['label'] }}
            </option>
        @endforeach
    </select>

    <p id="{{ $prefix }}vehicle_hint" class="hidden mt-2 ml-2 text-[11px] font-bold text-gray-500"></p>
</div>
