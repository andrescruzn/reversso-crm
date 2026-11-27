{{-- Viajes: tarjetas para celular --}}
    {{-- VISTA MOBILE: Cards --}}
    <div class="md:hidden divide-y divide-gray-50">
        @forelse($trips as $trip)
            @php
                $deltaKm = null;
                if ($trip->end_odometer !== null && $trip->start_odometer !== null) {
                    $deltaKm = max(0, (int)$trip->end_odometer - (int)$trip->start_odometer);
                }
                if (!$trip->end_time) {
                    [$stLabel, $stClass] = ['En Ruta', 'bg-blue-50 text-blue-600 border-blue-100 animate-pulse'];
                } elseif ($trip->isApproved()) {
                    [$stLabel, $stClass] = ['Aprobado', 'bg-green-50 text-green-600 border-green-100'];
                } elseif ($trip->isDisapproved()) {
                    [$stLabel, $stClass] = ['Desaprobado', 'bg-red-50 text-red-600 border-red-100'];
                } else {
                    [$stLabel, $stClass] = ['Pendiente', 'bg-gray-50 text-gray-500 border-gray-200'];
                }
                $tripEditData = [
                    'id'             => $trip->id,
                    'vehicle_plate'  => $trip->vehicle_plate,
                    'origin'         => $trip->origin,
                    'destination'    => $trip->destination,
                    'start_time'     => optional($trip->start_time)->format('Y-m-d\\TH:i'),
                    'end_time'       => optional($trip->end_time)->format('Y-m-d\\TH:i'),
                    'start_odometer' => $trip->start_odometer,
                    'end_odometer'   => $trip->end_odometer,
                    'is_holiday'     => (bool) $trip->is_holiday,
                    'observations'   => $trip->observations,
                ];
            @endphp
            <div class="p-5">
                {{-- Header: placa + estado --}}
                <div class="flex justify-between items-start mb-3">
                    <div class="flex items-center gap-3">
                        <span class="bg-gray-900 text-white text-[9px] px-2.5 py-1 rounded-lg font-black shadow-sm">{{ $trip->vehicle_plate ?? 'S/P' }}</span>
                        <span class="text-[9px] font-bold text-gray-300 uppercase">ID: #{{ $trip->id }}</span>
                        @if($trip->edited_at)
                            <span class="px-2 py-0.5 rounded-full font-black uppercase text-[8px] border bg-blue-50 text-blue-600 border-blue-100">Editado</span>
                        @endif
                    </div>
                    <span class="px-3 py-1 rounded-full font-black uppercase text-[8px] border {{ $stClass }}">
                        {{ $stLabel }}
                    </span>
                </div>

                {{-- Ruta --}}
                <div class="mb-3">
                    <p class="text-xs font-black uppercase text-gray-900 tracking-tighter">
                        {{ $trip->origin }}
                        @if($trip->destination)
                            <span class="text-reversso mx-1">→</span> {{ $trip->destination }}
                        @endif
                    </p>
                    <p class="text-[10px] text-gray-400 font-bold mt-0.5">
                        {{ \Carbon\Carbon::parse($trip->start_time)->format('d M, h:i A') }}
                    </p>
                </div>

                {{-- Kilometraje --}}
                <div class="flex items-center justify-between bg-gray-50 rounded-xl p-3 mb-3">
                    <div>
                        <span class="text-[8px] font-black text-gray-400 uppercase block">Km Inicio</span>
                        <span class="text-xs font-black text-gray-700">{{ number_format((int)$trip->start_odometer) }}</span>
                    </div>
                    @if($trip->end_odometer !== null)
                        <div class="text-center">
                            <span class="text-[8px] font-black text-gray-400 uppercase block">Km Final</span>
                            <span class="text-xs font-black text-gray-900">{{ number_format((int)$trip->end_odometer) }}</span>
                        </div>
                    @endif
                    @if($deltaKm !== null)
                        <div class="text-right">
                            <span class="text-[8px] font-black text-gray-400 uppercase block">Distancia</span>
                            <span class="text-xs font-black text-reversso">+{{ number_format($deltaKm) }} km</span>
                        </div>
                    @endif
                </div>

                {{-- Acciones --}}
                <div class="flex items-center gap-2">
                    @if(!$trip->end_time)
                        <button
                            type="button"
                            onclick="openEndTripModal(this)"
                            data-id="{{ $trip->id }}"
                            data-start="{{ (int) $trip->start_odometer }}"
                            class="flex-1 bg-red-500 text-white px-4 py-2.5 rounded-2xl font-black uppercase text-[9px] text-center hover:bg-red-600 transition-all"
                        >
                            Finalizar Viaje
                        </button>
                    @endif

                    @if(!empty($trip->observations))
                        <button
                            type="button"
                            onclick="openObservationsModal(@js($trip->observations))"
                            class="inline-flex items-center justify-center w-10 h-10 rounded-2xl bg-gray-100 text-gray-700 hover:bg-gray-200 transition-all"
                            title="Ver observaciones"
                        >
                            <svg class="w-4 h-4 block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </button>
                    @endif

                    @if($trip->end_time && $trip->isApproved())
                        <span class="inline-flex items-center gap-1 text-[9px] font-black uppercase text-green-600" title="Pide al administrador que lo desapruebe para corregirlo.">
                            <svg class="w-4 h-4 block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg> Aprobado
                        </span>
                    @endif

                    @if($trip->isEditableByDriver())
                        <button type="button"
                            onclick="openEditTripModal(this)"
                            data-trip='@json($tripEditData)'
                            class="inline-flex items-center justify-center w-10 h-10 rounded-2xl bg-gray-100 text-gray-700 hover:bg-gray-200 transition-all"
                            title="Editar viaje">
                            <svg class="w-4 h-4 block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536M9 13l6.232-6.232a2.5 2.5 0 113.536 3.536L12.536 16.536 9 17l.464-3.536z"/></svg>
                        </button>
                        <form action="{{ route('logistics.manual-trip.delete', $trip->id) }}" method="POST"
                              data-confirm="¿Eliminar este viaje? Esta acción no se puede deshacer.">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                class="inline-flex items-center justify-center w-10 h-10 rounded-2xl bg-red-50 text-red-400 hover:bg-red-100 hover:text-red-600 transition-all"
                                title="Eliminar viaje"
                            >
                                <svg class="w-4 h-4 block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="p-12 text-center text-gray-300 font-black uppercase text-xs tracking-widest italic">Sin registros</div>
        @endforelse
    </div>

