{{-- ========================================================= --}}
{{-- MODAL NUEVO REGISTRO --}}
{{-- ========================================================= --}}
<div id="modal-start-trip" class="hidden fixed inset-0 z-[100] flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-black/80 backdrop-blur-sm" onclick="toggleGlobalModal('modal-start-trip')"></div>

    <div class="relative bg-white w-full max-w-md rounded-[40px] p-10 shadow-2xl">
        <h3 class="text-2xl font-black text-gray-900 mb-6 uppercase italic text-center tracking-tighter">Nuevo Registro</h3>

        {{-- ✅ ERRORES SOLO DEL MODAL START --}}
        @if($errors->hasBag('startTrip') && $errors->startTrip->any())
            <div class="mb-4 p-4 bg-red-50 text-red-700 text-[10px] font-black uppercase rounded-xl">
                @foreach($errors->startTrip->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('logistics.start') }}" method="POST" class="space-y-6" autocomplete="off">
            @csrf
            <div>
                <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Vehículo (Placa)</label>
                <div class="relative combobox-wrapper">
                    <input
                        type="text"
                        name="vehicle_plate"
                        id="vehicle_plate"
                        value="{{ old('vehicle_plate') }}"
                        required
                        autocomplete="off"
                        class="w-full bg-gray-50 border-none rounded-2xl p-4 text-sm font-bold focus:ring-2 focus:ring-reversso outline-none uppercase"
                        placeholder="ABC-123"
                    >
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Punto de Origen</label>
                <div class="relative combobox-wrapper">
                    <input
                        type="text"
                        name="origin"
                        id="origin"
                        value="{{ old('origin') }}"
                        required
                        autocomplete="off"
                        class="w-full bg-gray-50 border-none rounded-2xl p-4 text-sm font-bold focus:ring-2 focus:ring-reversso outline-none"
                        placeholder="¿Dónde inicias?"
                    >
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Km Inicial</label>
                <input
                    type="number"
                    name="start_odometer"
                    value="{{ old('start_odometer') }}"
                    required
                    min="0"
                    class="w-full bg-gray-50 border-none rounded-2xl p-4 text-sm font-bold focus:ring-2 focus:ring-reversso outline-none"
                    placeholder="00000"
                >
            </div>

            <button type="submit" class="w-full bg-reversso text-white font-black py-5 rounded-2xl uppercase text-xs tracking-widest shadow-xl transition-all">
                Iniciar Viaje
            </button>
        </form>
    </div>
</div>

