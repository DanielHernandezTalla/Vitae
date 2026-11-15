// ApexCharts local (sin CDN). Solo lo cargan las pantallas con gráficas:
//     @vite('resources/js/apexcharts.js')
// Es un módulo: queda disponible antes de DOMContentLoaded, pero después de que arranca Alpine
// (app.js va antes en la página); si un componente Alpine crea la gráfica en init(), que espere
// a DOMContentLoaded cuando window.ApexCharts todavía no exista.
import ApexCharts from 'apexcharts';

window.ApexCharts = ApexCharts;
