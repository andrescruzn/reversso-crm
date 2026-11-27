{{-- ========================================================= --}}
{{-- MODAL EDITAR VIAJE --}}
{{-- ========================================================= --}}
<div id="modal-edit-trip" class="hidden fixed inset-0 z-[100] flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-black/80 backdrop-blur-sm" onclick="toggleGlobalModal('modal-edit-trip')"></div>

    <div class="relative bg-white w-full max-w-lg rounded-[40px] p-10 shadow-2xl max-h-[90vh] overflow-y-auto">
        <button onclick="toggleGlobalModal('modal-edit-trip')" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </button>

        <h3 class="text-2xl font-black text-gray-900 mb-6 uppercase italic text-center tracking-tighter">Editar Viaje</h3>
        <p class="text-xs text-gray-400 -mt-4 mb-6 text-center">Al guardar, el viaje vuelve a quedar pendiente de aprobación.</p>

        @if($errors->hasBag('editTrip') && $errors->editTrip->any())
            <div class="mb-4 p-4 bg-red-50 text-red-700 text-[10px] font-black uppercase rounded-xl">
                @foreach($errors->editTrip->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form id="form-edit-trip" action="" method="POST" class="space-y-5" autocomplete="off">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Vehículo (Placa)</label>
                <div class="relative combobox-wrapper">
                    <input
                        type="text"
                        name="vehicle_plate"
                        id="et_vehicle_plate"
                        required
                        autocomplete="off"
                        class="w-full bg-gray-50 border-none rounded-2xl p-4 text-sm font-bold focus:ring-2 focus:ring-reversso outline-none uppercase"
                        placeholder="ABC-123"
                    >
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Fecha y hora de inicio</label>
                <input
                    type="datetime-local"
                    name="start_time"
                    id="et_start_time"
                    required
                    class="w-full bg-gray-50 border-none rounded-2xl p-4 text-sm font-bold focus:ring-2 focus:ring-reversso outline-none"
                >
            </div>

            <div>
                <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Fecha y hora de fin</label>
                <input
                    type="datetime-local"
                    name="end_time"
                    id="et_end_time"
                    required
                    class="w-full bg-gray-50 border-none rounded-2xl p-4 text-sm font-bold focus:ring-2 focus:ring-reversso outline-none"
                >
            </div>

            <div>
                <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Origen</label>
                <div class="relative combobox-wrapper">
                    <input
                        type="text"
                        name="origin"
                        id="et_origin"
                        required
                        autocomplete="off"
                        class="w-full bg-gray-50 border-none rounded-2xl p-4 text-sm font-bold focus:ring-2 focus:ring-reversso outline-none"
                        placeholder="¿Dónde iniciaste?"
                    >
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Destino</label>
                <div class="relative combobox-wrapper">
                    <input
                        type="text"
                        name="destination"
                        id="et_destination"
                        required
                        autocomplete="off"
                        class="w-full bg-gray-50 border-none rounded-2xl p-4 text-sm font-bold focus:ring-2 focus:ring-reversso outline-none"
                        placeholder="¿A dónde llegaste?"
                    >
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Km Inicial</label>
                    <input
                        type="number"
                        name="start_odometer"
                    id="et_start_odometer"
                        required
                        min="0"
                        class="w-full bg-gray-50 border-none rounded-2xl p-4 text-sm font-bold focus:ring-2 focus:ring-reversso outline-none"
                        placeholder="00000"
                    >
                </div>
                <div>
                    <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Km Final</label>
                    <input
                        type="number"
                        name="end_odometer"
                    id="et_end_odometer"
                        required
                        min="0"
                        class="w-full bg-gray-50 border-none rounded-2xl p-4 text-sm font-bold focus:ring-2 focus:ring-reversso outline-none"
                        placeholder="00000"
                    >
                </div>
            </div>

            <div class="p-4 bg-gray-50 rounded-2xl border border-gray-100 hover:border-orange-200 transition-colors cursor-pointer group"
                 onclick="document.getElementById('et_is_holiday').click()">
                <div class="flex items-center justify-between">
                    <label for="et_is_holiday" class="text-xs font-black text-gray-700 uppercase italic cursor-pointer group-hover:text-reversso transition-colors">
                        ¿Es día Festivo?
                    </label>
                    <div class="relative flex items-center">
                        <input type="checkbox" name="is_holiday" value="1" id="et_is_holiday"
                               class="peer h-5 w-5 cursor-pointer appearance-none rounded-md border border-gray-300 transition-all checked:border-orange-500 checked:bg-orange-500">
                        <svg class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 w-3.5 h-3.5 text-white opacity-0 peer-checked:opacity-100 pointer-events-none"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Observaciones</label>
                <textarea
                    name="observations"
                    id="et_observations"
                    rows="3"
                    class="w-full bg-gray-50 border-none rounded-2xl p-4 text-sm font-bold focus:ring-2 focus:ring-reversso outline-none resize-none"
                    placeholder="Opcional: novedades del viaje..."
                ></textarea>
            </div>

            <button type="submit" class="w-full bg-gray-900 hover:bg-black text-white font-black py-5 rounded-2xl uppercase text-xs tracking-widest shadow-xl transition-all">
                Guardar Cambios
            </button>
        </form>
    </div>
</div>

