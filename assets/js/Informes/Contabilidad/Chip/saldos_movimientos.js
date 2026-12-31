/** CHIP > CGN2005_001 Saldos y movimientos (docs/es/contabilidad/chip-informes.md). Solo Clasificar y guardar escribe. */
import { alert, confirm, mountScreen, toast } from "../../../stylebook/index.js";
import { COLUMNAS_CUENTA, InformeChip, api, valor } from "./comun/informe.js";

const { reactive, ref } = Vue;

const COLUMNAS = [...COLUMNAS_CUENTA, valor("opening", "Saldo anterior"), valor("debits", "Débito"), valor("credits", "Crédito"), valor("closing", "Saldo final")];
const COLUMNAS_GUARDADAS = [...COLUMNAS, { key: "clasificacion", label: "Clasificación", nowrap: true, fit: true }];

const clasificacionDe = ({ current }) => {
    if (current === null) {
        return "";
    }
    return current ? "Corriente" : "No corriente";
};

const leerGuardadas = ({ saved, savedTotals }) => ({
    guardadas: saved.map((fila) => ({ ...fila, clasificacion: clasificacionDe(fila) })),
    totalesGuardadas: { name: "Totales", ...savedTotals },
});

mountScreen({
    components: { InformeChip },
    setup() {
        const vista = ref("balance");
        /** 1: con los signos de las reglas CHIP; solo cambia los archivos de lo guardado. */
        const fijos = reactive({ reglas: "1" });
        const isGuardando = ref(false);

        return {
            vista, fijos, isGuardando,
            informe: {
                notas: {
                    inicial: "Genere el balance del periodo, clasifíquelo y guárdelo; los archivos salen de lo guardado.",
                    generado: "El PDF es del balance calculado. El CSV, el TXT y el Excel, de la clasificación guardada.",
                },
                conEntidad: true,
                formatos: ["pdf", "excel", "csv", "txt"],
                isDisponible: (formato, { guardadas }) => formato === "pdf" || guardadas.length > 0,
                leer: (respuesta) => ({ lineas: respuesta.lines, totales: { name: "Totales", ...respuesta.totals }, puedeGuardar: respuesta.canSave, ...leerGuardadas(respuesta) }),
                negrita: ({ account }) => account.length !== 6,
                vistas: [
                    { clave: "balance", nombre: "Balance calculado", columnas: () => COLUMNAS, filas: ({ lineas }) => lineas, totales: ({ totales }) => totales, vacio: "No hay cuentas con datos en el periodo." },
                    { clave: "guardada", nombre: "Clasificación guardada", columnas: () => COLUMNAS_GUARDADAS, filas: ({ guardadas }) => guardadas, totales: ({ totalesGuardadas }) => totalesGuardadas, vacio: "El periodo no se ha clasificado y guardado." },
                ],
            },
            async guardar({ filtros, guardadas }, actualizar) {
                const reemplaza = guardadas.length ? `Reemplaza las ${guardadas.length} cuentas guardadas del periodo.` : "";
                if (isGuardando.value || !await confirm({ title: "¿Guardar la clasificación del periodo?", message: reemplaza, tone: guardadas.length ? "warning" : "info", confirmText: "Clasificar y guardar" })) {
                    return;
                }
                isGuardando.value = true;
                const respuesta = await api.post("guardar", filtros);
                isGuardando.value = false;
                if (!respuesta.status) {
                    alert({ title: "No se guardó", message: respuesta.msg, tone: "danger" });
                    return;
                }
                actualizar(leerGuardadas(respuesta));
                vista.value = "guardada";
                toast.success(respuesta.msg);
            },
        };
    },
    template: `
        <informe-chip v-bind="informe" v-model:vista="vista" :fijos="fijos">
            <template #filtros><ui-checkbox class="ui-span-auto" label="Reglas CHIP (signos) en los archivos" :model-value="fijos.reglas === '1'" @update:model-value="fijos.reglas = $event ? '1' : '2'" /></template>
            <template #acciones="{ reporte, actualizar }"><ui-button v-if="reporte.puedeGuardar && reporte.lineas.length" variant="primary" size="sm" icon="save" label="Clasificar y guardar" :loading="isGuardando" @click="guardar(reporte, actualizar)" /></template>
        </informe-chip>`,
});
