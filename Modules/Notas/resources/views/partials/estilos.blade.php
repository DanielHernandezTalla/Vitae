    <style>
        .nota-texto { white-space: pre-wrap; overflow-wrap: anywhere; }
        .nota-recorte { display: -webkit-box; -webkit-line-clamp: 14; -webkit-box-orient: vertical; overflow: hidden; }
        .nota-tarjeta { transition: box-shadow .15s, transform .15s; }
        .nota-tarjeta:hover { box-shadow: 0 6px 18px -6px rgb(0 0 0 / .25); }
        .nota-arrastrando { opacity: .4; transform: scale(.97); }

        /* Entrada de las notas al cargar: suben y aparecen en cascada (--i = posición, tope 12). Solo "backwards":
           al terminar no deja transform fijo, así no le gana a .nota-arrastrando. */
        @keyframes nota-aparecer { from { opacity: 0; transform: translateY(10px) scale(.98); } to { opacity: 1; transform: none; } }
        .nota-entrada { animation: nota-aparecer .38s cubic-bezier(.2, .8, .2, 1) backwards; animation-delay: calc(min(var(--i, 0), 12) * 40ms); }

        /* Skeleton de carga: tarjetas fantasma con un brillo que las recorre */
        @keyframes nota-brillo { from { background-position: 100% 0; } to { background-position: -100% 0; } }
        .nota-esqueleto { animation: nota-aparecer .3s ease-out backwards; animation-delay: calc(var(--i, 0) * 50ms); }
        .nota-esqueleto-barra { background: linear-gradient(90deg, #E7E5E4 30%, #F5F5F4 50%, #E7E5E4 70%); background-size: 200% 100%; animation: nota-brillo 1.3s ease-in-out infinite; }

        @media (prefers-reduced-motion: reduce) {
            .nota-entrada, .nota-esqueleto { animation: none; }
            .nota-esqueleto-barra { animation: none; }
        }

        /* Tarjeta compacta (panel de notas en las pantallas de GSK). Mismo interlineado (1.5rem) para la hoja rayada;
           --hoja-y igual al padding de arriba. Dos clases para ganarle a las utilidades de Tailwind. */
        .nota-tarjeta.nota-compacta { --hoja-y: .5rem; }
        .nota-compacta .nota-cuerpo { min-height: 3rem; padding: .5rem .75rem .25rem; }
        .nota-compacta .nota-etiquetas { padding-left: .75rem; padding-right: .75rem; padding-bottom: .125rem; }
        .nota-compacta .nota-acciones { padding: 0 .25rem .25rem; }
        .nota-compacta .nota-acciones button { padding: .25rem .375rem; font-size: .8125rem; }
        .nota-compacta .nota-fijar { top: .25rem; right: .25rem; padding: .25rem .375rem; font-size: .8125rem; }

        /* Estilos de hoja (config notas.hojas). Renglones de 1.5rem = leading-6 del texto; --hoja-y alinea la primera
           línea con el padding de arriba. "local" hace que las líneas se muevan con el texto al hacer scroll. */
        .hoja-rayada { background-image: linear-gradient(to bottom, transparent calc(1.5rem - 1px), rgb(0 0 0 / .11) calc(1.5rem - 1px)); background-size: 100% 1.5rem; background-position: 0 var(--hoja-y, 0); background-attachment: local; }
        .hoja-cuadricula { background-image: linear-gradient(rgb(0 0 0 / .07) 1px, transparent 1px), linear-gradient(90deg, rgb(0 0 0 / .07) 1px, transparent 1px); background-size: .75rem .75rem; background-position: 0 var(--hoja-y, 0); background-attachment: local; }
        .hoja-puntos { background-image: radial-gradient(rgb(0 0 0 / .2) 1px, transparent 1.5px); background-size: .75rem .75rem; background-position: 0 var(--hoja-y, 0); background-attachment: local; }

        /* Casillas del checklist */
        .nota-casilla { appearance: none; -webkit-appearance: none; flex-shrink: 0; width: 1rem; height: 1rem; margin-top: .25rem; border: 1.5px solid rgb(0 0 0 / .45); border-radius: .25rem; background: rgb(255 255 255 / .5); cursor: pointer; display: grid; place-content: center; }
        .nota-casilla:checked { background: #4D7C0F; border-color: #4D7C0F; }
        .nota-casilla:checked::after { content: ''; width: .3rem; height: .55rem; border: solid #fff; border-width: 0 2px 2px 0; transform: translateY(-1px) rotate(45deg); }
        .nota-casilla:disabled { cursor: default; opacity: .6; }
        .nota-casilla:focus-visible { outline: 2px solid #84CC16; outline-offset: 1px; }
    </style>
