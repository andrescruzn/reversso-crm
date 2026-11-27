    {{-- MÉTRICAS --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4 md:gap-6 mb-10">
        <div class="bg-white p-6 rounded-[30px] border border-gray-100 shadow-sm text-center">
            <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest">En Ruta</p>
            <p class="text-4xl font-black text-gray-900 mt-2">{{ $totalActive }}</p>
        </div>
        <div class="bg-white p-6 rounded-[30px] border border-gray-100 shadow-sm text-center">
            <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest">Por Auditar</p>
            <p class="text-4xl font-black text-reversso mt-2">{{ $pendingApproval }}</p>
        </div>
        <div class="bg-white p-6 rounded-[30px] border-l-8 border-l-reversso shadow-sm text-center">
            <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest">En Planta</p>
            <p class="text-4xl font-black text-gray-900 mt-2 italic">{{ $attendanceToday }}</p>
        </div>
        <div class="bg-white p-6 rounded-[30px] border-l-8 border-l-blue-500 shadow-sm text-center">
            <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest">Fuera de Base</p>
            <p class="text-4xl font-black text-blue-600 mt-2 italic">{{ $outOfBaseCount }}</p>
        </div>
        <div class="bg-white p-6 rounded-[30px] border border-gray-100 shadow-sm text-center">
            <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest">Total Conductores</p>
            <p class="text-4xl font-black text-gray-200 mt-2 italic">{{ $drivers->count() }}</p>
        </div>
    </div>
