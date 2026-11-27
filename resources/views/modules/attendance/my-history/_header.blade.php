{{-- ============================================================ --}}
{{-- HEADER --}}
{{-- ============================================================ --}}
<div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-6 mb-8">

    <div>
        <h1 class="text-3xl md:text-4xl font-black text-gray-900 tracking-tighter uppercase italic leading-none">
            Mi <span class="text-reversso">Asistencia</span>
        </h1>
        <p class="text-[10px] font-black uppercase tracking-widest text-gray-400 mt-2 italic">
            Historial personal · {{ $totalDays }} jornadas en el rango
        </p>
    </div>

    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 w-full lg:w-auto">
        {{-- FILTROS --}}
        <form action="{{ route('attendance.my-history') }}" method="GET"
              class="flex flex-col sm:flex-row items-center gap-2 bg-white p-2 rounded-[25px] shadow-sm border border-gray-100">
            <div class="flex items-center gap-3 px-4 py-2 bg-gray-50 rounded-xl border border-gray-100">
                <span class="text-[9px] font-black text-gray-400 uppercase tracking-tighter">Del</span>
                <input type="date" name="from" value="{{ $filters['from'] }}"
                       class="bg-transparent border-none p-0 text-xs font-bold focus:ring-0">
            </div>
            <div class="flex items-center gap-3 px-4 py-2 bg-gray-50 rounded-xl border border-gray-100">
                <span class="text-[9px] font-black text-gray-400 uppercase tracking-tighter">Al</span>
                <input type="date" name="to" value="{{ $filters['to'] }}"
                       class="bg-transparent border-none p-0 text-xs font-bold focus:ring-0">
            </div>
            <div class="flex gap-2">
                <button type="submit"
                        class="w-11 h-11 bg-gray-900 text-white rounded-2xl hover:bg-black transition-all inline-flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </button>
                <a href="{{ route('attendance.my-history') }}"
                   class="w-11 h-11 bg-gray-100 text-gray-400 rounded-2xl hover:text-red-500 transition-all border border-gray-100 inline-flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                              d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </a>
            </div>
        </form>

        {{-- BOTÓN REGISTRAR --}}
        <button
            type="button"
            onclick="toggleGlobalModal('modal-manual-attendance')"
            class="bg-reversso text-white px-6 py-3.5 rounded-2xl font-black uppercase text-xs tracking-widest shadow-xl shadow-orange-500/20 hover:scale-[1.02] transition-all inline-flex items-center justify-center gap-2 whitespace-nowrap"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 4v16m8-8H4"/>
            </svg>
            Registrar Jornada Pasada
        </button>
    </div>
</div>

{{-- AYUDA --}}
<div class="mb-8 p-5 bg-orange-50 border border-orange-100 rounded-[28px] flex gap-4 items-start">
    <div class="w-9 h-9 shrink-0 bg-white rounded-xl flex items-center justify-center text-reversso font-black">?</div>
    <div class="text-xs text-gray-700 leading-relaxed">
        <p class="font-black uppercase text-[10px] tracking-widest text-reversso mb-1">¿Te equivocaste en una jornada?</p>
        <p>Usa <strong>Editar</strong> (ícono de lápiz) para corregir la entrada, la salida o si fue festivo. Puedes editar jornadas de los <strong>últimos {{ \App\Modules\Logistics\Attendance\Infrastructure\Models\UserAttendance::EDIT_WINDOW_DAYS }} días</strong>.</p>
        <p class="mt-1">Al registrar o editar a mano: solo fechas de esos {{ \App\Modules\Logistics\Attendance\Infrastructure\Models\UserAttendance::EDIT_WINDOW_DAYS }} días, nada en el futuro y máximo <strong>{{ \App\Modules\Logistics\Attendance\Infrastructure\Models\UserAttendance::MAX_SHIFT_HOURS }} horas</strong> por jornada.</p>
        <p class="mt-1">Solo puedes <strong>eliminar</strong> jornadas que registraste con "Registrar jornada pasada" (por ejemplo, si quedó duplicada). Para algo más antiguo, habla con el administrador.</p>
        <p class="mt-1 text-gray-500">Las jornadas que edites le aparecen al administrador marcadas como <strong>"Editada"</strong>.</p>
    </div>
</div>
