@extends('layouts.crm')

@section('module_title', 'Supervisión Logística')

@section('content')
<div class="max-w-7xl mx-auto px-2 md:px-0">

    @include('modules.logistics.admin._metrics')

    @include('modules.logistics.admin._filters')

    @include('modules.logistics.admin._in-route')

    @include('modules.logistics.admin._people-table', [
        'people' => $inPlant, 'title' => 'Personal en Planta', 'empty' => 'No hay personal en planta',
        'headerClass' => 'bg-gray-100 text-gray-500', 'titleClass' => 'text-gray-500',
        'badge' => 'En Planta', 'badgeClass' => 'text-gray-400',
    ])

    @include('modules.logistics.admin._people-table', [
        'people' => $outOfBase, 'title' => 'Fuera de Base', 'empty' => 'No hay personal fuera de base',
        'headerClass' => 'bg-blue-500 text-white', 'titleClass' => 'text-white',
        'badge' => 'Fuera de Base', 'badgeClass' => 'text-blue-500',
    ])

    @include('modules.logistics.admin._history')
</div>
@include('modules.logistics.admin._scripts')
@endsection
