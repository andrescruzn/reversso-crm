    {{-- DESKTOP --}}
    <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left">
            <thead>
                <tr class="bg-gray-50/80 border-b border-gray-100 text-[9px] font-black text-gray-400 uppercase tracking-widest">
                    <th class="px-6 py-5">Fecha</th>
                    <th class="px-6 py-5">Entrada</th>
                    <th class="px-6 py-5">Salida</th>
                    <th class="px-6 py-5">Duración</th>
                    <th class="px-6 py-5 text-center">Tipo</th>
                    <th class="px-6 py-5 text-right"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($records as $rec)
                    @php
                        $dur  = \Carbon\Carbon::parse($rec->check_in)->diff(\Carbon\Carbon::parse($rec->check_out));
                        $mins = \Carbon\Carbon::parse($rec->check_in)->diffInMinutes(\Carbon\Carbon::parse($rec->check_out));
                        $isLong = $mins > 540; // más de 9h
                    @endphp
                    <tr class="hover:bg-gray-50/40 transition-colors group">

                        {{-- Fecha --}}
                        <td class="px-6 py-5">
                            <p class="text-xs font-black text-gray-900">
                                {{ \Carbon\Carbon::parse($rec->check_in)->translatedFormat('d M Y') }}
                            </p>
                            <p class="text-[9px] font-bold text-gray-400 uppercase mt-0.5">
                                {{ \Carbon\Carbon::parse($rec->check_in)->translatedFormat('l') }}
                            </p>
                        </td>

                        {{-- Entrada --}}
                        <td class="px-6 py-5">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-green-50 rounded-xl">
                                <span class="w-1.5 h-1.5 rounded-full bg-green-500 shrink-0"></span>
                                <span class="text-xs font-black text-green-700">
                                    {{ \Carbon\Carbon::parse($rec->check_in)->format('h:i A') }}
                                </span>
                            </span>
                        </td>

                        {{-- Salida --}}
                        <td class="px-6 py-5">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-red-50 rounded-xl">
                                <span class="w-1.5 h-1.5 rounded-full bg-red-400 shrink-0"></span>
                                <span class="text-xs font-black text-red-700">
                                    {{ \Carbon\Carbon::parse($rec->check_out)->format('h:i A') }}
                                </span>
                            </span>
                        </td>

                        {{-- Duración --}}
                        <td class="px-6 py-5">
                            <span class="text-xs font-black {{ $isLong ? 'text-reversso' : 'text-gray-900' }}">
                                {{ $dur->h }}h {{ str_pad($dur->i, 2, '0', STR_PAD_LEFT) }}m
                            </span>
                            @if($isLong)
                                <span class="ml-1 text-[8px] font-black text-reversso uppercase bg-orange-50 px-1.5 py-0.5 rounded-lg">+ext</span>
                            @endif
                        </td>

                        {{-- Tipo --}}
                        <td class="px-6 py-5 text-center">
                            @if($rec->is_holiday)
                                <span class="px-3 py-1 rounded-full text-[8px] font-black uppercase bg-orange-50 text-reversso border border-orange-100">
                                    Festivo
                                </span>
                            @else
                                <span class="px-3 py-1 rounded-full text-[8px] font-black uppercase bg-gray-50 text-gray-400 border border-gray-100">
                                    Normal
                                </span>
                            @endif
                            @if($rec->is_manual)
                                <span class="ml-1 px-2 py-1 rounded-full text-[8px] font-black uppercase bg-gray-50 text-gray-500 border border-gray-200">Manual</span>
                            @endif
                            @if($rec->edited_at)
                                <span class="ml-1 px-2 py-1 rounded-full text-[8px] font-black uppercase bg-blue-50 text-blue-600 border border-blue-100" title="Editada el {{ $rec->edited_at->format('d M Y h:i A') }}">Editada</span>
                            @endif
                        </td>

                        {{-- Acciones --}}
                        <td class="px-6 py-5 text-right whitespace-nowrap">
                            @if($rec->isEditableByDriver())
                                <button type="button"
                                    onclick="openEditAttendanceModal(this)"
                                    data-id="{{ $rec->id }}"
                                    data-check-in="{{ $rec->check_in->format('Y-m-d\\TH:i') }}"
                                    data-check-out="{{ $rec->check_out->format('Y-m-d\\TH:i') }}"
                                    data-holiday="{{ $rec->is_holiday ? 1 : 0 }}"
                                    class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-gray-100 text-gray-600 hover:bg-gray-200 transition-all"
                                    title="Editar jornada">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536M9 13l6.232-6.232a2.5 2.5 0 113.536 3.536L12.536 16.536 9 17l.464-3.536z"/>
                                    </svg>
                                </button>
                            @else
                                <span class="inline-flex items-center justify-center w-9 h-9 text-gray-300" title="Solo puedes editar jornadas de los últimos {{ \App\Modules\Logistics\Attendance\Infrastructure\Models\UserAttendance::EDIT_WINDOW_DAYS }} días">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                    </svg>
                                </span>
                            @endif
                            @if($rec->is_manual && $rec->isEditableByDriver())
                            <form action="{{ route('attendance.manual.delete', $rec->id) }}" method="POST" class="inline"
                                  data-confirm="¿Eliminar esta jornada? Las horas extra se recalcularán.">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-red-50 text-red-400 hover:bg-red-100 hover:text-red-600 transition-all"
                                    title="Eliminar jornada">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-20 text-center text-gray-300 font-black uppercase text-xs tracking-widest italic">
                            Sin registros en este período
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
