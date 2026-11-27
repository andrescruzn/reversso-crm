{{--
    Selector de vehículo del catálogo como tarjetas tocables (no una lista
    desplegable nativa: en macOS/iOS se ve con el azul del sistema).
    Cada tarjeta: placa estilo placa colombiana, tipo, descripción y último km.
    Parámetros:
      $prefix      prefijo de ids ('', 'mt_', 'et_')
      $autofill    true → al elegir el carro se llena el km inicial con su último km
      $returnModal modal al que se vuelve después de "Agregar vehículo" (null = sin botón)
--}}
<fieldset
    id="{{ $prefix }}vehicle_plate"
    data-vehicle-picker
    data-prefix="{{ $prefix }}"
    data-km-target="{{ $prefix }}start_odometer"
    data-hint-target="{{ $prefix }}vehicle_hint"
    data-autofill="{{ $autofill ? '1' : '0' }}"
>
    <div class="flex items-center justify-between mb-2 ml-2">
        <legend class="block text-[10px] font-black text-gray-400 uppercase tracking-widest">Vehículo</legend>
        @if($returnModal)
            <button type="button" onclick="openAddVehicleModal('{{ $returnModal }}')"
                    class="text-[11px] font-black text-reversso uppercase tracking-wider hover:underline">
                + Agregar vehículo
            </button>
        @endif
    </div>

    <div class="space-y-2" data-vehicle-options>
        @forelse($vehicleOptions as $v)
            @include('modules.logistics.conductor._vehicle-card', ['v' => $v, 'prefix' => $prefix, 'checked' => old('vehicle_plate') === $v['plate']])
        @empty
            <p class="p-4 rounded-2xl bg-gray-50 text-xs font-bold text-gray-500 text-center">
                No hay vehículos. Toca "+ Agregar vehículo".
            </p>
        @endforelse
    </div>

    <p id="{{ $prefix }}vehicle_hint" class="hidden mt-2 ml-2 text-[11px] font-bold text-gray-500"></p>
</fieldset>

{{-- Plantilla para la placa de un viaje viejo que ya no está en el catálogo (al editar) --}}
@once
    <template id="vehicle-card-template">
        @include('modules.logistics.conductor._vehicle-card', [
            'v' => ['plate' => '__PLATE__', 'type' => 'carro', 'type_label' => 'Fuera de la lista', 'ownership' => null, 'owner_label' => null, 'description' => null, 'last_km' => null, 'last_at' => null],
            'prefix' => '__PREFIX__', 'checked' => false,
        ])
    </template>
@endonce
