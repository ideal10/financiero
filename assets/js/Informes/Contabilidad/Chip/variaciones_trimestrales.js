/**
 * CHIP > CGN2016_01 Variaciones trimestrales significativas (docs/es/contabilidad/chip-informes.md).
 * Cada cuenta de detalle puede llevar una nota de la vigencia y el periodo.
 */
import { alert, confirm, formatMoney, formatNumber, mountScreen, toast } from "../../../stylebook/index.js";
import { COLUMNAS_CUENTA, InformeChip, api, tabla, valor } from "./comun/informe.js";

const { reactive, ref } = Vue;

const MAXIMO_NOTA = 900;

mountScreen({
    components: { InformeChip },
    setup() {
        /** Las cuentas con nota: cambian sin volver a generar. */
        const conNota = reactive(new Set());
        /** {linea, texto, filtros, puedeGuardar} de la nota abierta. */
        const nota = ref(null);
        const isGuardando = ref(false);

        async function cambiar(ruta, title, confirmText, datos = {}) {
            const { linea: { account: cuenta }, filtros } = nota.value;
            if (isGuardando.value || !await confirm({ title, message: `La nota de la cuenta ${cuenta} en este periodo.`, tone: ruta === "borrar-nota" ? "danger" : "info", confirmText })) {
                return;
            }
            isGuardando.value = true;
            const respuesta = await api.post(ruta, { ...filtros, cuenta, ...datos });
            isGuardando.value = false;
            if (!respuesta.status) {
                alert({ title: respuesta.msg, tone: "danger" });
                return;
            }
            conNota[respuesta.hasNote ? "add" : "delete"](cuenta);
            nota.value = null;
            toast.success(respuesta.msg);
        }

        return {
            MAXIMO_NOTA, conNota, nota, isGuardando, formatMoney,
            informe: {
                notas: {
                    inicial: "Cada cuenta frente al saldo CHIP cargado del mismo trimestre del año anterior.",
                    generado: "En amarillo, las variaciones de más del 15 %. El CSV y el TXT llevan las cuentas con nota.",
                },
                formatos: ["excel", "csv", "txt"],
                leer({ lines, notes, totalPrevious, totalCurrent, canSave: puedeGuardar }) {
                    conNota.clear();
                    notes.forEach((cuenta) => conNota.add(cuenta));
                    return {
                        lineas: lines.map((linea) => ({ ...linea, porcentaje: linea.percentage === null ? "—" : `${formatNumber(linea.percentage, 2)} %` })),
                        totales: { name: "Totales", previous: totalPrevious, current: totalCurrent },
                        puedeGuardar,
                    };
                },
                vistas: tabla([
                    ...COLUMNAS_CUENTA,
                    valor("previous", "Saldo final vigencia anterior"), valor("current", "Saldo final vigencia actual"), valor("variation", "Variación relativa"),
                    { key: "porcentaje", label: "Variación porcentual", align: "right", nowrap: true, fit: true },
                    { key: "nota", label: "Nota", align: "center", fit: true },
                ]),
                detalle: ({ lineas }) => [`${lineas.filter(({ isSignificant }) => isSignificant).length} con variación de más del 15 %`, `${conNota.size} con nota`],
                convenciones: [{ label: "Más del 15 %", tone: "warning" }],
                tono: ({ isSignificant }) => (isSignificant ? "warning" : ""),
                negrita: ({ isDetail }) => !isDetail,
            },
            async abrirNota(linea, { filtros, puedeGuardar }) {
                const respuesta = await api.post("nota", { ...filtros, cuenta: linea.account });
                if (!respuesta.status) {
                    alert({ title: respuesta.msg, tone: "danger" });
                    return;
                }
                nota.value = { linea, texto: respuesta.nota, filtros, puedeGuardar };
            },
            guardar: () => cambiar("guardar-nota", "¿Guardar la nota?", "Guardar la nota", { nota: nota.value.texto, saldo: nota.value.linea.variation.toFixed(2) }),
            borrar: () => cambiar("borrar-nota", "¿Borrar la nota?", "Borrar la nota"),
        };
    },
    template: `
        <informe-chip v-bind="informe">
            <template #cell-nota="{ row, reporte }"><ui-button v-if="row.isDetail" size="sm" icon-only :variant="conNota.has(row.account) ? 'primary' : 'ghost'" :icon="conNota.has(row.account) || !reporte.puedeGuardar ? 'document' : 'edit'" :label="(conNota.has(row.account) || !reporte.puedeGuardar ? 'Ver la nota de la cuenta ' : 'Escribir una nota en la cuenta ') + row.account" @click="abrirNota(row, reporte)" /></template>
            <template #ventanas>
                <ui-modal v-if="nota" size="lg" :model-value="true" :title="'Nota de la cuenta ' + nota.linea.account" :description="nota.linea.name + ' · Variación ' + formatMoney(nota.linea.variation)" @update:model-value="nota = null">
                    <ui-textarea v-model="nota.texto" label="Nota" rows="10" :max="MAXIMO_NOTA" :maxlength="MAXIMO_NOTA" :readonly="!nota.puedeGuardar" />
                    <template v-if="nota.puedeGuardar" #footer>
                        <ui-button v-if="conNota.has(nota.linea.account)" variant="danger-outline" label="Borrar la nota" :disabled="isGuardando" @click="borrar" />
                        <ui-button variant="primary" label="Guardar la nota" :loading="isGuardando" @click="guardar" />
                    </template>
                </ui-modal>
            </template>
        </informe-chip>`,
});
