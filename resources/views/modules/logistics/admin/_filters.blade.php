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
