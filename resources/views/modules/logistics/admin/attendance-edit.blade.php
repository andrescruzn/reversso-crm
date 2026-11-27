@extends('layouts.crm')

@section('module_title', 'Corregir Jornada')

@section('content')
@php
    $isOpen = $attendance->check_out === null;
    $input = 'w-full bg-gray-50 border-none rounded-2xl p-4 text-sm font-bold focus:ring-2 focus:ring-reversso outline-none';
    $label = 'block text-[10px] font-black text-gray-400 uppercase mb-2 ml-2 tracking-widest';
@endphp

<div class="max-w-5xl mx-auto px-2 md:px-0">
    <div class="mb-8">
        <a href="{{ route('attendance.report', ['user_id' => $attendance->user_id]) }}" class="text-[10px] font-black text-reversso uppercase tracking-widest hover:underline">
            ← Volver al reporte de {{ $attendance->user->name ?? 'conductor' }}
        </a>
        <h2 class="text-2xl md:text-3xl font-black text-gray-900 italic uppercase tracking-tighter mt-2">
            {{ $isOpen ? 'Cerrar jornada abierta' : 'Corregir jornada' }}
        </h2>
        <p class="text-xs text-gray-500 mt-1">
            {{ $attendance->user->name ?? '' }} ·
            Entrada {{ $attendance->check_in->format('d/m/Y H:i') }}
            @if($isOpen)
                · <span class="text-red-600 font-bold">sin salida (abierta hace {{ (int) floor($attendance->check_in->diffInMinutes(now()) / 60) }} h)</span>
            @else
                · Salida {{ $attendance->check_out->format('d/m/Y H:i') }}
            @endif
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 md:gap-8">
        <div class="md:col-span-2 space-y-6">
            <form action="{{ route('attendance.admin.update', $attendance->id) }}" method="POST"
                  class="bg-white p-6 md:p-8 rounded-[35px] shadow-sm border border-gray-100 space-y-5">
                @csrf
                @method('PUT')

                @if($errors->any())
                    <div class="p-4 bg-red-50 text-red-700 text-xs font-bold rounded-2xl space-y-1">
                        @foreach($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="{{ $label }}">Entrada</label>
                        <input type="datetime-local" name="check_in" required class="{{ $input }}"
                               value="{{ old('check_in', $attendance->check_in->format('Y-m-d\TH:i')) }}">
                    </div>
                    <div>
                        <label class="{{ $label }}">Salida</label>
                        <input type="datetime-local" name="check_out" required class="{{ $input }}"
                               value="{{ old('check_out', optional($attendance->check_out)->format('Y-m-d\TH:i')) }}">
                    </div>
                </div>

                <label class="flex items-center gap-3 p-4 bg-gray-50 rounded-2xl cursor-pointer">
                    <input type="checkbox" name="is_holiday" value="1" class="h-5 w-5"
                           {{ old('is_holiday', $attendance->is_holiday) ? 'checked' : '' }}>
                    <span class="text-xs font-black text-gray-700 uppercase italic">Marcar como festivo (además de domingos y festivos oficiales)</span>
                </label>

                <div>
                    <label class="{{ $label }}">Motivo de la corrección (obligatorio)</label>
                    <textarea name="reason" rows="3" required class="{{ $input }} resize-none"
                              placeholder="Ej.: El conductor olvidó marcar salida; confirmó por WhatsApp que salió a las 17:30.">{{ old('reason') }}</textarea>
                </div>

                <p class="text-[11px] text-gray-500">Máximo {{ $maxHours }} h por jornada. Las horas extra se recalculan al guardar.</p>

                <button type="submit" class="w-full bg-gray-900 hover:bg-black text-white font-black py-5 rounded-2xl uppercase text-xs tracking-widest shadow-xl transition-all">
                    {{ $isOpen ? 'Cerrar jornada' : 'Guardar corrección' }}
                </button>
            </form>

            <form action="{{ route('attendance.admin.destroy', $attendance->id) }}" method="POST"
                  class="bg-white p-6 md:p-8 rounded-[35px] shadow-sm border border-red-100 space-y-4"
                  data-confirm="¿Anular esta jornada? Dejará de contar en los reportes (queda en el historial)." data-confirm-ok="Anular">
                @csrf
                @method('DELETE')
                <h3 class="font-black text-red-600 text-sm uppercase italic tracking-tight">Anular jornada</h3>
                <p class="text-xs text-gray-500">Úsalo para jornadas duplicadas o registradas por error.</p>
                <textarea name="reason" rows="2" required class="{{ $input }} resize-none" placeholder="Motivo de la anulación"></textarea>
                <button type="submit" class="w-full border border-red-200 text-red-600 hover:bg-red-50 font-black py-4 rounded-2xl uppercase text-xs tracking-widest transition-all">
                    Anular jornada
                </button>
            </form>
        </div>

        <div class="md:col-span-1">
            @include('modules.logistics.admin._audit-history', ['history' => $history])
        </div>
    </div>
</div>
@endsection
