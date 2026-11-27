    {{-- MOBILE: Cards --}}
    <div class="md:hidden divide-y divide-gray-50">
        @forelse($records as $rec)
            @php
                $dur  = \Carbon\Carbon::parse($rec->check_in)->diff(\Carbon\Carbon::parse($rec->check_out));
                $mins = \Carbon\Carbon::parse($rec->check_in)->diffInMinutes(\Carbon\Carbon::parse($rec->check_out));
                $isLong = $mins > 540;
            @endphp
            <div class="p-5">
                <div class="flex items-start justify-between mb-3">
                    <div>
                        <p class="text-xs font-black text-gray-900">
                            {{ \Carbon\Carbon::parse($rec->check_in)->translatedFormat('d M Y') }}
                        </p>
                        <p class="text-[9px] font-bold text-gray-400 uppercase mt-0.5">
                            {{ \Carbon\Carbon::parse($rec->check_in)->translatedFormat('l') }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        @if($rec->is_holiday)
                            <span class="px-2 py-0.5 rounded-full text-[8px] font-black uppercase bg-orange-50 text-reversso border border-orange-100">Festivo</span>
                        @endif
                        @if($rec->edited_at)
                            <span class="px-2 py-0.5 rounded-full text-[8px] font-black uppercase bg-blue-50 text-blue-600 border border-blue-100">Editada</span>
                        @endif
                        @if($rec->isEditableByDriver())
                            <button type="button"
                                onclick="openEditAttendanceModal(this)"
                                data-id="{{ $rec->id }}"
                                data-check-in="{{ $rec->check_in->format('Y-m-d\\TH:i') }}"
                                data-check-out="{{ $rec->check_out->format('Y-m-d\\TH:i') }}"
                                data-holiday="{{ $rec->is_holiday ? 1 : 0 }}"
                                class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-gray-100 text-gray-600 hover:bg-gray-200 transition-all"
                                title="Editar jornada">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536M9 13l6.232-6.232a2.5 2.5 0 113.536 3.536L12.536 16.536 9 17l.464-3.536z"/>
                                </svg>
                            </button>
                        @endif
                        @if($rec->is_manual && $rec->isEditableByDriver())
                        <form action="{{ route('attendance.manual.delete', $rec->id) }}" method="POST"
                              data-confirm="¿Eliminar esta jornada? Las horas extra se recalcularán.">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-red-50 text-red-400 hover:bg-red-100 hover:text-red-600 transition-all">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </button>
                        </form>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-3 bg-gray-50 rounded-2xl p-3">
                    <div class="flex-1 text-center">
                        <p class="text-[8px] font-black text-gray-400 uppercase mb-1">Entrada</p>
                        <p class="text-sm font-black text-green-600">{{ \Carbon\Carbon::parse($rec->check_in)->format('h:i A') }}</p>
                    </div>
                    <div class="text-gray-200 font-black">→</div>
                    <div class="flex-1 text-center">
                        <p class="text-[8px] font-black text-gray-400 uppercase mb-1">Salida</p>
                        <p class="text-sm font-black text-red-500">{{ \Carbon\Carbon::parse($rec->check_out)->format('h:i A') }}</p>
                    </div>
                    <div class="w-px bg-gray-200 self-stretch"></div>
                    <div class="flex-1 text-center">
                        <p class="text-[8px] font-black text-gray-400 uppercase mb-1">Duración</p>
                        <p class="text-sm font-black {{ $isLong ? 'text-reversso' : 'text-gray-900' }}">
                            {{ $dur->h }}h {{ str_pad($dur->i, 2, '0', STR_PAD_LEFT) }}m
                        </p>
                    </div>
                </div>
            </div>
        @empty
            <div class="p-16 text-center text-gray-300 font-black uppercase text-xs tracking-widest italic">
                Sin registros en este período
            </div>
        @endforelse
    </div>
