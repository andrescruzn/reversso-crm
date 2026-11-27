        {{-- Desktop --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100">
                <thead>
                    <tr class="bg-gray-50/50 text-[9px] font-black text-gray-400 uppercase tracking-widest">
                        <th class="pl-8 py-4 w-8"><input type="checkbox" id="bulk-all" class="h-4 w-4" title="Seleccionar todos los pendientes"></th>
                        <th class="px-8 py-4 text-left">Conductor</th>
                        <th class="px-8 py-4 text-left">Ruta</th>
                        <th class="px-8 py-4 text-center">Estado</th>
                        <th class="px-8 py-4 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($completedToday as $trip)
                    @php
                        $canApprove = !$trip->approved_at || $trip->approved_by === 0;
                        $alerts = $tripAlerts[$trip->id] ?? [];
                    @endphp
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="pl-8 py-5 w-8">
                            @if($canApprove)
                                <input type="checkbox" name="ids[]" value="{{ $trip->id }}" form="bulk-approve" class="bulk-item h-4 w-4">
                            @endif
                        </td>
                        <td class="px-8 py-5 text-xs font-black text-gray-800 uppercase italic leading-none">
                            {{ $trip->user->name }}
                            <span class="block text-[8px] text-gray-400 mt-1 italic font-bold">{{ \Carbon\Carbon::parse($trip->end_time)->format('d/m/Y H:i') }}</span>
                        </td>
                        <td class="px-8 py-5 text-[10px] font-bold text-gray-600 uppercase">{{ $trip->origin }} → {{ $trip->destination }}</td>
                        <td class="px-8 py-5 text-center">
                            @if($trip->approved_by === 0)
                            <span class="text-[8px] font-black text-red-600 bg-red-50 px-2 py-1 rounded-md uppercase border border-red-100">Desaprobado</span>
                            @elseif($trip->approved_at)
                            <span class="text-[8px] font-black text-green-600 bg-green-50 px-2 py-1 rounded-md uppercase border border-green-100"
                                  title="Aprobado por {{ $trip->approver->name ?? '—' }} el {{ $trip->approved_at->format('d/m/Y H:i') }}">Auditado</span>
                            @else
                            <span class="text-[8px] font-black text-orange-500 bg-orange-50 px-2 py-1 rounded-md uppercase border border-orange-100">Pendiente</span>
                            @endif
                            @if($trip->edited_at)
                            <span class="ml-1 text-[8px] font-black text-blue-600 bg-blue-50 px-2 py-1 rounded-md uppercase border border-blue-100" title="Editado por el conductor el {{ $trip->edited_at->format('d/m/Y H:i') }}">Editado</span>
                            @endif
                            @foreach($alerts as $a)
                            <span class="ml-1 text-[8px] font-black text-red-700 bg-red-50 px-2 py-1 rounded-md uppercase border border-red-200" title="{{ $a['detail'] }}">⚠ {{ $a['label'] }}</span>
                            @endforeach
                        </td>
                        <td class="px-8 py-5 text-right">
                            <div class="flex justify-end items-center gap-2">
                                <a href="{{ route('logistics.trip.show', $trip->id) }}" class="text-[9px] font-black text-gray-900 border-b-2 border-reversso uppercase italic mr-3">Detalle</a>

                                @php $currentPage = $completedToday->currentPage(); @endphp

                                @if($trip->approved_by !== 0)
                                <form action="{{ route('logistics.disapprove', $trip->id) }}" method="POST" class="inline">
                                    @csrf
                                    <input type="hidden" name="from" value="{{ $filters['from'] }}">
                                    <input type="hidden" name="to" value="{{ $filters['to'] }}">
                                    <input type="hidden" name="status" value="{{ $filters['status'] }}">
                                    <input type="hidden" name="search" value="{{ $search }}">
                                    <input type="hidden" name="trips_page" value="{{ $currentPage }}">
                                    <button type="submit" class="bg-red-500 text-white px-4 py-2 rounded-xl text-[10px] font-black uppercase shadow-md active:scale-95">Desaprobar</button>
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
                                    <button type="submit" class="bg-green-500 text-white px-4 py-2 rounded-xl text-[10px] font-black uppercase shadow-md active:scale-95">Aprobar</button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-8 py-10 text-center text-[10px] font-black text-gray-300 italic uppercase">No hay registros</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
