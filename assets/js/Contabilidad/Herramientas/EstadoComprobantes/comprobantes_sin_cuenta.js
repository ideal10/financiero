/**
 * Contabilidad > Herramientas > Estado comprobantes > Estructura >
 * Comprobantes sin cuenta contable. The report comes from
 * app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/ComprobantesSinCuentaController.php,
 * which computes it through Modules\Contabilidad\InconsistenciasDetalle like the legacy
 * cont-compsincuenta.php. Opened with ?fecha=&fecha2=&tipocomprobante=
 * (as the screen leaves its URL after Buscar) it searches right away.
 */
import { crearReporte } from "./reporte_comprobantes.js";

Vue.createApp(crearReporte({
    controlador: "/Contabilidad/Herramientas/EstadoComprobantes/ComprobantesSinCuenta",
    reporte: "/contabilidad/herramientas/estado-comprobantes/comprobantes-sin-cuenta",
})).mount("#myapp");
