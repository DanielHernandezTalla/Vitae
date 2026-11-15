<x-app-module-layout
    title="Dashboard Core"
    :modulo="$modulo"
    :modulos="$modulos"
    :carousel="true"
>
    <div class="dsh-card m-4">
        <x-page-header
            title="{{ $modulo->name ?? 'Core' }}"
            subtitle="Selecciona una opción para comenzar"
        />

        <x-module-home :modulo="$modulo" />
    </div>
</x-app-module-layout>
