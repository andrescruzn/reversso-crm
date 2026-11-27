    {{-- TABLA EN RUTA --}}
    <div class="bg-white shadow-sm rounded-[40px] border border-gray-100 overflow-hidden mb-8">
        <div class="px-6 md:px-8 py-5 bg-reversso flex justify-between items-center text-white">
            <h3 class="font-black text-sm uppercase italic tracking-tighter text-white">Conductores en Ruta</h3>
        </div>

        {{-- Desktop --}}
        <table class="hidden md:table min-w-full divide-y divide-gray-100">
            <tbody class="divide-y divide-gray-50">
                @forelse($driversInRoute as $active)
                <tr>
                    <td class="px-8 py-5 text-xs font-black text-gray-800 uppercase italic">{{ $active->user->name }}</td>
                    <td class="px-8 py-5 text-[10px] font-bold text-gray-500 uppercase">{{ $active->origin }} → {{ $active->destination }}</td>
                    <td class="px-8 py-5 text-[10px] font-bold text-gray-500 uppercase">Inicio: {{ \Carbon\Carbon::parse($active->start_time)->format('H:i') }}</td>
                    <td class="px-8 py-5 text-right"><span class="text-[9px] font-black text-reversso uppercase italic tracking-widest">Viaje Activo</span></td>
                </tr>
                @empty
                <tr>
                    <td class="px-8 py-8 text-center text-[10px] font-black text-gray-300 italic uppercase">No hay conductores en ruta</td>
                </tr>
                @endforelse
            </tbody>
        </table>

        {{-- Mobile --}}
        <div class="md:hidden divide-y divide-gray-50">
            @forelse($driversInRoute as $active)
            <div class="p-5">
                <div class="flex justify-between items-center">
                    <div>
                        <p class="text-xs font-black text-gray-800 uppercase italic">{{ $active->user->name }}</p>
                        <p class="text-[10px] font-bold text-gray-500 uppercase mt-1">{{ $active->origin }} → {{ $active->destination }}</p>
                        <p class="text-[10px] font-bold text-gray-400 uppercase italic mt-1">Inicio: {{ \Carbon\Carbon::parse($active->start_time)->format('H:i') }}</p>
                    </div>
                    <span class="text-[9px] font-black text-reversso uppercase italic tracking-widest">Activo</span>
                </div>
            </div>
            @empty
            <div class="px-6 py-8 text-center text-[10px] font-black text-gray-300 italic uppercase">No hay conductores en ruta</div>
            @endforelse
        </div>
    </div>
