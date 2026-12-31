/** CHIP > Validar saldos (docs/es/contabilidad/chip-informes.md). */
import { mountScreen } from "../../../stylebook/index.js";
import { COLUMNAS_CUENTA, InformeChip, tabla, valor } from "./comun/informe.js";

/** RangoChip::quarterName() */
const TRIMESTRES = { 1: "Ene-Mar", 2: "Abr-Jun", 3: "Jul-Sep", 4: "Oct-Dic" };

/** Los títulos dicen qué periodos se comparan. */
function columnasDe(reporte) {
    const balance = reporte ? ` ${TRIMESTRES[reporte.filtros.periodo] ?? ""} ${reporte.filtros.vigencia}` : "";
    return [...COLUMNAS_CUENTA, valor("opening", `Saldo inicial balance${balance}`), valor("chip", `Saldo final CHIP ${reporte?.periodoChip ?? ""}`), valor("difference", "Diferencia")];
}

mountScreen({
    components: { InformeChip },
    setup: () => ({
        informe: {
            notas: {
                inicial: "El saldo inicial de cada cuenta en el periodo frente al saldo final CHIP cargado del trimestre anterior.",
                generado: "En amarillo, las cuentas de detalle cuyo saldo inicial no coincide con el CHIP.",
            },
            formatos: ["pdf", "excel"],
            leer: ({ lines: lineas, totalOpening, chipPeriod: periodoChip }) => ({ lineas, totales: { name: "Total saldo inicial", opening: totalOpening }, periodoChip }),
            vistas: tabla(columnasDe),
            detalle: ({ lineas, periodoChip }) => [`${lineas.filter(({ differs }) => differs).length} con diferencia`, `CHIP de ${periodoChip}`],
            convenciones: [{ label: "Con diferencia", tone: "warning" }],
            tono: ({ differs }) => (differs ? "warning" : ""),
            negrita: ({ isDetail }) => !isDetail,
        },
    }),
    template: `<informe-chip v-bind="informe" />`,
});
