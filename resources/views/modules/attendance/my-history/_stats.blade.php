{{-- ============================================================ --}}
{{-- STATS --}}
{{-- ============================================================ --}}
<div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-8">

    <div class="bg-white rounded-[28px] p-6 border border-gray-100 shadow-sm">
        <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-1">Jornadas</p>
        <p class="text-3xl font-black text-gray-900 tracking-tighter">{{ $totalDays }}</p>
        <p class="text-[9px] text-gray-400 font-bold mt-1 uppercase">En el rango</p>
    </div>

    <div class="bg-white rounded-[28px] p-6 border border-gray-100 shadow-sm">
        <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-2">Horas totales</p>
        <div class="flex items-baseline gap-1">
            <span class="text-3xl font-black text-gray-900 tracking-tighter">{{ $totalH }}</span>
            <span class="text-sm font-black text-gray-400">h</span>
            <span class="text-3xl font-black text-gray-900 tracking-tighter ml-1">{{ str_pad($totalM, 2, '0', STR_PAD_LEFT) }}</span>
            <span class="text-sm font-black text-gray-400">m</span>
        </div>
        <p class="text-[9px] text-gray-400 font-bold mt-1 uppercase">Acumuladas</p>
    </div>

    <div class="col-span-2 md:col-span-1 bg-white rounded-[28px] p-6 border border-gray-100 shadow-sm">
        <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-2">Promedio diario</p>
        <div class="flex items-baseline gap-1">
            <span class="text-3xl font-black text-gray-900 tracking-tighter">{{ $avgH }}</span>
            <span class="text-sm font-black text-gray-400">h</span>
            <span class="text-3xl font-black text-gray-900 tracking-tighter ml-1">{{ str_pad($avgM, 2, '0', STR_PAD_LEFT) }}</span>
            <span class="text-sm font-black text-gray-400">m</span>
        </div>
        <p class="text-[9px] text-gray-400 font-bold mt-1 uppercase">Por jornada</p>
    </div>
</div>
