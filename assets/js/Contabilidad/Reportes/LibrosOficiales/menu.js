/** Contabilidad > Reportes > Libros oficiales (docs/es/contabilidad/libros-oficiales.md). */
import { montarMenu, reporte } from "../comun/menu_reportes.js";

montarMenu("Libros Oficiales", [{
    reportes: [
        reporte("libro-mayor", "Libro mayor y balances", "book", "El saldo anterior, los movimientos del mes y el saldo final de cada cuenta."),
        reporte("libro-diario", "Libro diario", "list", "Las líneas de los comprobantes del mes, por fecha, comprobante o cuenta."),
    ],
}]);
