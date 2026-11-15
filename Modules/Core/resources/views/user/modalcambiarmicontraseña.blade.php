<!--MODAL AGREGAR CATEGORIAS-->
<div class="modal fade" id="modalcambiarmicontraseña" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <form id="form{{ Auth::user()->id }}" class="p-0"
                action="{{ route('datos.users.password', Auth::user()->id) }}" method="POST">
                @csrf
                @method('PUT')
                <input type="text" name="username" autocomplete="username" class="hidden" />

                <div class="p-4 md:p-5">
                    <h5 class="fw-bold text-lg">Restablecer contraseña</h5>
                    <div class="col mb-2">
                        <label for="created" class="block mb-2 text-sm font-medium text-gray-900">Contraseña</label>
                        <input type="password" name="password" class="border border-gray-300 rounded p-2 w-full text-sm"
                            placeholder="Escribe tu contraseña" aria-label="Escribe tu contraseña" required
                            autocomplete="new-password" />
                        @error('password')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                        <div class="text-danger password-error{{ Auth::user()->id }}"></div>
                    </div>
                    <div class="col">
                        <label for="updated" class="block mb-2 text-sm font-medium text-gray-900">Confirmar
                            contraseña</label>
                        <input type="password" name="password_confirmation"
                            class="border border-gray-300 rounded p-2 w-full text-sm"
                            placeholder="Confirma tu contraseña" required autocomplete="new-password" />
                        @error('password_confirmation')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                        <div class="text-danger password-confirmation-error{{ Auth::user()->id }}"></div>
                    </div>
                    <div class="flex justify-center gap-4 mt-4">
                        <button type="button" data-bs-dismiss="modal"
                            class="py-2.5 px-4 text-sm font-medium text-gray-900 bg-white rounded-lg border border-gray-200 hover:bg-gray-100 hover:text-blue-700 transition">
                            Cancelar
                        </button>
                        <button type="submit" data-no-disabled
                            class="text-white bg-teal-900 hover:bg-teal-700 focus:ring-4 focus:outline-none focus:ring-teal-300 font-medium rounded-lg text-sm inline-flex items-center px-4 py-2.5">
                            Agregar
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('form{{ Auth::user()->id }}');
        form.addEventListener('submit', function(event) {
            console.log('submit');
            const password = form.password.value;
            const passwordConfirmation = form.password_confirmation.value;
            const passwordError = document.querySelector('.password-error{{ Auth::user()->id }}');
            const passwordConfirmationError = document.querySelector(
                '.password-confirmation-error{{ Auth::user()->id }}');

            const errorMessages = [];
            const errorConfirmMessages = [];

            // Validar longitud mínima
            if (password.length < 8) {
                errorMessages.push("La contraseña debe tener al menos 8 caracteres.");
            }

            // Validar mayúsculas, minúsculas, números y símbolos
            if (!/(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]/.test(password)) {
                errorMessages.push("La contraseña debe incluir letras, números y símbolos.");
            }

            // Validar confirmación
            if (password !== passwordConfirmation) {
                errorConfirmMessages.push("La confirmación de la contraseña no coincide.");
            }
            console.log(errorMessages);

            // Mostrar errores y prevenir el envío si hay errores
            if (errorMessages.length > 0)
                passwordError.innerHTML = errorMessages.join(' <br> ');
            else
                passwordError.textContent = "";

            if (errorConfirmMessages.length > 0)
                passwordConfirmationError.textContent = errorConfirmMessages.join('\n');
            else
                passwordConfirmationError.textContent = "";

            if (errorMessages.length > 0 || errorConfirmMessages.length > 0)
                event.preventDefault(); // Prevenir el envío del formulario
        });
    });
</script>
