@if (count($data) == 0)
    <tr>
        <td class="not-results-table text-center" colspan="{{ isset($entries) ? count($entries) : 1 }}">
            No se encontraron resultados...
        </td>
    </tr>
@endif
