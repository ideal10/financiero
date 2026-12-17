/**
 * Contabilidad > Herramientas > Estado comprobantes > Estructura >
 * Comprobantes incompletos. The report comes from
 * app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/ComprobantesIncompletosController.php,
 * which computes it through Modules\Contabilidad\TotalesComprobantes like the legacy
 * cont-compincompleto.php. Opened with ?fecha=&fecha2=&tipocomprobante=
 * (as the screen leaves its URL after Buscar) it searches right away.
 */
import { crearReporte } from "./reporte_comprobantes.js";

Vue.createApp(crearReporte({
    controlador: "/Contabilidad/Herramientas/EstadoComprobantes/ComprobantesIncompletos",
    reporte: "/contabilidad/herramientas/estado-comprobantes/comprobantes-incompletos",
})).mount("#myapp");
