{{-- Encabezado: iniciar viaje / ruta activa, filtros, métricas y ayuda --}}
{{-- 1. HEADER --}}
<div class="flex flex-col lg:flex-row justify-between items-stretch lg:items-center gap-6 mb-8">
    <div class="flex flex-col lg:flex-row items-start lg:items-center gap-3">
        @if(!$activeTracking)

            {{-- ✅ Si NO hay jornada activa, NO permitir iniciar viaje --}}
            @if(!$activeAttendance)
                <div class="bg-white border border-orange-100 p-4 rounded-2xl shadow-sm w-max">
                    <p class="text-[9px] font-black text-orange-500 uppercase tracking-widest">Jornada finalizada</p>
                    <p class="text-xs font-black text-gray-900 italic">Debes marcar entrada para iniciar un viaje.</p>
                </div>
            @else
                <button
                    type="button"
                    onclick="toggleGlobalModal('modal-start-trip')"
                    class="w-full lg:w-auto bg-reversso text-white px-8 py-4 rounded-2xl font-black uppercase text-xs tracking-widest shadow-xl shadow-orange-500/20 hover:scale-[1.02] transition-all flex items-center justify-center gap-3"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 4v16m8-8H4" />
                    </svg>
                    Iniciar Nuevo Viaje
                </button>
            @endif

        @else
            <div class="bg-white border-2 border-green-100 px-5 py-4 rounded-2xl flex items-center gap-4 shadow-sm w-full lg:w-auto">
                <div class="relative flex shrink-0">
                    <span class="absolute inline-flex h-full w-full rounded-xl bg-green-400 opacity-75 animate-ping"></span>
                    <div class="relative bg-green-500 text-white p-2 rounded-xl">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </div>
                </div>
                <div class="min-w-0">
                    <p class="text-[10px] font-black text-green-600 uppercase tracking-widest mb-2">En ruta activa</p>
                    <div class="flex items-center gap-3 flex-wrap">
                        <span class="bg-gray-900 text-white text-xs font-black tracking-wider px-3 py-1 rounded-lg">{{ $activeTracking->vehicle_plate ?? 'S/P' }}</span>
                        <span class="text-xs font-bold text-gray-500">
                            Desde <span class="font-black text-gray-900">{{ $activeTracking->origin }}</span>
                        </span>
                    </div>
                </div>
            </div>
        @endif

        {{-- Siempre visible: registrar viaje pasado --}}
        <button
            type="button"
            onclick="toggleGlobalModal('modal-manual-trip')"
            class="w-full lg:w-auto bg-white border border-gray-200 text-gray-700 px-6 py-4 rounded-2xl font-black uppercase text-xs tracking-widest hover:border-reversso hover:text-reversso transition-all flex items-center justify-center gap-3"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            Registrar Viaje Pasado
        </button>
    </div>

    {{-- FILTROS --}}
    <form action="{{ route('logistics.index') }}" method="GET" class="flex flex-col md:flex-row items-center gap-2 bg-white p-2 rounded-[25px] shadow-sm border border-gray-100">
        <div class="flex items-center gap-3 px-4 py-2 bg-gray-50 rounded-xl border border-gray-100">
            <span class="text-[9px] font-black text-gray-400 uppercase tracking-tighter">Del</span>
            <input type="date" name="from" value="{{ $filters['from'] }}" class="bg-transparent border-none p-0 text-xs font-bold focus:ring-0">
        </div>

        <div class="flex items-center gap-3 px-4 py-2 bg-gray-50 rounded-xl border border-gray-100">
            <span class="text-[9px] font-black text-gray-400 uppercase tracking-tighter">Al</span>
            <input type="date" name="to" value="{{ $filters['to'] }}" class="bg-transparent border-none p-0 text-xs font-bold focus:ring-0">
        </div>

        {{-- ✅ LUPA Y RESET (perfecto centrado y mismo tamaño) --}}
        <div class="flex gap-2">
            <button
                type="submit"
                class="w-11 h-11 bg-gray-900 text-white rounded-2xl hover:bg-black transition-all inline-flex items-center justify-center leading-none"
                aria-label="Buscar"
                title="Buscar"
            >
                <svg class="w-5 h-5 block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </button>

            <a
                href="{{ route('logistics.index') }}"
                class="w-11 h-11 bg-gray-100 text-gray-400 rounded-2xl hover:text-red-500 transition-all border border-gray-100 inline-flex items-center justify-center leading-none"
                aria-label="Reset"
                title="Reset"
            >
                <svg class="w-5 h-5 block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
            </a>
        </div>
    </form>
</div>

{{-- ✅ RESUMEN / MÉTRICAS --}}
@if(isset($metrics))
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
        <div class="bg-white border border-gray-100 rounded-3xl p-6 shadow-sm">
            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Viajes</p>
            <p class="text-2xl font-black text-gray-900 mt-1">{{ $metrics['total_trips'] ?? 0 }}</p>
            <p class="text-[10px] text-gray-400 font-bold mt-1">En el rango seleccionado</p>
        </div>

        <div class="bg-white border border-gray-100 rounded-3xl p-6 shadow-sm">
            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Kilómetros</p>
            <p class="text-2xl font-black text-gray-900 mt-1">{{ number_format((float)($metrics['total_km'] ?? 0)) }}</p>
            <p class="text-[10px] text-gray-400 font-bold mt-1">Recorridos totales</p>
        </div>

        <div class="bg-white border border-gray-100 rounded-3xl p-6 shadow-sm">
            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Horas</p>
            <p class="text-2xl font-black text-gray-900 mt-1">{{ number_format((float)($metrics['total_hours'] ?? 0), 0) }}</p>
            <p class="text-[10px] text-gray-400 font-bold mt-1">Acumuladas (cerrados)</p>
        </div>
    </div>
@endif

{{-- AYUDA --}}
<div class="mb-6 p-5 bg-orange-50 border border-orange-100 rounded-[28px] flex gap-4 items-start">
    <div class="w-9 h-9 shrink-0 bg-white rounded-xl flex items-center justify-center text-reversso font-black">?</div>
    <div class="text-xs text-gray-700 leading-relaxed">
        <p class="font-black uppercase text-[10px] tracking-widest text-reversso mb-1">¿Te equivocaste en un viaje?</p>
        <p>Usa <strong>Editar</strong> (ícono de lápiz) para corregirlo. Puedes editar o eliminar viajes mientras estén <strong>Pendientes</strong> o <strong>Desaprobados</strong>.</p>
        <p class="mt-1">Si el viaje ya está <strong>Aprobado</strong> (con candado), pídele al administrador que lo <strong>desapruebe</strong> y luego lo corriges.</p>
        <p class="mt-1 text-gray-500">Al editar, el viaje vuelve a quedar pendiente y el administrador lo ve marcado como <strong>"Editado"</strong>.</p>
    </div>
</div>
