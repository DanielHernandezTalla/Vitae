<div class="d-flex flex-col-reverse items-center gap-3 lg:flex-row mb-3">
    <form id="form-paginate" class="d-flex align-items-center justify-content-end p-0 gap-2" action="/">
        <label class="d-flex align-items-center gap-1">
            Mostrar
            <select name="paginate" class="form-select form-select-sm" id="number-pagination">
                <option value="5">5</option>
                <option value="10" <?= isset($isReport) ? '' : 'selected' ?>>10</option>
                <option value="20">20</option>
                <option value="100">100</option>
                <option value="-1" <?= isset($isReport) ? 'selected' : '' ?>>Todos</option>
            </select>
            <span class="text-nowrap">registros por página</span>
        </label>
    </form>
    <form class="w-100 lg:flex-1 d-flex align-items-center justify-content-end p-0 gap-2" action="">
        <div class="flex-1 lg:flex-initial lg:col-auto">
            <input class="form-control" type="text" name="name" id="name" placeholder="Buscar..." autofocus>
        </div>
        <div class="col-auto">
            <button class="btn btn-outline-dark">
                <i class="bi bi-search"></i>
            </button>
        </div>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', e => {
        const queryString = window.location.search;
        const urlParams = new URLSearchParams(queryString);
        const entries = urlParams.entries();

        for (const entry of entries) {
            if (entry[0] == 'paginate') {
                document.getElementById('number-pagination').value = entry[1];
            }
            if (entry[0] == 'name') {
                document.getElementById('name').value = entry[1];
            }
        }
    })

    document.addEventListener('change', e => {
        if (e.target.matches('#number-pagination')) {
            const form = document.getElementById('form-paginate');
            const url = location.href;
            const queryString = window.location.search;
            const urlParams = new URLSearchParams(queryString);
            const entries = urlParams.entries();

            for (const entry of entries) {
                if (entry[0] != 'paginate') {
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
