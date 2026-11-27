{{-- ========================================================= --}}
{{-- MODAL FINALIZAR VIAJE --}}
{{-- ========================================================= --}}
<div id="modal-end-trip" class="hidden fixed inset-0 z-[100] flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-black/80 backdrop-blur-sm" onclick="closeEndTripModal()"></div>

    <div class="relative bg-white w-full max-w-md rounded-[40px] p-10 shadow-2xl">
        <h3 class="text-2xl font-black text-gray-900 mb-4 uppercase italic text-center tracking-tighter">Finalizar Viaje</h3>

        {{-- ✅ ERRORES SOLO DEL MODAL END --}}
        @if($errors->hasBag('endTrip') && $errors->endTrip->any())
            <div class="mb-4 p-4 bg-red-50 text-red-700 text-[10px] font-black uppercase rounded-xl">
                @foreach($errors->endTrip->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('logistics.end') }}" method="POST" class="space-y-6" autocomplete="off">
            @csrf
            <input type="hidden" name="tracking_id" id="end_tracking_id" value="{{ old('tracking_id') }}">
            <div>
                <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Km Inicial</label>
                <input
                    type="number"
                    id="start_odometer_display"
                    value=""
                    readonly
                    class="w-full bg-gray-50 border-none rounded-2xl p-4 text-sm font-bold text-gray-500 focus:ring-0 outline-none cursor-not-allowed"
                    placeholder="--"
                >
            </div>
            <div>
                <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Destino Final</label>
                <div class="relative combobox-wrapper">
                    <input type="text" name="destination" id="destination" value="{{ old('destination') }}" required autocomplete="off" class="w-full bg-gray-50 border-none rounded-2xl p-4 text-sm font-bold focus:ring-2 focus:ring-reversso outline-none" placeholder="¿A dónde llegaste?">
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Km Final</label>
                <input type="number" name="end_odometer" value="{{ old('end_odometer') }}" required min="0" class="w-full bg-gray-50 border-none rounded-2xl p-4 text-sm font-bold focus:ring-2 focus:ring-reversso outline-none" placeholder="00000">
            </div>

            <div>
                <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Observaciones</label>
                <textarea
                    name="observations"
                    rows="3"
                    class="w-full bg-gray-50 border-none rounded-2xl p-4 text-sm font-bold focus:ring-2 focus:ring-reversso outline-none resize-none"
                    placeholder="Opcional: novedades del viaje..."
                >{{ old('observations') }}</textarea>
            </div>

            <button type="submit" class="w-full bg-gray-900 text-white font-black py-5 rounded-2xl uppercase text-xs tracking-widest shadow-xl transition-all">
                Cerrar Registro
            </button>
        </form>
    </div>
</div>

