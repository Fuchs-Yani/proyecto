<script>
    // Aplica el tema guardado antes del primer pintado para evitar el destello claro.
    (function () {
        try {
            if (localStorage.getItem('theme') === 'dark') {
                document.documentElement.classList.add('dark');
            }
        } catch (error) {
            // Sin acceso a localStorage se mantiene el tema claro.
        }
    })();
</script>
