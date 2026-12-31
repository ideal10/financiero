/** CHIP > Razonabilidad del saldo (docs/es/contabilidad/chip-informes.md). */
import { mountScreen } from "../../../stylebook/index.js";
import { POR_REVISAR, PorRevisar } from "../../../Contabilidad/Reportes/comun/por_revisar.js";
import { URL_REPORTES } from "../../../Contabilidad/Reportes/comun/reporte.js";
import { COLUMNAS_CUENTA, InformeChip, tabla, valor } from "./comun/informe.js";

mountScreen({
    components: { InformeChip, PorRevisar },
    setup: () => ({
        informe: {
            notas: {
                inicial: "El saldo final de cada cuenta en el periodo y si va en contra de su naturaleza.",
                generado: "En amarillo, los saldos por revisar. Doble clic en una cuenta de seis dígitos abre su auxiliar. El Excel muestra el saldo inicial y el CHIP del trimestre anterior.",
            },
            formatos: ["excel"],
            leer: ({ lines: lineas, from: fecha, to: fecha2 }) => ({ lineas: lineas.map((linea) => ({ ...linea, estado: linea.needsReview ? POR_REVISAR : "" })), fecha, fecha2 }),
            vistas: tabla([...COLUMNAS_CUENTA, valor("closing", "Saldo final"), { key: "estado", label: "Estado del saldo", nowrap: true, fit: true }]),
            detalle: ({ lineas }) => [`${lineas.filter(({ needsReview }) => needsReview).length} por revisar`],
            convenciones: [{ label: "Por revisar", tone: "warning" }],
            tono: ({ needsReview }) => (needsReview ? "warning" : ""),
            negrita: ({ isDetail }) => !isDetail,
            textoAbrir: "Doble clic en una cuenta de seis dígitos para abrir su auxiliar",
            abrir({ account: cuenta, isDetail }, { fecha, fecha2 }) {
                if (isDetail) {
                    window.open(`${URL_REPORTES}/auxiliar-cuenta?${new URLSearchParams({ cuenta, fecha, fecha2 })}`, "_blank");
                }
            },
        },
    }),
    template: `
        <informe-chip v-bind="informe">
            <template #cell-estado="{ row }"><por-revisar v-if="row.needsReview" /></template>
        </informe-chip>`,
});
