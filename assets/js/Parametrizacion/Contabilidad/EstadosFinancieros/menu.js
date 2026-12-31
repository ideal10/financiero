/** Parametrización > Contabilidad > Parametros estados financieros: el menú (docs/es/contabilidad/parametros-estados-financieros.md). */
import { enlace, montarMenu } from "../../../Contabilidad/Reportes/comun/menu_reportes.js";

const RUTA = "parametrizacion/contabilidad/estados-financieros";

montarMenu("Parámetros de estados financieros", [{
    reportes: [
        enlace(`${RUTA}/situacion-financiera`, "Estado de situación financiera", "calculator", "Qué cuentas de activo y pasivo son corrientes y cuáles no."),
        enlace(`${RUTA}/resultados`, "Estado de resultados", "document", "Qué cuentas de ingresos, gastos y costos son operacionales y cuáles no."),
    ],
}], "settings");
