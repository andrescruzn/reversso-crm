{{-- ============================================================ --}}
{{-- MODAL REGISTRAR JORNADA PASADA --}}
{{-- ============================================================ --}}
<div id="modal-manual-attendance" class="hidden fixed inset-0 z-[100] flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-black/80 backdrop-blur-sm" onclick="toggleGlobalModal('modal-manual-attendance')"></div>

    <div class="relative bg-white w-full max-w-md rounded-[40px] p-10 shadow-2xl">
        <button onclick="toggleGlobalModal('modal-manual-attendance')" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>

        <div class="text-center mb-7">
            <div class="w-14 h-14 bg-orange-50 rounded-2xl flex items-center justify-center mx-auto mb-4">
                <svg class="w-7 h-7 text-reversso" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <h3 class="text-2xl font-black text-gray-900 uppercase italic tracking-tighter">Jornada Pasada</h3>
            <p class="text-xs text-gray-400 mt-1">Registra una jornada que no pudiste marcar en el momento.</p>
        </div>

        @if($errors->hasBag('manualAttendance') && $errors->manualAttendance->any())
            <div class="mb-5 p-4 bg-red-50 text-red-700 text-[10px] font-black uppercase rounded-2xl">
                @foreach($errors->manualAttendance->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('attendance.manual') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Fecha y hora de entrada</label>
                <input type="datetime-local" name="check_in" value="{{ session('open_modal') === 'modal-manual-attendance' ? old('check_in') : '' }}" required
                       class="w-full bg-gray-50 border-none rounded-2xl p-4 text-sm font-bold focus:ring-2 focus:ring-reversso outline-none">
            </div>

            <div>
                <label class="block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest">Fecha y hora de salida</label>
                <input type="datetime-local" name="check_out" value="{{ session('open_modal') === 'modal-manual-attendance' ? old('check_out') : '' }}" required
                       class="w-full bg-gray-50 border-none rounded-2xl p-4 text-sm font-bold focus:ring-2 focus:ring-reversso outline-none">
            </div>

            <div class="p-4 bg-gray-50 rounded-2xl border border-gray-100 hover:border-orange-200 transition-colors cursor-pointer group"
                 onclick="document.getElementById('ma_is_holiday').click()">
                <div class="flex items-center justify-between">
                    <label for="ma_is_holiday" class="text-xs font-black text-gray-700 uppercase italic cursor-pointer group-hover:text-reversso transition-colors">
                        ¿Es día Festivo / Dominical?
                    </label>
                    <div class="relative flex items-center">
                        <input type="checkbox" name="is_holiday" value="1" id="ma_is_holiday"
                               {{ session('open_modal') === 'modal-manual-attendance' && old('is_holiday') ? 'checked' : '' }}
                               class="peer h-5 w-5 cursor-pointer appearance-none rounded-md border border-gray-300 transition-all checked:border-orange-500 checked:bg-orange-500">
                        <svg class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 w-3.5 h-3.5 text-white opacity-0 peer-checked:opacity-100 pointer-events-none"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                </div>
            </div>

            <button type="submit"
                    class="w-full bg-gray-900 hover:bg-black text-white font-black py-5 rounded-2xl uppercase text-xs tracking-widest shadow-xl transition-all mt-2">
                Guardar Jornada
            </button>
        </form>
    </div>
</div>
