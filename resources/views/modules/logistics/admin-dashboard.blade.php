@extends('layouts.crm')

@section('module_title', 'Supervisión Logística')

@section('content')
<div class="max-w-7xl mx-auto px-2 md:px-0">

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

    {{-- FILTROS --}}
    <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center mb-8 gap-4">
        <form action="{{ route('logistics.index') }}" method="GET" class="flex flex-col md:flex-row items-stretch md:items-center gap-3 w-full lg:w-auto">
            <div class="bg-white border border-gray-100 p-1.5 rounded-2xl shadow-sm flex items-center gap-2 px-3">
                <input type="date" name="from" value="{{ $filters['from'] }}" class="text-[10px] font-bold border-none p-2 focus:ring-0">
                <span class="text-gray-300 font-bold">/</span>
                <input type="date" name="to" value="{{ $filters['to'] }}" class="text-[10px] font-bold border-none p-2 focus:ring-0">
            </div>

            <div class="bg-white border border-gray-100 p-1.5 rounded-2xl shadow-sm flex items-center pr-4">
                <select name="status" onchange="this.form.submit()" class="text-[10px] font-black border-none bg-transparent uppercase tracking-widest">
                    <option value="">Todos los Estados</option>
                    <option value="pending" {{ $filters['status'] === 'pending' ? 'selected' : '' }}>Pendientes</option>
                    <option value="approved" {{ $filters['status'] === 'approved' ? 'selected' : '' }}>Auditados</option>
                    <option value="disapproved" {{ $filters['status'] === 'disapproved' ? 'selected' : '' }}>Desaprobados</option>
                </select>
            </div>

            <div class="relative w-full md:w-64">
                <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Buscar conductor..." class="text-[10px] font-bold border-gray-100 rounded-2xl px-6 py-3.5 w-full shadow-sm">
            </div>

            <button type="submit" class="bg-gray-900 text-white px-8 py-3.5 rounded-2xl text-[10px] font-black uppercase active:scale-95">Filtrar</button>
            <a href="{{ route('logistics.index') }}" class="bg-gray-100 text-gray-400 px-6 py-3.5 rounded-2xl text-[10px] font-black uppercase flex items-center justify-center tracking-widest">Limpiar</a>
        </form>

        <a href="{{ route('logistics.export.tracking', request()->all()) }}" class="bg-reversso text-white px-6 py-3.5 rounded-2xl text-[10px] font-black uppercase tracking-widest shadow-lg flex items-center gap-2 active:scale-95">
            Exportar CSV
        </a>
    </div>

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

    {{-- TABLA EN PLANTA --}}
    <div class="bg-white shadow-sm rounded-[40px] border border-gray-100 overflow-hidden mb-8">
        <div class="px-6 md:px-8 py-5 bg-gray-100 flex justify-between items-center text-gray-500">
            <h3 class="font-black text-sm uppercase italic tracking-tighter text-gray-500">Personal en Planta</h3>
        </div>

        {{-- Desktop --}}
        <table class="hidden md:table min-w-full divide-y divide-gray-100">
            <tbody class="divide-y divide-gray-50">
                @forelse($inPlant as $plant)
                <tr>
                    <td class="px-8 py-4 text-xs font-black text-gray-600 uppercase">{{ $plant->user_name }}</td>
                    <td class="px-8 py-4 text-[10px] font-bold text-gray-400 uppercase italic">@php $__in = \Carbon\Carbon::parse($plant->start_time); $__h = (int) floor($__in->diffInMinutes(now()) / 60); @endphpEntrada: {{ $__in->isToday() ? $__in->format('H:i') : $__in->translatedFormat('d M H:i') }}@if($__h >= 12) <span class="ml-1 not-italic px-2 py-0.5 rounded-full bg-red-100 text-red-700 font-black" title="Posible jornada olvidada sin marcar salida">Abierta hace {{ $__h }} h</span> <a href="{{ route('attendance.admin.edit', $plant->attendance_id) }}" class="ml-1 not-italic font-black text-gray-900 underline">Cerrar</a>@endif</td>
                    <td class="px-8 py-4 text-right font-bold text-gray-400 uppercase text-[9px]">En Planta</td>
                </tr>
                @empty
                <tr>
                    <td class="px-8 py-8 text-center text-[10px] font-black text-gray-300 italic uppercase">No hay personal en planta</td>
                </tr>
                @endforelse
            </tbody>
        </table>

        {{-- Mobile --}}
        <div class="md:hidden divide-y divide-gray-50">
            @forelse($inPlant as $plant)
            <div class="p-5 flex justify-between items-center">
                <div>
                    <p class="text-xs font-black text-gray-600 uppercase">{{ $plant->user_name }}</p>
                    <p class="text-[10px] font-bold text-gray-400 uppercase italic mt-1">@php $__in = \Carbon\Carbon::parse($plant->start_time); $__h = (int) floor($__in->diffInMinutes(now()) / 60); @endphpEntrada: {{ $__in->isToday() ? $__in->format('H:i') : $__in->translatedFormat('d M H:i') }}@if($__h >= 12) <span class="ml-1 not-italic px-2 py-0.5 rounded-full bg-red-100 text-red-700 font-black" title="Posible jornada olvidada sin marcar salida">Abierta hace {{ $__h }} h</span> <a href="{{ route('attendance.admin.edit', $plant->attendance_id) }}" class="ml-1 not-italic font-black text-gray-900 underline">Cerrar</a>@endif</p>
                </div>
                <span class="font-bold text-gray-400 uppercase text-[9px]">En Planta</span>
            </div>
            @empty
            <div class="px-6 py-8 text-center text-[10px] font-black text-gray-300 italic uppercase">No hay personal en planta</div>
            @endforelse
        </div>
    </div>

    {{-- TABLA FUERA DE BASE --}}
    <div class="bg-white shadow-sm rounded-[40px] border border-gray-100 overflow-hidden mb-8">
        <div class="px-6 md:px-8 py-5 bg-blue-500 flex justify-between items-center text-white">
            <h3 class="font-black text-sm uppercase italic tracking-tighter text-white">Fuera de Base</h3>
        </div>

        {{-- Desktop --}}
        <table class="hidden md:table min-w-full divide-y divide-gray-100">
            <tbody class="divide-y divide-gray-50">
                @forelse($outOfBase as $outside)
                <tr>
                    <td class="px-8 py-4 text-xs font-black text-gray-600 uppercase">{{ $outside->user_name }}</td>
                    <td class="px-8 py-4 text-[10px] font-bold text-gray-400 uppercase italic">@php $__in = \Carbon\Carbon::parse($outside->start_time); $__h = (int) floor($__in->diffInMinutes(now()) / 60); @endphpEntrada: {{ $__in->isToday() ? $__in->format('H:i') : $__in->translatedFormat('d M H:i') }}@if($__h >= 12) <span class="ml-1 not-italic px-2 py-0.5 rounded-full bg-red-100 text-red-700 font-black" title="Posible jornada olvidada sin marcar salida">Abierta hace {{ $__h }} h</span> <a href="{{ route('attendance.admin.edit', $outside->attendance_id) }}" class="ml-1 not-italic font-black text-gray-900 underline">Cerrar</a>@endif</td>
                    <td class="px-8 py-4 text-right font-bold text-blue-500 uppercase text-[9px]">Fuera de Base</td>
                </tr>
                @empty
                <tr>
                    <td class="px-8 py-8 text-center text-[10px] font-black text-gray-300 italic uppercase">No hay personal fuera de base</td>
                </tr>
                @endforelse
            </tbody>
        </table>

        {{-- Mobile --}}
        <div class="md:hidden divide-y divide-gray-50">
            @forelse($outOfBase as $outside)
            <div class="p-5 flex justify-between items-center">
                <div>
                    <p class="text-xs font-black text-gray-600 uppercase">{{ $outside->user_name }}</p>
                    <p class="text-[10px] font-bold text-gray-400 uppercase italic mt-1">@php $__in = \Carbon\Carbon::parse($outside->start_time); $__h = (int) floor($__in->diffInMinutes(now()) / 60); @endphpEntrada: {{ $__in->isToday() ? $__in->format('H:i') : $__in->translatedFormat('d M H:i') }}@if($__h >= 12) <span class="ml-1 not-italic px-2 py-0.5 rounded-full bg-red-100 text-red-700 font-black" title="Posible jornada olvidada sin marcar salida">Abierta hace {{ $__h }} h</span> <a href="{{ route('attendance.admin.edit', $outside->attendance_id) }}" class="ml-1 not-italic font-black text-gray-900 underline">Cerrar</a>@endif</p>
                </div>
                <span class="font-bold text-blue-500 uppercase text-[9px]">Fuera de Base</span>
            </div>
            @empty
            <div class="px-6 py-8 text-center text-[10px] font-black text-gray-300 italic uppercase">No hay personal fuera de base</div>
            @endforelse
        </div>
    </div>

    {{-- TABLA HISTORIAL --}}
    <div class="bg-white shadow-sm rounded-[40px] border border-gray-100 overflow-hidden mb-12">
        <div class="px-6 md:px-8 py-6 bg-gray-900 flex flex-wrap gap-3 justify-between items-center text-white">
            <div>
                <h3 class="font-black text-sm md:text-base uppercase italic tracking-tighter text-white">Historial de Recorridos</h3>
                <span class="text-[10px] font-black text-orange-400 uppercase italic">{{ \Carbon\Carbon::parse($filters['from'])->format('d/m/Y') }} — {{ \Carbon\Carbon::parse($filters['to'])->format('d/m/Y') }}</span>
            </div>

            {{-- Aprobación por lote (las casillas de cada fila apuntan a este form con form="bulk-approve") --}}
            <form id="bulk-approve" action="{{ route('logistics.approve-bulk') }}" method="POST" class="flex items-center gap-3"
                  data-confirm="¿Aprobar los trayectos seleccionados?" data-confirm-variant="success" data-confirm-ok="Aprobar">
                @csrf
                <input type="hidden" name="from" value="{{ $filters['from'] }}">
                <input type="hidden" name="to" value="{{ $filters['to'] }}">
                <input type="hidden" name="status" value="{{ $filters['status'] }}">
                <input type="hidden" name="search" value="{{ $search }}">
                <input type="hidden" name="trips_page" value="{{ $completedToday->currentPage() }}">
                <button type="submit" id="bulk-approve-btn" disabled
                        class="min-h-[44px] bg-green-500 disabled:opacity-40 text-white px-4 rounded-xl text-[11px] font-black uppercase shadow-md">
                    Aprobar seleccionados (<span id="bulk-count">0</span>)
                </button>
            </form>
        </div>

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

        @if($completedToday->hasPages())
        <div class="px-6 md:px-8 py-6 bg-gray-50 border-t border-gray-100 custom-pagination">{{ $completedToday->links() }}</div>
        @endif
    </div>
</div>
<script>
(function () {
    const items = () => [...document.querySelectorAll('.bulk-item')];
    const btn = document.getElementById('bulk-approve-btn');
    const count = document.getElementById('bulk-count');
    const all = document.getElementById('bulk-all');

    function refresh() {
        // Desktop y móvil tienen la misma casilla: contar ids únicos
        const ids = new Set(items().filter(i => i.checked).map(i => i.value));
        count.textContent = ids.size;
        btn.disabled = ids.size === 0;
    }

    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('bulk-item')) {
            // Sincronizar la casilla gemela (desktop/móvil) del mismo viaje
            items().filter(i => i.value === e.target.value).forEach(i => { i.checked = e.target.checked; });
            refresh();
        }
        if (e.target === all) {
            items().forEach(i => { i.checked = all.checked; });
            refresh();
        }
    });
    refresh();
})();
</script>
@endsection
