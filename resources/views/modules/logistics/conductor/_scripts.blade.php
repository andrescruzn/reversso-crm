{{-- JS de la bitácora: modales, edición y autocompletado --}}
<script>
    /**
     * ✅ AUTO-OPEN modal dependiendo de lo que mande el Controller.
     * - start -> session('open_modal') = modal-start-trip
     * - end   -> session('open_modal') = modal-end-trip
     */
    window.addEventListener('load', function () {
        const openModal = @json(session('open_modal'));

        if (!openModal) return;

        if (openModal === 'modal-start-trip') {
            const el = document.getElementById('modal-start-trip');
            if (el) el.classList.remove('hidden');
            return;
        }

        if (openModal === 'modal-end-trip') {
            // Si viene tracking_id, lo seteamos
            const trackingId = @json(old('tracking_id'));
            if (trackingId) {
                const input = document.getElementById('end_tracking_id');
                if (input) input.value = trackingId;
            }
            const el = document.getElementById('modal-end-trip');
            if (el) el.classList.remove('hidden');
            return;
        }

        if (openModal === 'modal-add-vehicle') {
            openAddVehicleModal(@json(old('return_modal', 'modal-start-trip')));
            return;
        }

        if (openModal === 'modal-manual-trip') {
            const el = document.getElementById('modal-manual-trip');
            if (el) el.classList.remove('hidden');
            return;
        }

        if (openModal === 'modal-edit-trip') {
            fillEditTripModal({
                id: @json(old('trip_id')),
                vehicle_plate: @json(old('vehicle_plate')),
                origin: @json(old('origin')),
                destination: @json(old('destination')),
                start_time: @json(old('start_time')),
                end_time: @json(old('end_time')),
                start_odometer: @json(old('start_odometer')),
                end_odometer: @json(old('end_odometer')),
                is_holiday: @json((bool) old('is_holiday')),
                observations: @json(old('observations')),
            });
            return;
        }
    });

    const TRIP_UPDATE_URL = @json(route('logistics.my-trip.update', ['id' => '__ID__']));

    function fillEditTripModal(t) {
        document.getElementById('form-edit-trip').action = TRIP_UPDATE_URL.replace('__ID__', t.id);
        // La placa de un viaje viejo puede no estar en el catálogo: se agrega su tarjeta
        selectVehicle(document.getElementById('et_vehicle_plate'), t.vehicle_plate);

        ['origin', 'destination', 'start_time', 'end_time', 'start_odometer', 'end_odometer', 'observations']
            .forEach(function (f) {
                const el = document.getElementById('et_' + f);
                if (el) el.value = (t[f] === null || t[f] === undefined) ? '' : t[f];
            });
        document.getElementById('et_is_holiday').checked = !!t.is_holiday;
        updateVehicleHint(document.getElementById('et_vehicle_plate'), false);
        document.getElementById('modal-edit-trip').classList.remove('hidden');
    }

    function openEditTripModal(btn) {
        try {
            fillEditTripModal(JSON.parse(btn.dataset.trip));
        } catch (e) {
            console.error('[Reversso] No se pudo abrir la edición del viaje', e);
        }
    }

    function openEndTripModal(btnOrId) {
        // Soporta botón o id
        let id = null;
        let start = null;

        // Si llega un elemento del DOM (button)
        if (btnOrId instanceof HTMLElement) {
            id = btnOrId.getAttribute('data-id');
            start = btnOrId.getAttribute('data-start');
        } else {
            // fallback: si solo mandan el id
            id = btnOrId;
        }

        // Set tracking id
        const idInput = document.getElementById('end_tracking_id');
        if (idInput) idInput.value = id || '';

        // Set km inicial readonly
        const startDisplay = document.getElementById('start_odometer_display');
        if (startDisplay) startDisplay.value = start ?? '';

        // end_odometer: min dinámico (start + 1) o limpiar min si no hay start
        const endInput = document.querySelector('#modal-end-trip input[name="end_odometer"]');
        if (endInput) {
            if (start !== null && start !== '' && !Number.isNaN(Number(start))) {
                const minVal = Number(start) + 1;
                endInput.setAttribute('min', String(minVal));
            } else {
                // evita que quede min viejo de un viaje anterior
                endInput.setAttribute('min', '0');
            }
        }

        document.getElementById('modal-end-trip')?.classList.remove('hidden');
    }

    function closeEndTripModal() {
        document.getElementById('modal-end-trip')?.classList.add('hidden');
    }

    function openObservationsModal(text) {
        const el = document.getElementById('obs_content');
        if (el) el.textContent = text || '';
        document.getElementById('modal-view-obs').classList.remove('hidden');
    }

    function closeObservationsModal() {
        document.getElementById('modal-view-obs').classList.add('hidden');
    }

    /**
     * Combobox autocompletable reutilizable.
     * Crea un dropdown de sugerencias debajo del input.
     */
    function initCombobox(inputId, suggestions) {
        const input = document.getElementById(inputId);
        if (!input || !suggestions.length) return;

        const wrapper = input.closest('.combobox-wrapper');
        if (!wrapper) return;

        // Crear dropdown
        const dropdown = document.createElement('div');
        dropdown.className = 'absolute left-0 right-0 top-full mt-1 bg-white border border-gray-200 rounded-2xl shadow-lg max-h-48 overflow-y-auto z-50 hidden';
        wrapper.appendChild(dropdown);

        let activeIndex = -1;
        let filtered = [];

        function render() {
            dropdown.innerHTML = '';
            activeIndex = -1;

            const query = input.value.trim().toLowerCase();
            if (!query) {
                dropdown.classList.add('hidden');
                return;
            }

            filtered = suggestions.filter(s => s.toLowerCase().includes(query));
            if (!filtered.length) {
                dropdown.classList.add('hidden');
                return;
            }

            filtered.forEach((item, i) => {
                const opt = document.createElement('div');
                opt.textContent = item;
                opt.className = 'px-4 py-2.5 text-sm font-bold text-gray-700 cursor-pointer hover:bg-orange-50 hover:text-reversso transition-colors';
                if (i === 0) opt.classList.add('rounded-t-2xl');
                if (i === filtered.length - 1) opt.classList.add('rounded-b-2xl');
                opt.addEventListener('mousedown', function (e) {
                    e.preventDefault();
                    input.value = item;
                    dropdown.classList.add('hidden');
                    input.focus();
                });
                dropdown.appendChild(opt);
            });

            dropdown.classList.remove('hidden');
        }

        function highlight(idx) {
            const items = dropdown.children;
            for (let i = 0; i < items.length; i++) {
                items[i].classList.toggle('bg-orange-50', i === idx);
                items[i].classList.toggle('text-reversso', i === idx);
            }
        }

        input.addEventListener('input', render);
        input.addEventListener('focus', render);

        input.addEventListener('keydown', function (e) {
            if (dropdown.classList.contains('hidden')) return;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                activeIndex = Math.min(activeIndex + 1, filtered.length - 1);
                highlight(activeIndex);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                activeIndex = Math.max(activeIndex - 1, 0);
                highlight(activeIndex);
            } else if (e.key === 'Enter' && activeIndex >= 0) {
                e.preventDefault();
                input.value = filtered[activeIndex];
                dropdown.classList.add('hidden');
            } else if (e.key === 'Escape') {
                dropdown.classList.add('hidden');
            }
        });

        input.addEventListener('blur', function () {
            // Small delay to allow mousedown on option
            setTimeout(() => dropdown.classList.add('hidden'), 150);
        });
    }

    // ==================================================================
    // Vehículos (catálogo): último km, sugerencia y "Agregar vehículo"
    // ==================================================================
    /** Marca la tarjeta de esa placa; si no existe (viaje viejo fuera del catálogo), la crea. */
    function selectVehicle(picker, plate) {
        if (!picker) return;
        picker.querySelectorAll('input[name="vehicle_plate"]').forEach(r => { r.checked = false; });
        if (!plate) return;

        const prefix = picker.dataset.prefix || '';
        let radio = document.getElementById(prefix + 'vp_' + plate);
        if (!radio) {
            const tpl = document.getElementById('vehicle-card-template');
            const html = tpl.innerHTML.replaceAll('__PLATE__', plate).replaceAll('__PREFIX__', prefix);
            picker.querySelector('[data-vehicle-options]').insertAdjacentHTML('beforeend', html);
            radio = document.getElementById(prefix + 'vp_' + plate);
        }
        radio.checked = true;
    }

    /** Pista "Último km registrado" y, si corresponde, sugerir el km inicial. */
    function updateVehicleHint(picker, autofill) {
        if (!picker) return;
        const radio = picker.querySelector('input[name="vehicle_plate"]:checked');
        const hint = document.getElementById(picker.dataset.hintTarget);
        const km = radio && radio.dataset.km ? Number(radio.dataset.km) : null;

        if (hint) {
            hint.textContent = km !== null
                ? 'Último km registrado: ' + km.toLocaleString('es-CO') + (radio.dataset.at ? ' (' + radio.dataset.at + ')' : '')
                : '';
            hint.classList.toggle('hidden', km === null);
        }

        // Sugerir el km inicial solo si el conductor no ha escrito uno
        const kmInput = document.getElementById(picker.dataset.kmTarget);
        if (autofill && kmInput && km !== null && (kmInput.value === '' || kmInput.dataset.autofilled === '1')) {
            kmInput.value = km;
            kmInput.dataset.autofilled = '1';
        }
    }

    document.querySelectorAll('[data-vehicle-picker]').forEach(function (picker) {
        const autofill = picker.dataset.autofill === '1';
        picker.addEventListener('change', () => updateVehicleHint(picker, autofill));
        const kmInput = document.getElementById(picker.dataset.kmTarget);
        if (kmInput) kmInput.addEventListener('input', () => { kmInput.dataset.autofilled = '0'; });
        if (picker.querySelector('input[name="vehicle_plate"]:checked')) updateVehicleHint(picker, autofill);
    });

    function openAddVehicleModal(returnModal) {
        document.getElementById('av_return_modal').value = returnModal || 'modal-start-trip';
        if (returnModal) document.getElementById(returnModal)?.classList.add('hidden');
        document.getElementById('modal-add-vehicle').classList.remove('hidden');
        setTimeout(() => document.getElementById('av_plate')?.focus(), 50);
    }

    function closeAddVehicleModal() {
        document.getElementById('modal-add-vehicle').classList.add('hidden');
        const back = document.getElementById('av_return_modal').value;
        if (back) document.getElementById(back)?.classList.remove('hidden');
    }

    // Inicializar comboboxes (modal inicio viaje)
    initCombobox('origin', @json($locations));
    initCombobox('destination', @json($locations));

    // Inicializar comboboxes (modal viaje manual)
    initCombobox('mt_origin', @json($locations));
    initCombobox('mt_destination', @json($locations));
    initCombobox('et_origin', @json($locations));
    initCombobox('et_destination', @json($locations));
</script>
