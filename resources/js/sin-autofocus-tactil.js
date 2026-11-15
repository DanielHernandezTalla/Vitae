/**
 * En celular y tablet no se enfoca ningún campo solo al cargar la página.
 *
 * Con `autofocus` en escritorio el cursor queda listo para escribir (se queda así), pero en pantallas
 * táctiles abre el teclado en cada pantalla y tapa la mitad de la vista. Aquí se quita el atributo y,
 * si el navegador ya alcanzó a enfocar el campo, se le quita el foco. Solo actúa antes de que la
 * persona toque la pantalla o use el teclado: un foco que ella provoca no se toca.
 *
 * Se importa primero en app.js para correr lo antes posible (los módulos de Vite se ejecutan al
 * terminar de leer el HTML, antes de que el navegador aplique el autofocus en la mayoría de los casos).
 */
const tactil = window.matchMedia('(pointer: coarse)').matches && !window.matchMedia('(any-pointer: fine)').matches;

if (tactil) {
    const automaticos = new Set(document.querySelectorAll('[autofocus]'));
    automaticos.forEach((el) => el.removeAttribute('autofocus'));

    let interactuo = false;
    const marcar = () => { interactuo = true; };
    window.addEventListener('pointerdown', marcar, { capture: true, once: true });
    window.addEventListener('keydown', marcar, { capture: true, once: true });

    const soltar = (el) => {
        if (!interactuo && automaticos.has(el)) el.blur();
    };

    soltar(document.activeElement);
    document.addEventListener('focusin', (e) => soltar(e.target));
}
