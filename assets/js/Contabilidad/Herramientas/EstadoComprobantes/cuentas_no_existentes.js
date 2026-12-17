/**
 * Contabilidad > Herramientas > Estado comprobantes > Estructura >
 * Cuentas no existentes en el catálogo. The report comes from
 * app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/CuentasNoExistentesController.php,
 * which computes it through Modules\Contabilidad\IntegridadComprobantes like the
 * legacy cont-cuentasnoexistentes.php. Opened with ?fecha=&fecha2= (as the screen
 * leaves its URL after Buscar) it searches right away.
 */
import { crearReporte } from "./reporte_comprobantes.js";

Vue.createApp(crearReporte({
    controlador: "/Contabilidad/Herramientas/EstadoComprobantes/CuentasNoExistentes",
    reporte: "/contabilidad/herramientas/estado-comprobantes/cuentas-no-existentes",
    filtros: ["fecha", "fecha2"],
})).mount("#myapp");
