{{--
    showAlert(tipo, mensaje): la usan los modales y catálogos de administración. Sale en el mismo aviso que el resto de
    Vitae (x-aviso); los de error y advertencia duran más. Los mensajes de sesión los muestra x-aviso.
--}}
<script>
    window.showAlert = function(tipo, mensaje) {
        Alpine.store('aviso').mostrar(mensaje, { duracion: tipo === 'success' ? 3000 : 6000 });
    };
</script>
