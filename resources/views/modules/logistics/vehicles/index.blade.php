@extends('layouts.crm')

@section('module_title', 'Vehículos')

@php
    use App\Modules\Logistics\Fleet\Application\Services\VehicleOdometerService as Km;
@endphp

@section('content')
<div class="max-w-5xl mx-auto px-2 md:px-0">

    {{-- CABECERA --}}
    <div class="mb-8 md:mb-10">
        <h2 class="text-3xl md:text-4xl font-black text-gray-900 tracking-tighter uppercase italic leading-none">Vehículos</h2>
        <p class="text-gray-500 font-bold italic uppercase text-[10px] md:text-xs tracking-widest mt-1">
            Carros que los conductores pueden elegir al registrar un viaje
        </p>
    </div>

    {{-- AGREGAR --}}
    <form method="POST" action="{{ route('vehicles.store') }}" class="mb-6" autocomplete="off">
        @csrf
        <div class="bg-white p-4 md:p-6 rounded-[30px] border border-gray-100 shadow-sm">
            @if($errors->hasBag('addVehicle') && $errors->addVehicle->any())
                <div class="mb-4 p-3 bg-red-50 text-red-700 text-xs font-bold rounded-xl">
                    @foreach($errors->addVehicle->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif
            <div class="mb-4 grid grid-cols-1 md:grid-cols-2 gap-4 md:max-w-2xl">
                @include('modules.logistics.vehicles._segmented-picker', ['name' => 'type', 'legend' => 'Tipo', 'options' => \App\Modules\Logistics\Fleet\Infrastructure\Models\Vehicle::TYPES, 'prefix' => 'new_', 'selected' => 'carro', 'icons' => true])
                @include('modules.logistics.vehicles._segmented-picker', ['name' => 'ownership', 'legend' => 'De quién es', 'options' => \App\Modules\Logistics\Fleet\Infrastructure\Models\Vehicle::OWNERSHIPS, 'prefix' => 'new_', 'selected' => 'empresa'])
            </div>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3 md:gap-4">
                <div>
                    <label for="plate" class="block text-[9px] font-black text-gray-400 uppercase tracking-widest mb-1 ml-2">Placa</label>
                    <input type="text" id="plate" name="plate" value="{{ old('plate') }}" required maxlength="10" placeholder="ABC123"
                           class="w-full bg-gray-50 border-none rounded-xl px-4 py-3 text-base font-bold uppercase focus:ring-2 focus:ring-reversso">
                </div>
                <div>
                    <label for="initial_odometer" class="block text-[9px] font-black text-gray-400 uppercase tracking-widest mb-1 ml-2">Km actual</label>
                    <input type="number" id="initial_odometer" name="initial_odometer" value="{{ old('initial_odometer') }}" required min="0" inputmode="numeric" placeholder="00000"
                           class="w-full bg-gray-50 border-none rounded-xl px-4 py-3 text-base font-bold focus:ring-2 focus:ring-reversso">
                </div>
                <div>
                    <label for="description" class="block text-[9px] font-black text-gray-400 uppercase tracking-widest mb-1 ml-2">Descripción</label>
                    <input type="text" id="description" name="description" value="{{ old('description') }}" maxlength="100" placeholder="Opcional"
                           class="w-full bg-gray-50 border-none rounded-xl px-4 py-3 text-base font-bold focus:ring-2 focus:ring-reversso">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full bg-reversso text-white py-3 rounded-xl font-black text-[11px] uppercase tracking-widest hover:bg-orange-600 active:scale-[0.98] transition-all">
                        + Agregar
                    </button>
                </div>
            </div>
        </div>
    </form>

    {{-- LISTA --}}
    <div class="space-y-4">
        @forelse($vehicles as $v)
            @php
                $reading = $readings[$v->plate] ?? null;
                $month = $monthUsage[$v->plate] ?? null;
            @endphp
            <div class="bg-white rounded-[30px] border border-gray-100 shadow-sm p-5 md:p-6 {{ $v->is_active ? '' : 'opacity-60' }}">
                <div class="flex flex-col md:flex-row md:items-center gap-4">
                    {{-- Placa --}}
                    <div class="md:w-48">
                        <div class="inline-block bg-yellow-300 text-gray-900 font-black text-xl tracking-widest px-4 py-1.5 rounded-lg border-2 border-gray-900">
                            {{ $v->plate }}
                        </div>
                        <p class="mt-2 text-xs font-black uppercase tracking-wider text-gray-900">{{ $v->typeLabel() }} · {{ $v->ownershipLabel() }}</p>
                        <p class="text-xs font-bold text-gray-500">{{ $v->description ?: 'Sin descripción' }}</p>
                        @unless($v->is_active)
                            <span class="inline-block mt-1 text-[10px] font-black uppercase tracking-wider text-red-600">Desactivado</span>
                        @endunless
                    </div>

                    {{-- Cifras --}}
                    <div class="grid grid-cols-3 gap-3 flex-1">
                        <div class="bg-gray-50 rounded-2xl p-3">
                            <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest">Último km</p>
                            <p class="text-lg font-black text-gray-900">{{ $reading ? Km::km($reading['km']) : '—' }}</p>
                            @if($reading)
                                <p class="text-[10px] font-bold text-gray-500 leading-tight">
                                    {{ $reading['at']->format('d/m/Y') }}{{ $reading['by'] ? ' · ' . $reading['by'] : '' }}
                                    @if($reading['source'] === 'registro')<br>(al registrarlo)@endif
                                </p>
                            @endif
                        </div>
                        <div class="bg-gray-50 rounded-2xl p-3">
                            <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest">Este mes</p>
                            <p class="text-lg font-black text-gray-900">{{ Km::km($month->km ?? 0) }} km</p>
                            <p class="text-[10px] font-bold text-gray-500">{{ $month->trips ?? 0 }} viajes</p>
                        </div>
                        <div class="bg-gray-50 rounded-2xl p-3">
                            <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest">Total viajes</p>
                            <p class="text-lg font-black text-gray-900">{{ $totalTrips[$v->plate] ?? 0 }}</p>
                            <p class="text-[10px] font-bold text-gray-500">Agregado {{ $v->created_at?->format('d/m/Y') }}{{ $v->creator ? ' · ' . $v->creator->name : '' }}</p>
                        </div>
                    </div>
                </div>

                {{-- Acciones --}}
                <div class="mt-4 pt-4 border-t border-gray-100 flex flex-col md:flex-row gap-3">
                    <form method="POST" action="{{ route('vehicles.update', $v->id) }}" class="flex gap-2 flex-1">
                        @csrf
                        @method('PUT')
                        <label for="type-{{ $v->id }}" class="sr-only">Tipo de {{ $v->plate }}</label>
                        <select id="type-{{ $v->id }}" name="type"
                                class="bg-gray-50 border-none rounded-xl px-3 py-2.5 text-sm font-bold focus:ring-2 focus:ring-reversso">
                            @foreach(\App\Modules\Logistics\Fleet\Infrastructure\Models\Vehicle::TYPES as $value => $text)
                                <option value="{{ $value }}" @selected($v->type === $value)>{{ $text }}</option>
                            @endforeach
                        </select>
                        <label for="owner-{{ $v->id }}" class="sr-only">De quién es {{ $v->plate }}</label>
                        <select id="owner-{{ $v->id }}" name="ownership"
                                class="bg-gray-50 border-none rounded-xl px-3 py-2.5 text-sm font-bold focus:ring-2 focus:ring-reversso">
                            @foreach(\App\Modules\Logistics\Fleet\Infrastructure\Models\Vehicle::OWNERSHIPS as $value => $text)
                                <option value="{{ $value }}" @selected($v->ownership === $value)>{{ $text }}</option>
                            @endforeach
                        </select>
                        <label for="desc-{{ $v->id }}" class="sr-only">Descripción de {{ $v->plate }}</label>
                        <input type="text" id="desc-{{ $v->id }}" name="description" value="{{ $v->description }}" maxlength="100" placeholder="Descripción"
                               class="flex-1 min-w-0 bg-gray-50 border-none rounded-xl px-4 py-2.5 text-sm font-bold focus:ring-2 focus:ring-reversso">
                        <button type="submit" class="px-4 py-2.5 rounded-xl bg-gray-900 text-white text-[11px] font-black uppercase tracking-widest">Guardar</button>
                    </form>

                    <form method="POST" action="{{ route('vehicles.toggle-active', $v->id) }}"
                          data-confirm="{{ $v->is_active ? '¿Desactivar ' . $v->plate . '? Ya no aparecerá en la lista de los conductores. Sus viajes no cambian.' : '¿Activar ' . $v->plate . '?' }}"
                          @if(!$v->is_active) data-confirm-variant="success" data-confirm-ok="Activar" @else data-confirm-ok="Desactivar" @endif>
                        @csrf
                        <button type="submit"
                                class="w-full md:w-auto px-4 py-2.5 rounded-xl text-[11px] font-black uppercase tracking-widest {{ $v->is_active ? 'bg-red-50 text-red-600 hover:bg-red-100' : 'bg-green-50 text-green-700 hover:bg-green-100' }}">
                            {{ $v->is_active ? 'Desactivar' : 'Activar' }}
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-[30px] border border-gray-100 p-10 text-center text-sm font-bold text-gray-500">
                No hay vehículos. Agrega el primero arriba.
            </div>
        @endforelse
    </div>
</div>
@endsection
