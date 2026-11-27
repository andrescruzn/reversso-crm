@extends('layouts.crm')

@section('module_title', 'MI BITÁCORA DE VIAJES')

@section('content')

@include('modules.logistics.conductor._header')

{{-- 2. GRILLA --}}
<div class="bg-white rounded-[35px] shadow-2xl border border-gray-100 overflow-hidden text-xs">

    @include('modules.logistics.conductor._trips-table')

    @include('modules.logistics.conductor._trips-cards')

    {{-- PAGINACION --}}
    <div class="px-6 py-5 border-t border-gray-100">
        {{ $trips->links() }}
    </div>
</div>

@include('modules.logistics.conductor._modal-start')
@include('modules.logistics.conductor._modal-end')
@include('modules.logistics.conductor._modal-manual')
@include('modules.logistics.conductor._modal-edit')
@include('modules.logistics.conductor._modal-obs')
@include('modules.logistics.conductor._modal-add-vehicle')

@include('modules.logistics.conductor._scripts')

@endsection
