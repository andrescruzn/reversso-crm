    {{-- Tabla de personal con jornada abierta. Parámetros: $people, $title, $headerClass, $titleClass, $badge, $badgeClass, $empty --}}
    <div class="bg-white shadow-sm rounded-[40px] border border-gray-100 overflow-hidden mb-8">
        <div class="px-6 md:px-8 py-5 {{ $headerClass }} flex justify-between items-center">
            <h3 class="font-black text-sm uppercase italic tracking-tighter {{ $titleClass }}">{{ $title }}</h3>
        </div>

        {{-- Desktop --}}
        <table class="hidden md:table min-w-full divide-y divide-gray-100">
            <tbody class="divide-y divide-gray-50">
                @forelse($people as $person)
                <tr>
                    <td class="px-8 py-4 text-xs font-black text-gray-600 uppercase">{{ $person->user_name }}</td>
                    <td class="px-8 py-4 text-[10px] font-bold text-gray-400 uppercase italic">@include('modules.logistics.admin._entry-since', ['person' => $person])</td>
                    <td class="px-8 py-4 text-right font-bold {{ $badgeClass }} uppercase text-[9px]">{{ $badge }}</td>
                </tr>
                @empty
                <tr>
                    <td class="px-8 py-8 text-center text-[10px] font-black text-gray-300 italic uppercase">{{ $empty }}</td>
                </tr>
                @endforelse
            </tbody>
        </table>

        {{-- Mobile --}}
        <div class="md:hidden divide-y divide-gray-50">
            @forelse($people as $person)
            <div class="p-5 flex justify-between items-center">
                <div>
                    <p class="text-xs font-black text-gray-600 uppercase">{{ $person->user_name }}</p>
                    <p class="text-[10px] font-bold text-gray-400 uppercase italic mt-1">@include('modules.logistics.admin._entry-since', ['person' => $person])</p>
                </div>
                <span class="font-bold {{ $badgeClass }} uppercase text-[9px]">{{ $badge }}</span>
            </div>
            @empty
            <div class="px-6 py-8 text-center text-[10px] font-black text-gray-300 italic uppercase">{{ $empty }}</div>
            @endforelse
        </div>
    </div>

