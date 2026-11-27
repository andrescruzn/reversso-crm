{{-- Historial de cambios de un registro. Espera: $history (Collection<Audit>) --}}
@php
    $fieldLabels = [
        'check_in' => 'Entrada', 'check_out' => 'Salida', 'is_holiday' => 'Festivo', 'status' => 'Estado',
        'vehicle_plate' => 'Placa', 'origin' => 'Origen', 'destination' => 'Destino',
        'start_time' => 'Inicio', 'end_time' => 'Fin', 'start_odometer' => 'Km inicial',
        'end_odometer' => 'Km final', 'observations' => 'Observaciones', 'approved_by' => 'Aprobación',
    ];
    $fmt = function ($field, $value) {
        if ($value === null || $value === '') return '—';
        if (is_bool($value) || in_array($field, ['is_holiday'], true)) return $value ? 'Sí' : 'No';
        if ($field === 'status') return ['active' => 'Abierta', 'completed' => 'Cerrada'][$value] ?? (string) $value;
        if (in_array($field, ['check_in', 'check_out', 'start_time', 'end_time'], true)) {
            try { return \Carbon\Carbon::parse($value)->format('d/m/Y H:i'); } catch (\Throwable $e) { return (string) $value; }
        }
        return (string) $value;
    };
@endphp

<div class="bg-white p-6 md:p-8 rounded-[35px] shadow-sm border border-gray-100">
    <h3 class="font-black text-gray-900 text-lg uppercase italic tracking-tight mb-4">Historial de cambios</h3>

    @forelse($history as $entry)
        <div class="py-4 {{ !$loop->last ? 'border-b border-gray-100' : '' }}">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="font-black text-gray-900">{{ $entry->label() }}</span>
                <span class="text-gray-500">· {{ $entry->user->name ?? 'Sistema' }}</span>
                <span class="text-gray-400">· {{ $entry->created_at->format('d/m/Y H:i') }}</span>
            </div>

            @if($entry->reason)
                <p class="mt-1 text-xs text-gray-700"><span class="font-bold">Motivo:</span> {{ $entry->reason }}</p>
            @endif

            @php
                $old = $entry->old_values ?? [];
                $new = $entry->new_values ?? [];
                $fields = array_unique(array_merge(array_keys($old), array_keys($new)));
            @endphp

            @if(count($fields) && !in_array($entry->action, ['approved', 'disapproved'], true))
                <ul class="mt-2 space-y-1 text-xs text-gray-600">
                    @foreach($fields as $field)
                        @continue($field === 'approved_by')
                        <li>
                            <span class="font-bold">{{ $fieldLabels[$field] ?? $field }}:</span>
                            @if(array_key_exists($field, $old) && array_key_exists($field, $new))
                                <span class="line-through text-gray-400">{{ $fmt($field, $old[$field]) }}</span>
                                → <span class="text-gray-900">{{ $fmt($field, $new[$field]) }}</span>
                            @elseif(array_key_exists($field, $new))
                                {{ $fmt($field, $new[$field]) }}
                            @else
                                {{ $fmt($field, $old[$field]) }}
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @empty
        <p class="text-xs text-gray-400 italic">Sin cambios registrados.</p>
    @endforelse
</div>
