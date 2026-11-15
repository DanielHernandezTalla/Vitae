<style>
    .table-report .group-header td {
        background-color: #e2e8f0;
        color: #334155;
        font-weight: 700;
        text-align: left;
        font-size: 0.72rem;
        letter-spacing: 0.03em;
        padding: 0.35rem 0.6rem;
    }
</style>

<div class="dsh-table-wrap">
    <table class="dsh-table table-report">
        <thead>
            <tr>
                @foreach ($entries as $entry)
                    <th
                        @if ($loop->first) style="border-top-left-radius: 8px;"
                        @elseif ($loop->last)
                            style="border-top-right-radius: 8px;"
                        @else
                            style="border-radius: 0px;" @endif>
                        {{ $entry['label'] }}</th>
                @endforeach
            </tr>
        </thead>

        <tbody>
            <x-tablas.empty
                :data="$data"
                :entries="$entries"
            />

            @if (isset($group) && $group !== '')
                @php
                    $var = '';
                    $isOddRow = false; // Variable para controlar el color alternado de las filas
                    $groupTotals = [];
                    $groupCount = 0;
                @endphp
                @foreach ($data as $item)
                    @if ($var != $item->{$group})
                        @if ($var != '' && count($groupTotals))
                            <tr class="bg-gray-100 font-bold">
                                @foreach ($entries as $entry)
                                    <td
                                        class="{{ isset($entry['right']) || $loop->index === 1 ? 'text-end' : '' }}"
                                        style="line-height: 1; {{ isset($entry['sum']) && $entry['sum'] ? 'border-top: 2px solid #000;' : '' }}"
                                    >
                                        @php
                                            $key = $entry['name'];
                                        @endphp
                                        @if (isset($entry['sum']) && $entry['sum'])
                                            {{ number_format($groupTotals[$key] ?? 0, strpos($groupTotals[$key] ?? 0, '.') !== false ? strlen(explode('.', $groupTotals[$key])[1]) : 0, '.', ',') }}
                                        @else
                                            @if ($loop->first)
                                                Subtotal
                                            @endif
                                            @if ($loop->index === 1)
                                                {{ $groupCount }} registros
                                            @endif
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                            @php
                                $groupTotals = [];
                                $groupCount = 0;
                            @endphp
                        @endif
                        <tr class="group-header">
                            <td
                                class="text-start"
                                colspan="{{ count($entries) }}"
                            >
                                {{ $group }}: {{ $item->{$group} }}
                            </td>
                        </tr>

                        @php
                            $var = $item->{$group};
                            $isOddRow = true; // Reiniciar el color alternado para el nuevo grupo
                        @endphp
                    @endif
                    <tr class="{{ $isOddRow ? 'odd-row' : 'even-row' }}"> <!-- Clases alternadas -->
                        @foreach ($entries as $entry)
                            <td class="{{ isset($entry['right']) ? 'text-end' : '' }}">
                                @php
                                    $key = $entry['name'];
                                    $value = $item->{$key};
                                    if (isset($entry['sum']) && $entry['sum'] && is_numeric($value)) {
                                        $groupTotals[$key] = ($groupTotals[$key] ?? 0) + $value;
                                    }
                                @endphp

                                @if (is_numeric($value) && isset($entry['right']))
                                    {{ number_format($value, strpos($value, '.') !== false ? strlen(explode('.', $value)[1]) : 0, '.', ',') }}
                                @else
                                    {{ $value }}
                                @endif
                            </td>
                        @endforeach
                        @php
                            $groupCount++;
                        @endphp
                    </tr>
                    @php
                        $isOddRow = !$isOddRow; // Alternar entre 'odd' y 'even' para la siguiente fila
                    @endphp
                @endforeach

                @if (count($groupTotals))
                    <tr class="bg-gray-100 font-bold">
                        @foreach ($entries as $entry)
                            <td
                                class="{{ isset($entry['right']) || $loop->index === 1 ? 'text-end' : '' }}"
                                style="line-height: 1; {{ isset($entry['sum']) && $entry['sum'] ? 'border-top: 2px solid #000;' : '' }}"
                            >
                                @php
                                    $key = $entry['name'];
                                @endphp
                                @if (isset($entry['sum']) && $entry['sum'])
                                    {{ number_format($groupTotals[$key] ?? 0, strpos($groupTotals[$key] ?? 0, '.') !== false ? strlen(explode('.', $groupTotals[$key])[1]) : 0, '.', ',') }}
                                @else
                                    @if ($loop->first)
                                        Subtotal
                                    @endif
                                    @if ($loop->index === 1)
                                        {{ $groupCount }} registros
                                    @endif
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endif
            @else
                @php
                    $isOddRow = false; // Variable para controlar el color alternado de las filas
                @endphp
                @foreach ($data as $item)
                    <tr class="{{ $isOddRow ? 'odd-row' : 'even-row' }}">
                        @foreach ($entries as $entry)
                            <td
                                class="{{ isset($entry['right']) ? 'text-end' : '' }} whitespace-pre lg:whitespace-normal">
                                @isset($entry['tag'])
                                    <span class="me-2 rounded-sm bg-blue-100 px-2.5 py-0.5 text-xs font-bold text-blue-800">
                                        {{ $item->{$entry['name']} }}
                                    </span>
                                @else
                                    @php
                                        $value = $item->{$entry['name']};
                                    @endphp
                                    @if (is_numeric($value) && isset($entry['right']))
                                        {{ number_format($value, strpos($value, '.') !== false ? strlen(explode('.', $value)[1]) : 0, '.', ',') }}
                                    @else
                                        {{ $value }}
                                    @endif
                                @endisset
                            </td>
                        @endforeach
                    </tr>
                    @php
                        $isOddRow = !$isOddRow; // Alternar entre 'odd' y 'even' para la siguiente fila
                    @endphp
                @endforeach
            @endif
            @php
                $totals = [];
                $totalCount = count($data);
                foreach ($entries as $entry) {
                    $key = $entry['name'];
                    $totals[$key] = 0;
                    if (isset($entry['sum']) && $entry['sum']) {
                        foreach ($data as $item) {
                            $value = $item->{$key};
                            if (is_numeric($value)) {
                                $totals[$key] += $value;
                            }
                        }
                    }
                }
            @endphp

            <tr class="bg-gray-200 font-bold">
                @foreach ($entries as $entry)
                    <td class="{{ isset($entry['right']) || $loop->index === 1 ? 'text-end' : '' }}">
                        @php
                            $key = $entry['name'];
                        @endphp
                        @if (isset($entry['sum']) && $entry['sum'])
                            {{ number_format($totals[$key], strpos($totals[$key], '.') !== false ? strlen(explode('.', $totals[$key])[1]) : 0, '.', ',') }}
                        @else
                            {{-- Puedes poner aquí "Total" solo en la primera columna --}}
                            @if ($loop->first)
                                Total
                            @elseif ($loop->index === 1)
                                {{ $totalCount }} registros
                            @endif
                        @endif
                    </td>
                @endforeach
            </tr>
        </tbody>
    </table>
</div>
