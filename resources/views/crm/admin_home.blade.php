@extends('layouts.crm')

@section('module_title', 'Escritorio Admin')

@section('content')
@php
    $p = $adminPending ?? ['trips_pending' => 0, 'trips_edited' => 0, 'shifts_open' => 0, 'shifts_stale' => 0];
    $card = 'group bg-white p-6 md:p-10 rounded-[30px] md:rounded-[40px] border border-gray-100 shadow-sm hover:shadow-2xl hover:border-reversso transition-all flex flex-col items-start text-left';
    $num = 'w-12 h-12 md:w-16 md:h-16 bg-orange-50 rounded-2xl flex items-center justify-center text-reversso mb-4 md:mb-6 group-hover:scale-110 transition-transform font-black italic text-lg md:text-xl';
    $title = 'text-xl md:text-2xl font-black mb-2 md:mb-3 group-hover:text-reversso tracking-tight transition-colors uppercase italic';
    $desc = 'text-gray-500 text-sm md:text-base leading-relaxed font-medium';
@endphp

<div class="max-w-5xl mx-auto px-2 md:px-0">
    <header class="mb-8 md:mb-10">
        <h1 class="text-3xl md:text-4xl font-black text-gray-900 tracking-tighter mb-2 uppercase italic leading-none">
            Bienvenido, <span class="text-reversso">{{ explode(' ', auth()->user()->name)[0] }}</span>
        </h1>
        <p class="text-gray-500 font-bold italic uppercase text-[10px] md:text-xs tracking-widest">
            Seleccione un módulo para observar / administrar.
        </p>
    </header>

    {{-- PENDIENTES --}}
    @if($p['trips_pending'] || $p['shifts_stale'])
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
            @if($p['trips_pending'])
                <a href="{{ route('logistics.index', ['status' => 'pending']) }}" class="p-5 rounded-[28px] bg-orange-50 border border-orange-100 hover:shadow-lg transition-all">
                    <p class="text-3xl font-black text-reversso">{{ $p['trips_pending'] }}</p>
                    <p class="text-xs font-bold text-gray-700 mt-1">viajes por aprobar</p>
                </a>
            @endif
            @if($p['trips_edited'])
                <a href="{{ route('logistics.index', ['status' => 'pending']) }}" class="p-5 rounded-[28px] bg-blue-50 border border-blue-100 hover:shadow-lg transition-all">
                    <p class="text-3xl font-black text-blue-600">{{ $p['trips_edited'] }}</p>
                    <p class="text-xs font-bold text-gray-700 mt-1">de ellos fueron editados por el conductor</p>
                </a>
            @endif
            @if($p['shifts_stale'])
                <a href="{{ route('logistics.index') }}" class="p-5 rounded-[28px] bg-red-50 border border-red-100 hover:shadow-lg transition-all">
                    <p class="text-3xl font-black text-red-600">{{ $p['shifts_stale'] }}</p>
                    <p class="text-xs font-bold text-gray-700 mt-1">jornadas abiertas hace más de 12 h (posible olvido)</p>
                </a>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 md:gap-8">

        {{-- LOGÍSTICA --}}
        <a href="{{ route('logistics.index') }}" class="{{ $card }}">
            <div class="{{ $num }}">01</div>
            <h2 class="{{ $title }}">Logística</h2>
            <p class="{{ $desc }}">Revisar y aprobar viajes, ver quién está en ruta y exportar.</p>
        </a>

        {{-- ASISTENCIA --}}
        <a href="{{ route('attendance.report') }}" class="{{ $card }}">
            <div class="{{ $num }}">02</div>
            <h2 class="{{ $title }}">Asistencia</h2>
            <p class="{{ $desc }}">Horas, extras y recargos por conductor. Corregir o cerrar jornadas.</p>
        </a>

        {{-- USUARIOS --}}
        <a href="{{ route('users.index') }}" class="{{ $card }}">
            <div class="{{ $num }}">03</div>
            <h2 class="{{ $title }}">Usuarios</h2>
            <p class="{{ $desc }}">Gestionar cuentas, roles, estados y contraseñas.</p>
        </a>

    </div>
</div>
@endsection
