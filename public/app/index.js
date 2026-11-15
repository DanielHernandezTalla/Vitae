// function navbarSwitch(isLoading) {
//     document.querySelectorAll(".btn-show-nav").forEach((element, index) => {
//         if (index == 0) {
//             let nav = document.querySelector(".nav-absolute");
//             let main = document.querySelector(".main");

//             if (isLoading) {
//                 if (localStorage.getItem("navStatus") == "true") {
//                     element.classList.add("btn-show-nav-hide");
//                     nav.classList.add("nav-absolute-show");
//                     main.classList.add("main-nav");
//                 } else {
//                     element.classList.remove("btn-show-nav-hide");
//                     nav.classList.remove("nav-absolute-show");
//                     main.classList.remove("main-nav");
//                 }
//             } else {
//                 if (localStorage.getItem("navStatus") == "true") {
//                     element.classList.remove("btn-show-nav-hide");
//                     nav.classList.remove("nav-absolute-show");
//                     main.classList.remove("main-nav");
//                     localStorage.setItem("navStatus", false);
//                 } else {
//                     element.classList.add("btn-show-nav-hide");
//                     nav.classList.add("nav-absolute-show");
//                     main.classList.add("main-nav");
//                     localStorage.setItem("navStatus", true);
//                 }
//             }
//         }
//     });
// }

// function handleNavbarSwitch(e) {
//     if (
//         e.target.matches(".btn-show-nav") ||
//         e.target.matches(".btn-show-nav *")
//     ) {
//         navbarSwitch(false);
//     }
// }

// function navbarSelect(e) {
//     if (
//         e.target.matches(".btn-show-nav") ||
//         e.target.matches(".btn-show-nav *")
//     ) {
//         document.querySelectorAll(".btn-show-nav").forEach((element, index) => {
//             if (index == 0) {
//                 let nav = document.querySelector(".nav-absolute");
//                 let main = document.querySelector(".main");

//                 if (element.classList.contains("btn-show-nav-hide")) {
//                     element.classList.remove("btn-show-nav-hide");
//                     nav.classList.remove("nav-absolute-show");
//                     main.classList.remove("main-nav");
//                 } else {
//                     element.classList.add("btn-show-nav-hide");
//                     nav.classList.add("nav-absolute-show");
//                     main.classList.add("main-nav");
//                 }
//             }
//         });
//     }
// }

function cancelAndHabilityForm(e) {
    if (e.target.matches(".btn-form-cancel")) {
        e.preventDefault();
        let urls = window.location.pathname.split("/");
        urls.pop();
        window.location.href = urls.join("/");
    }
    // closest: también al hacer clic en el ícono o el texto del botón.
    // data-edicion-propia: el componente x-atoms.button-edition-hability ya maneja su clic.
    const btnEdicion = e.target.closest("#btn-habilitar-edicion");
    if (btnEdicion && !btnEdicion.hasAttribute("data-edicion-propia")) {
        let inputs = document.querySelectorAll("[data-undisabled]");
        inputs.forEach((element) => {
            if (element.getAttribute("disabled") == null) {
                element.setAttribute("disabled", true);
            } else element.removeAttribute("disabled");
        });
    }
}

document.addEventListener("click", (e) => {
    cancelAndHabilityForm(e);
});

document.addEventListener("DOMContentLoaded", (e) => {
    let nav1 = document.querySelectorAll("[data-nav]");

    nav1.forEach((element, index) => {
        if (
            element.pathname &&
            element.pathname.includes(location.href.split("/")[3])
        ) {
            element.classList.add("link-active");
        }
    });

    // Hacemos que cuando una tabla no tenga datos, la row tenga un colspan dinamico
    // <td class="not-results-table text-center">No se encontraron resultados...</td>
    let tablas = document.querySelectorAll("table");
    tablas.forEach((item) => {
        let ths = item.querySelectorAll("thead tr th");
        let row = item.querySelector(".not-results-table");
        if (row) row.setAttribute("colspan", ths.length);
    });
});

// Inhabilitando el boton de enviar en los formularios despues de hacer submit
document.addEventListener("submit", (e) => {
    let button = e.target.querySelector("button[type='submit']");
    // Validar si el botón tiene el atributo data-no-disabled
    if (button && !button.hasAttribute("data-no-disabled")) {
        button.disabled = true;
    }
});

// window.addEventListener("load", function (event) {
//     navbarSwitch(true);
// });
