{{-- resources/views/components/button-edition-hability.blade.php --}}
@props(['route'])

@php
    use App\Helpers\PermissionHelper;
    $permissions = PermissionHelper::getUserPermissions();
@endphp

@if (in_array($route, $permissions->toArray()))
    {{-- data-edicion-propia: este componente maneja el clic; public/app/index.js lo ignora (si no, se activaba dos veces) --}}
    <button
        id="btn-habilitar-edicion"
        data-edicion-propia
        type="button"
        class="dsh-btn dsh-btn-secondary"
    >
        <i class="bi bi-pencil"></i>
        <span>Habilitar edición</span>
    </button>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const btnHabilitar = document.getElementById('btn-habilitar-edicion');

            btnHabilitar?.addEventListener('click', function() {
                const elements = document.querySelectorAll('[data-undisabled]');
                let isEditing = false;

                elements.forEach(element => {
                    if (element.hasAttribute('disabled')) {
                        element.removeAttribute('disabled');
                        element.classList.add('border-indigo-400', 'bg-indigo-50');
                        isEditing = true;
                    } else {
                        element.setAttribute('disabled', true);
                        element.classList.remove('border-indigo-400', 'bg-indigo-50');
                    }
                });

                // Cambiar texto e icono del botón
                if (isEditing) {
                    btnHabilitar.innerHTML = '<i class="bi bi-x-lg"></i> <span>Cancelar edición</span>';
                    btnHabilitar.classList.remove('dsh-btn-secondary');
                    btnHabilitar.classList.add('dsh-btn-warning');
                } else {
                    btnHabilitar.innerHTML = '<i class="bi bi-pencil"></i> <span>Habilitar edición</span>';
                    btnHabilitar.classList.remove('dsh-btn-warning');
                    btnHabilitar.classList.add('dsh-btn-secondary');
                }
            });
        });
    </script>
@endif
