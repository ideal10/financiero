/**
 * Contabilidad > Herramientas > Estado comprobantes > Estructura >
 * Comprobantes sin utilizar. The report comes from
 * app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/ComprobantesSinUtilizarController.php,
 * which computes it through Modules\Contabilidad\ComprobantesSinUtilizar like the legacy
 * cont-compsinutilizar.php, grouped by type; each unused number becomes a
 * row here. Opened with ?tipocomprobante= (as the screen leaves its URL
 * after Buscar) it searches right away.
 */
import { crearReporte } from "./reporte_comprobantes.js";

Vue.createApp(crearReporte({
    controlador: "/Contabilidad/Herramientas/EstadoComprobantes/ComprobantesSinUtilizar",
    reporte: "/contabilidad/herramientas/estado-comprobantes/comprobantes-sin-utilizar",
    filtros: ["tipocomprobante"],
    preparar: (data) => ({
        entries: data.types.flatMap((tipo) => tipo.numbers.map((numero) => ({ voucher_type_name: tipo.voucher_type_name, voucher_number: numero }))),
    }),
})).mount("#myapp");
