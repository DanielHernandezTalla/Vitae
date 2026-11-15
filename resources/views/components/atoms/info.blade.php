<style>
    .first-letter:first-letter {
        text-transform: uppercase;
    }
</style>
<div class="col-3">
    <label for="name" class="first-letter w-100 mb-0 fw-bold form-label text-truncate text-lowercase"
        style="">{{ $label }}</label>

    @isset($fecha)
        <div class="px-3 py-2 rounded" style="background: #f1f5f9">
            <p class="text-truncate m-0" style="color: #475569">
                {{ $value
                    ? ucfirst(\Carbon\Carbon::parse($value)->locale('es')->isoFormat('dddd D \d\e MMMM \d\e\l Y'))
                    : 'No tiene' }}
            </p>
        </div>
    @else
        <div class="px-3 py-2 rounded" style="background: #f1f5f9">
            <p class="text-truncate m-0" style="color: #475569">{{ $value ? $value : 'No tiene' }}</p>
        </div>
    @endisset

</div>
