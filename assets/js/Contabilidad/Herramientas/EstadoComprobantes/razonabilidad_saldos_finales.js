/** Contabilidad > Estado de comprobantes > Razonabilidad saldos finales (docs/es/contabilidad/razonabilidad-saldos-finales.md). */
import { mountScreen } from "../../../stylebook/index.js";
import { POR_REVISAR, PorRevisar } from "../../Reportes/comun/por_revisar.js";
import { opcionDe } from "../../Reportes/comun/reporte.js";
import { InformePeriodo, PERIODO, abrirAuxiliar, leerDireccion, servidor, valor } from "./comun/informe.js";

mountScreen({
    components: { InformePeriodo, PorRevisar },
    setup() {
        const filtros = leerDireccion({ ...PERIODO, cc: "" });
        return {
            filtros, opcionDe,
            informe: {
                api: servidor("RazonabilidadSaldosFinales"),
                columnas: [
                    { key: "account", label: "Cuenta", fit: true },
                    { key: "name", label: "Nombre" },
                    valor("closing_balance", "Saldo final"),
                    { key: "estado", label: "Estado saldo", nowrap: true, fit: true },
                ],
                nombre: ["cuenta", "cuentas"],
                vacio: "No hay cuentas con saldo o movimientos.",
                leer: ({ data }) => ({ lineas: data.lines.map((linea) => ({ ...linea, estado: linea.needs_review ? POR_REVISAR : "" })) }),
                /** With the dates of the filters now, as the legacy screen did. */
                abrir: (linea) => abrirAuxiliar(linea, filtros),
                textoAbrir: "Doble clic en una cuenta auxiliar para ver sus movimientos",
                convenciones: [{ label: "Por revisar", tone: "warning" }],
                tono: ({ needs_review }) => (needs_review ? "warning" : ""),
                negrita: ({ detail }) => !detail,
            },
        };
    },
    template: `
        <informe-periodo v-bind="informe" :filtros="filtros">
            <template #filtros="{ datos }">
                <ui-combobox label="Centro de costo" clearable placeholder="Todos" :options="(datos.centros ?? []).map(opcionDe)" :model-value="filtros.cc" @update:model-value="filtros.cc = $event ?? ''" />
            </template>
            <template #cell-estado="{ row }"><por-revisar v-if="row.needs_review" /></template>
        </informe-periodo>`,
});
