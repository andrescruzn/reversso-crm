@extends('layouts.crm')

@section('module_title', 'Mi Asistencia')

@section('content')

@php
    $totalDays    = (int) ($totals->days ?? 0);
    $totalMinutes = (int) ($totals->total_minutes ?? 0);
    $totalH       = (int) floor($totalMinutes / 60);
    $totalM       = $totalMinutes % 60;
    $avgMinutes   = $totalDays > 0 ? (int) round($totalMinutes / $totalDays) : 0;
    $avgH         = (int) floor($avgMinutes / 60);
    $avgM         = $avgMinutes % 60;
@endphp

@include('modules.attendance.my-history._header')

@include('modules.attendance.my-history._stats')

{{-- ============================================================ --}}
{{-- TABLA --}}
{{-- ============================================================ --}}
<div class="bg-white rounded-[35px] shadow-sm border border-gray-100 overflow-hidden">

    @include('modules.attendance.my-history._table-desktop')

    @include('modules.attendance.my-history._cards-mobile')

    {{-- PAGINACIÓN --}}
    <div class="px-6 py-5 border-t border-gray-100">
        {{ $records->links() }}
    </div>
</div>

@include('modules.attendance.my-history._modal-manual')

@include('modules.attendance.my-history._modal-edit')

@include('modules.attendance.my-history._scripts')

@endsection
