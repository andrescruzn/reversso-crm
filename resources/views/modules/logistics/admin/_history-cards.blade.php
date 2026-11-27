        {{-- Mobile --}}
        <div class="md:hidden divide-y divide-gray-50">
            @forelse($completedToday as $trip)
            @php
                $canApprove = !$trip->approved_at || $trip->approved_by === 0;
                $alerts = $tripAlerts[$trip->id] ?? [];
            @endphp
            <div class="p-5">
                {{-- Header: conductor + estado --}}
                <div class="flex justify-between items-start mb-2">
                    @if($canApprove)
                        <input type="checkbox" name="ids[]" value="{{ $trip->id }}" form="bulk-approve" class="bulk-item h-5 w-5 mt-1 mr-3 shrink-0">
                    @endif
                    <div class="flex-1">
                        <p class="text-xs font-black text-gray-800 uppercase italic">{{ $trip->user->name }}</p>
                        <p class="text-[9px] text-gray-400 italic font-bold mt-0.5">{{ \Carbon\Carbon::parse($trip->end_time)->format('d/m/Y H:i') }}</p>
                    </div>
                    @if($trip->approved_by === 0)
                    <span class="text-[8px] font-black text-red-600 bg-red-50 px-2 py-1 rounded-md uppercase border border-red-100">Desaprobado</span>
                    @elseif($trip->approved_at)
                    <span class="text-[8px] font-black text-green-600 bg-green-50 px-2 py-1 rounded-md uppercase border border-green-100">Auditado</span>
                    @else
                    <span class="text-[8px] font-black text-orange-500 bg-orange-50 px-2 py-1 rounded-md uppercase border border-orange-100">Pendiente</span>
                    @endif
                    @if($trip->edited_at)
                    <span class="ml-1 text-[8px] font-black text-blue-600 bg-blue-50 px-2 py-1 rounded-md uppercase border border-blue-100">Editado</span>
                    @endif
                </div>

                {{-- Ruta --}}
                <p class="text-[10px] font-bold text-gray-600 uppercase mb-3">{{ $trip->origin }} → {{ $trip->destination }}</p>

                @foreach($alerts as $a)
                    <p class="mb-2 text-[11px] font-bold text-red-700 bg-red-50 border border-red-100 rounded-xl px-3 py-2">⚠ {{ $a['detail'] }}</p>
                @endforeach

                {{-- Acciones --}}
                <div class="flex items-center gap-2">
                    <a href="{{ route('logistics.trip.show', $trip->id) }}" class="inline-flex items-center min-h-[44px] text-[11px] font-black text-gray-900 border-b-2 border-reversso uppercase italic mr-auto">Detalle</a>

                    @php $currentPage = $completedToday->currentPage(); @endphp

                    @if($trip->approved_by !== 0)
                    <form action="{{ route('logistics.disapprove', $trip->id) }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="from" value="{{ $filters['from'] }}">
                        <input type="hidden" name="to" value="{{ $filters['to'] }}">
                        <input type="hidden" name="status" value="{{ $filters['status'] }}">
                        <input type="hidden" name="search" value="{{ $search }}">
                        <input type="hidden" name="trips_page" value="{{ $currentPage }}">
                        <button type="submit" class="min-h-[44px] bg-red-500 text-white px-4 rounded-xl text-[11px] font-black uppercase shadow-md active:scale-95">Desaprobar</button>
                    </form>
                    @endif

                    @if(!$trip->approved_at || $trip->approved_by === 0)
                    <form action="{{ route('logistics.approve', $trip->id) }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="from" value="{{ $filters['from'] }}">
                        <input type="hidden" name="to" value="{{ $filters['to'] }}">
                        <input type="hidden" name="status" value="{{ $filters['status'] }}">
                        <input type="hidden" name="search" value="{{ $search }}">
                        <input type="hidden" name="trips_page" value="{{ $currentPage }}">
                        <button type="submit" class="min-h-[44px] bg-green-500 text-white px-4 rounded-xl text-[11px] font-black uppercase shadow-md active:scale-95">Aprobar</button>
                    </form>
                    @endif
                </div>
            </div>
            @empty
            <div class="px-6 py-10 text-center text-[10px] font-black text-gray-300 italic uppercase">No hay registros</div>
            @endforelse
        </div>
