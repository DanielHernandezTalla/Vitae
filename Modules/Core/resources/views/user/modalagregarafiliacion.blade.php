<!--MODAL AGREGAR CATEGORIAS-->
<div class="modal fade" id="modalagregarafiliacion" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <form id="formafiliacion" class="p-0" action="{{ route('datos.users.afiliaciones', $user->id) }}" method="POST">
                @csrf
                <input type="hidden" name="updateName" value="2">

                <div class="p-4 md:p-5">
                    <h5 class="fw-bold text-lg">Agregar afiliación</h5>

                    {{-- <div class="col mb-2">
                        <label for="name_filial" class="form-label">Nombre afiliación</label>
                        <input type="text" id="name_filial" name="name_filial" class="form-control"
                            placeholder="Escribe el nombre de la afiliación" required />
                        @error('name_filial')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                        <div class="text-danger name_filial-error"></div>
                    </div> --}}
                    {{-- <div class="col mb-2">
                        <label for="table_name" class="form-label">Db table</label>
                        <input type="text" id="table_name" name="table_name" class="form-control"
                            placeholder="Escribe el nombre de la tabla a que hace referencia" required />
                        @error('table_name')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                        <div class="text-danger table_name-error"></div>
                    </div> --}}
                    <div class="col mb-2">
                        <label for="serie_filial" class="form-label">Serie filial</label>
                        <input type="text" id="serie_filial" name="serie_filial" class="form-control"
                            placeholder="Escribe la serie filial" required />
                        @error('serie_filial')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                        <div class="text-danger serie_filial-error"></div>
                    </div>
                    <div class="col mb-2">
                        <label for="sitema_id" class="form-label">Sistema</label>
                        <select id="sitema_id" name="sitema_id" class="form-control" required>
                            <option value="">Seleccione un sistema</option>
                            @foreach ($sistemas as $sistema)
                                <option value="{{ $sistema->id }}">{{ $sistema->name }} / {{ $sistema->db_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('sitema_id')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                        <div class="text-danger sitema_id-error"></div>
                    </div>
                    {{-- <div class="col mb-2">
                        <label for="table_name" class="form-label">Db table</label>
                        <input type="text" id="table_name" name="table_name" class="form-control"
                            placeholder="Escribe el nombre de la tabla a que hace referencia" required />
                        @error('table_name')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                        <div class="text-danger table_name-error"></div>
                    </div> --}}
                    <div class="flex justify-center gap-4 mt-4">
                        <button type="button" data-bs-dismiss="modal"
                            class="py-2.5 px-4 text-sm font-medium text-gray-900 bg-white rounded-lg border border-gray-200 hover:bg-gray-100 hover:text-blue-700 transition">
                            Cancelar
                        </button>
                        <button type="submit"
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
        const form = document.getElementById('form');
        form?.addEventListener('submit', function(event) {
            const password = form.password.value;
            const passwordConfirmation = form.password_confirmation.value;
            const passwordError = document.querySelector('.password-error');
            const passwordConfirmationError = document.querySelector(
                '.password-confirmation-error');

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
