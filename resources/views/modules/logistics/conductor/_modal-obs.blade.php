{{-- MODAL VER OBSERVACIONES --}}
<div id="modal-view-obs" class="hidden fixed inset-0 z-[110] flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-black/80 backdrop-blur-sm" onclick="closeObservationsModal()"></div>

    <div class="relative bg-white w-full max-w-md rounded-[40px] p-10 shadow-2xl">
        <h3 class="text-2xl font-black text-gray-900 mb-6 uppercase italic text-center tracking-tighter">
            Observaciones
        </h3>

        <div class="bg-gray-50 rounded-2xl p-5 text-sm font-bold text-gray-700 whitespace-pre-wrap" id="obs_content"></div>

        <button type="button" class="mt-8 w-full bg-gray-900 text-white font-black py-5 rounded-2xl uppercase text-xs tracking-widest shadow-xl transition-all" onclick="closeObservationsModal()">
            Cerrar
        </button>
    </div>
</div>

