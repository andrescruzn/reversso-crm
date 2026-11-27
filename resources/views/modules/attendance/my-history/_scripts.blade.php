<script>
const ATTENDANCE_UPDATE_URL = @json(route('attendance.update', ['id' => '__ID__']));

function fillEditAttendanceModal(id, checkIn, checkOut, holiday) {
    document.getElementById('form-edit-attendance').action = ATTENDANCE_UPDATE_URL.replace('__ID__', id);
    document.getElementById('ea_check_in').value  = checkIn || '';
    document.getElementById('ea_check_out').value = checkOut || '';
    document.getElementById('ea_is_holiday').checked = String(holiday) === '1';
    document.getElementById('modal-edit-attendance').classList.remove('hidden');
}

function openEditAttendanceModal(btn) {
    fillEditAttendanceModal(btn.dataset.id, btn.dataset.checkIn, btn.dataset.checkOut, btn.dataset.holiday);
}

window.addEventListener('load', function () {
    const openModal = @json(session('open_modal'));
    if (openModal === 'modal-manual-attendance') {
        document.getElementById('modal-manual-attendance')?.classList.remove('hidden');
    }
    if (openModal === 'modal-edit-attendance') {
        fillEditAttendanceModal(
            @json(old('attendance_id')),
            @json(old('check_in')),
            @json(old('check_out')),
            @json(old('is_holiday') ? '1' : '0')
        );
    }
});
</script>
