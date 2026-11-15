<!--MODAL ELIMINAR AFILIACIONES-->
<div class="modal fade" id="modaleliminarfiliacion" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <form id="form-delete" class="p-0" action="{{ route('datos.users.destroyAfiliaciones', $user->id) }}"
                method="POST">
                @csrf
                @method('DELETE')
                <input type="hidden" name="IdAfiliacion" value="">
                <div class="p-4 md:p-5 text-center">
                    <svg class="mx-auto mb-0 text-gray-400 w-12 h-12" aria-hidden="true"
                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 20 20">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10 11V6m0 8h.01M19 10a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    <h3 class="my-2 text-lg font-normal text-gray-500 whitespace-pre-line">
                        ¿Estás seguro de que quieres eliminar este registro?
                    </h3>
                    <button type="button" data-bs-dismiss="modal"
                        class="py-2.5 px-3 ms-3 text-sm font-medium text-gray-900 focus:outline-none bg-white rounded-lg border border-gray-200 hover:bg-gray-100 hover:text-blue-700 focus:z-10 focus:ring-4 focus:ring-gray-100">
                        No, cancelar
                    </button>
                    <button type="submit"
                        class="text-white bg-red-600 hover:bg-red-800 focus:ring-4 focus:outline-none focus:ring-red-300 font-medium rounded-lg text-sm inline-flex items-center px-3 py-2.5 text-center">
                        Sí, estoy seguro
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
