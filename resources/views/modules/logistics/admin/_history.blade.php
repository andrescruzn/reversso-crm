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

        @include('modules.logistics.admin._history-table')

        @include('modules.logistics.admin._history-cards')

        @if($completedToday->hasPages())
        <div class="px-6 md:px-8 py-6 bg-gray-50 border-t border-gray-100 custom-pagination">{{ $completedToday->links() }}</div>
        @endif
    </div>
