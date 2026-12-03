{{--
    Páginas de error (403, 404, …) de Vitae: escena de noche (luna, el anillo tenue y un destello perdido) con el código
    en dorado, el mensaje, la dirección pedida y los botones. El slot "icon" se acepta por compatibilidad y no se usa.
--}}
@props([
    'code',
    'title',
    'message' => null,
])

<div class="relative flex min-h-screen flex-col overflow-hidden bg-[#1A2440] text-white">
    <img src="{{ asset('images/brand/vitae-noche.svg') }}" alt=""
        class="pointer-events-none absolute inset-0 h-full w-full object-cover object-bottom">

    <div class="relative flex flex-1 flex-col px-6 py-8 sm:px-12 lg:px-20 lg:py-14">
        <a href="{{ url('/') }}" class="self-start no-underline" aria-label="Vitae">
            <x-vitae-logo :tam="36" />
        </a>

        <div class="mt-10 max-w-lg lg:mt-20">
            <p class="m-0 font-titulo text-[88px] leading-[.85] text-[#F0BC55]">{{ $code }}</p>
            <h1 class="m-0 mt-3 font-titulo text-[38px] leading-none text-white lg:text-[46px]">{{ $title }}</h1>
            @if ($message)
                <p class="m-0 mt-3 text-[16px] leading-relaxed text-[#C5CFDF]">{{ $message }}</p>
            @endif

            {{-- Dirección pedida (para reportarla) --}}
            <p class="m-0 mt-5 inline-flex max-w-full items-center gap-2 rounded-xl bg-white/10 px-3.5 py-2 font-mono text-xs text-[#C5CFDF]">
                <span class="truncate" title="{{ request()->fullUrl() }}">{{ '/' . ltrim(request()->path(), '/') }}</span>
            </p>

            <div class="mt-7 flex flex-wrap gap-3">
                @guest
                    <a href="{{ route('login') }}" class="inline-flex min-h-[48px] items-center rounded-[14px] bg-gold px-5 font-extrabold text-[#1E2A44] no-underline">Iniciar sesión</a>
                @else
                    <a href="{{ url('/') }}" class="inline-flex min-h-[48px] items-center rounded-[14px] bg-gold px-5 font-extrabold text-[#1E2A44] no-underline">Ir a Hoy</a>
                @endguest
                <button type="button" onclick="history.length > 1 ? history.back() : (window.location.href = '{{ url('/') }}')"
                    class="inline-flex min-h-[48px] items-center rounded-[14px] border border-white/25 bg-white/5 px-5 font-bold text-white">
                    Regresar
                </button>
            </div>
        </div>
    </div>
</div>
