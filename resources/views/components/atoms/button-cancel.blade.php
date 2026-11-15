<a href="#" id="button-cancel"
    class="block w-100 text-decoration-none text-center text-slate-900 bg-slate-200 rounded-md p-2 fw-bold">Regresar</a>

<script>
    document.addEventListener('DOMContentLoaded', async (e) => {
        let links = document.getElementById('links-header');
        let urls = window.location.pathname.split('/');
        urls.shift();
        urls.pop();

        // Construir la URL base
        let baseUrl = '/' + urls.join('/');

        // Extraer los parámetros de la URL actual
        let currentParams = new URLSearchParams(window.location.search);

        // Concatenar la URL base con los parámetros actuales
        let fullUrl = `${baseUrl}?${currentParams.toString()}`;

        // Asignar la URL completa al botón
        document.getElementById('button-cancel').href = fullUrl;

        // document.getElementById('button-cancel').href = '/' + urls.join('/');
    })
</script>
