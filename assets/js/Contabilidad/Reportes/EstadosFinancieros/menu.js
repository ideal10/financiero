/** Contabilidad > Reportes > Estados financieros (docs/es/contabilidad/estados-financieros.md). */
import { montarMenu, reporte } from "../comun/menu_reportes.js";

montarMenu("Estados Financieros", [{
    reportes: [
        reporte("estados-financieros/situacion-financiera", "Estado de situación financiera", "calculator", "Los activos, los pasivos y el patrimonio, comparados con el año anterior."),
        reporte("estados-financieros/resultados", "Estado de resultados", "document", "Los ingresos, los costos y los gastos, comparados con el año anterior."),
    ],
}]);
