/**
 * Contabilidad > Herramientas > Estado comprobantes > Estructura >
 * Comprobantes completos. The report comes from
 * app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/ComprobantesCompletosController.php,
 * which computes it through Modules\Contabilidad\TotalesComprobantes like the legacy
 * cont-compcompleto.php. Opened with ?fecha=&fecha2=&tipocomprobante=
 * (as the screen leaves its URL after Buscar) it searches right away.
 */
import { crearReporte } from "./reporte_comprobantes.js";

Vue.createApp(crearReporte({
    controlador: "/Contabilidad/Herramientas/EstadoComprobantes/ComprobantesCompletos",
    reporte: "/contabilidad/herramientas/estado-comprobantes/comprobantes-completos",
})).mount("#myapp");
