/**
 * Contabilidad > Herramientas > Estado comprobantes > Estructura >
 * Cabeceras repetidas. The report comes from
 * app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/CabecerasRepetidasController.php,
 * which computes it through Modules\Contabilidad\IntegridadComprobantes like the
 * legacy cont-cabecerarepetida.php. Opened with ?fecha=&fecha2= (as the screen
 * leaves its URL after Buscar) it searches right away.
 */
import { crearReporte } from "./reporte_comprobantes.js";

Vue.createApp(crearReporte({
    controlador: "/Contabilidad/Herramientas/EstadoComprobantes/CabecerasRepetidas",
    reporte: "/contabilidad/herramientas/estado-comprobantes/cabeceras-repetidas",
    filtros: ["fecha", "fecha2"],
})).mount("#myapp");
