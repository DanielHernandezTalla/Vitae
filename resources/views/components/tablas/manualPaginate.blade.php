<div class="container mx-auto px-4 py-0">
    <!-- Paginado -->
    <div class="mt-0 flex justify-center">
        <nav>
            <ul class="flex flex-wrap space-x-2 m-0 p-0">
                @if ($paginaActual > 1)
                    {{-- <li>
                        <form class="form-paginate-items p-0">
                            <input type="hidden" name="page" value="{{ 1 }}">
                            <input type="hidden" name="maximoPaginas" value="{{ $maximoPaginas }}">
                            <button type="submit"
                                class="px-4 py-2 border rounded text-[--teal-900] hover:bg-blue-100">Primera</label>
                        </form>
                    </li> --}}
                    <li>
                        <form class="form-paginate-items p-0">
                            <input type="hidden" name="page" value="{{ $paginaActual - 1 }}">
                            <input type="hidden" name="maximoPaginas" value="{{ $maximoPaginas }}">
                            <button type="submit"
                                class="px-4 py-2 rounded text-[--teal-900] hover:bg-blue-100 font-bold">Anterior</label>
                        </form>
                    </li>
                @endif

                @php
                    $maxPagesToShow = 4;
                    $halfMaxPages = floor($maxPagesToShow / 2);
                @endphp

                @for ($i = 1; $i <= $maximoPaginas; $i++)
                    @if (
                        $i == 1 ||
                            $i == $maximoPaginas ||
                            ($i >= $paginaActual - $halfMaxPages && $i <= $paginaActual + $halfMaxPages) ||
                            ($paginaActual <= $maxPagesToShow && $i <= 6) ||
                            ($paginaActual > $maximoPaginas - 4 && $i > $maximoPaginas - 6))
                        <li>
                            <form class="form-paginate-items p-0">
                                <input type="hidden" name="page" value="{{ $i }}">
                                <input type="hidden" name="maximoPaginas" value="{{ $maximoPaginas }}">
                                <button type="submit"
                                    class="px-3 py-1 rounded-lg {{ $i == $paginaActual ? 'bg-[--teal-900] text-white' : 'text-[--teal-900] hover:bg-blue-100' }} font-bold">
                                    {{ $i }}
                                </button>
                            </form>
                        </li>
                    @elseif ($i == $paginaActual - $halfMaxPages - 1 || $i == $paginaActual + $halfMaxPages + 1)
                        <li class="dots">...</li>
                    @elseif ($paginaActual < 4 && $i == $paginaActual + $halfMaxPages + 4)
                        <li class="dots">...</li>
                    @elseif ($paginaActual > $maximoPaginas - 3 && $i == $paginaActual - $halfMaxPages - 4)
                        <li class="dots">...</li>
                    @endif
                @endfor

                @if ($paginaActual < $maximoPaginas)
                    <li>
                        <form class="form-paginate-items p-0">
                            <input type="hidden" name="page" value="{{ $paginaActual + 1 }}">
                            <input type="hidden" name="maximoPaginas" value="{{ $maximoPaginas }}">
                            <button type="submit"
                                class="px-4 py-2 rounded text-[--teal-900] hover:bg-blue-100 font-bold">Siguiente</label>
                        </form>
                    </li>
                    {{-- <li>
                        <form class="form-paginate-items p-0">
                            <input type="hidden" name="page" value="{{ $maximoPaginas }}">
                            <input type="hidden" name="maximoPaginas" value="{{ $maximoPaginas }}">
                            <button type="submit"
                                class="px-4 py-2 border rounded text-[--teal-900] hover:bg-blue-100">Última</label>
                        </form>
                    </li> --}}
                @endif
            </ul>
        </nav>
    </div>
</div>



<script>
    document.addEventListener('submit', e => {
        if (e.target.matches('.form-paginate-items')) {
            const form = e.target;
            const url = location.href;
            const queryString = window.location.search;
            const urlParams = new URLSearchParams(queryString);
            const entries = urlParams.entries();

            for (const entry of entries) {
                if (entry[0] != 'page' && entry[0] != 'maximoPaginas') {
                    let input = document.createElement('input');
                    input.type = "hidden";
                    input.name = entry[0];
                    input.value = entry[1];
                    form.appendChild(input);
                }
            }

            form.setAttribute('action', url);
            form.submit();
        }
    })
</script>
