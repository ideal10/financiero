/**
 * Contabilidad > Herramientas > Estado comprobantes > Estructura >
 * Comprobantes anulados. The report comes from
 * app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/ComprobantesAnuladosController.php,
 * which computes it through Modules\Contabilidad\InconsistenciasDetalle like the legacy
 * cont-companulados.php. Opened with ?fecha=&fecha2=&tipocomprobante=
 * (as the screen leaves its URL after Buscar) it searches right away.
 */
import { crearReporte } from "./reporte_comprobantes.js";

Vue.createApp(crearReporte({
    controlador: "/Contabilidad/Herramientas/EstadoComprobantes/ComprobantesAnulados",
    reporte: "/contabilidad/herramientas/estado-comprobantes/comprobantes-anulados",
})).mount("#myapp");
