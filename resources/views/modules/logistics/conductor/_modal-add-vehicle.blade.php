{{-- ========================================================= --}}
{{-- MODAL AGREGAR VEHÍCULO (el carro no está en la lista)      --}}
{{-- ========================================================= --}}
<div id="modal-add-vehicle" class="hidden fixed inset-0 z-[110] flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-black/80 backdrop-blur-sm" onclick="closeAddVehicleModal()"></div>

    <div class="relative bg-white w-full max-w-md rounded-[40px] p-8 md:p-10 shadow-2xl">
        <h3 class="text-2xl font-black text-gray-900 mb-2 uppercase italic text-center tracking-tighter">Agregar vehículo</h3>
        <p class="text-center text-xs font-bold text-gray-500 mb-6">
            Desde ahora aparecerá en la lista para todos los viajes.
        </p>

        @if($errors->hasBag('addVehicle') && $errors->addVehicle->any())
            <div class="mb-4 p-4 bg-red-50 text-red-700 text-[11px] font-black rounded-xl">
                @foreach($errors->addVehicle->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('vehicles.store') }}" method="POST" class="space-y-5" autocomplete="off">
            @csrf
            <input type="hidden" name="return_modal" id="av_return_modal" value="{{ old('return_modal', 'modal-start-trip') }}">

            @include('modules.logistics.vehicles._segmented-picker', ['name' => 'type', 'legend' => 'Tipo', 'options' => \App\Modules\Logistics\Fleet\Infrastructure\Models\Vehicle::TYPES, 'prefix' => 'av_', 'selected' => 'carro', 'icons' => true])

            @include('modules.logistics.vehicles._segmented-picker', ['name' => 'ownership', 'legend' => 'De quién es', 'options' => \App\Modules\Logistics\Fleet\Infrastructure\Models\Vehicle::OWNERSHIPS, 'prefix' => 'av_', 'selected' => 'empresa'])

            <div>
                <label for="av_plate" class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Placa</label>
                <input type="text" name="plate" id="av_plate" value="{{ old('plate') }}" required maxlength="10"
                       class="w-full bg-gray-50 border-none rounded-2xl p-4 text-base font-bold focus:ring-2 focus:ring-reversso outline-none uppercase"
                       placeholder="ABC123">
            </div>

            <div>
                <label for="av_initial_odometer" class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Kilometraje actual (tablero)</label>
                <input type="number" name="initial_odometer" id="av_initial_odometer" value="{{ old('initial_odometer') }}" required min="0" inputmode="numeric"
                       class="w-full bg-gray-50 border-none rounded-2xl p-4 text-base font-bold focus:ring-2 focus:ring-reversso outline-none"
                       placeholder="00000">
            </div>

            <div>
                <label for="av_description" class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Descripción (opcional)</label>
                <input type="text" name="description" id="av_description" value="{{ old('description') }}" maxlength="100"
                       class="w-full bg-gray-50 border-none rounded-2xl p-4 text-base font-bold focus:ring-2 focus:ring-reversso outline-none"
                       placeholder="Ej. Duster blanca, moto de Juan">
            </div>

            <div class="flex gap-3">
                <button type="button" onclick="closeAddVehicleModal()"
                        class="flex-1 bg-gray-100 text-gray-700 font-black py-4 rounded-2xl uppercase text-xs tracking-widest">
                    Cancelar
                </button>
                <button type="submit"
                        class="flex-1 bg-reversso text-white font-black py-4 rounded-2xl uppercase text-xs tracking-widest shadow-xl">
                    Guardar
                </button>
            </div>
        </form>
    </div>
</div>
