<script>
(function () {
    const items = () => [...document.querySelectorAll('.bulk-item')];
    const btn = document.getElementById('bulk-approve-btn');
    const count = document.getElementById('bulk-count');
    const all = document.getElementById('bulk-all');

    function refresh() {
        // Desktop y móvil tienen la misma casilla: contar ids únicos
        const ids = new Set(items().filter(i => i.checked).map(i => i.value));
        count.textContent = ids.size;
        btn.disabled = ids.size === 0;
    }

    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('bulk-item')) {
            // Sincronizar la casilla gemela (desktop/móvil) del mismo viaje
            items().filter(i => i.value === e.target.value).forEach(i => { i.checked = e.target.checked; });
            refresh();
        }
        if (e.target === all) {
            items().forEach(i => { i.checked = all.checked; });
            refresh();
        }
    });
    refresh();
})();
</script>
