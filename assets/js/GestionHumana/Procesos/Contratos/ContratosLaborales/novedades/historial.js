/** La pestaña Historial: los cargos, las renovaciones y los retiros, y cómo deshacer lo último. */
import { alert, confirm, formatDate, page } from "../../../../../stylebook/index.js";
import { api } from "../contrato.js";
import { propsVentana, useNovedad } from "./novedad.js";

const { ref } = Vue;

const puedeEditar = page.screen.permisos.editar;
const CARGOS = [
    { key: "cargo", label: "Cargo" },
    { key: "motivo", label: "Motivo" },
    { key: "desde", label: "Desde", format: "date", fit: true },
    { key: "hasta", label: "Hasta", fit: true },
    { key: "acto", label: "Acto administrativo", format: (acto, { acto_fecha }) => (acto ? `${acto} del ${formatDate(acto_fecha)}` : "") },
];
const NOVEDADES = [
    { key: "nombre", label: "Novedad", secondary: "detalle" },
    { key: "desde", label: "Empieza", format: "date", fit: true },
    { key: "hasta", label: "Termina", format: "date", fit: true },
    { key: "registrada", label: "Registrada", format: "date", fit: true },
];

export const PanelHistorial = {
    props: { guardado: propsVentana.guardado },
    emits: ["guardada"],
    setup(_props, { emit }) {
        /** El retiro al que se le escribe la fecha. */
        const retiro = ref(null);
        const fecha = ref("");
        const isDeshaciendo = ref(false);
        const novedad = useNovedad("fecha-retiro", {
            reglas: () => [["fecha", "Escriba la fecha de retiro.", !fecha.value]],
            datos: () => ({ novedad: retiro.value.id, fecha: fecha.value }),
        });

        return {
            ...novedad, retiro, fecha, isDeshaciendo, puedeEditar, CARGOS, NOVEDADES, formatDate,
            editarFecha(fila) {
                retiro.value = fila;
                fecha.value = fila.hasta ?? "";
                novedad.reiniciar();
            },
            async guardarFecha() {
                const mensaje = await novedad.guardar();
                if (mensaje) {
                    emit("guardada", mensaje);
                }
            },
            async deshacer({ nombre, detalle }) {
                if (isDeshaciendo.value || !await confirm({ title: `¿Deshacer: ${nombre}?`, message: `${detalle.replace(/\.$/, "")}. El contrato vuelve a como estaba antes. En la auditoría queda lo que había.`, tone: "danger", confirmText: "Deshacer" })) {
                    return;
                }
                isDeshaciendo.value = true;
                const respuesta = await api.post("deshacer", { id: page.screen.id });
                isDeshaciendo.value = false;
                if (respuesta.status) {
                    emit("guardada", respuesta.msg);
                } else {
                    alert({ title: "No se deshizo", message: respuesta.msg, tone: "danger" });
                }
            },
        };
    },
    template: `
        <ui-panel title="Cargos" icon="briefcase">
            <ui-table caption="Cargos que ha tenido" :columns="CARGOS" :rows="guardado.historial.cargos" bare>
                <template #cell-hasta="{ row }">{{ row.hasta ? formatDate(row.hasta) : guardado.estado === "TERMINADO" ? "Sin fecha" : "Actual" }}</template>
            </ui-table>
        </ui-panel>
        <ui-panel title="Contrato, renovaciones y retiros" icon="history">
            <ui-table caption="Contrato, renovaciones y retiros" :columns="NOVEDADES" :rows="guardado.historial.novedades" bare>
                <template #cell-hasta="{ row }">
                    <ui-button v-if="row.es_retiro && puedeEditar" size="sm" icon="edit" :label="row.hasta ? formatDate(row.hasta) : 'Escribir la fecha'" title="Fecha de retiro" @click="editarFecha(row)" />
                    <template v-else>{{ row.hasta ? formatDate(row.hasta) : row.es_retiro ? "Sin fecha" : "" }}</template>
                </template>
            </ui-table>
        </ui-panel>
        <ui-panel v-if="guardado.historial.ultima && puedeEditar" :title="'Lo último: ' + guardado.historial.ultima.nombre" icon="undo" :description="guardado.historial.ultima.detalle">
            <ui-alert v-if="guardado.historial.ultima.bloqueo">No se puede deshacer. {{ guardado.historial.ultima.bloqueo }}</ui-alert>
            <ui-button v-else icon="undo" label="Deshacer" :loading="isDeshaciendo" @click="deshacer(guardado.historial.ultima)" />
        </ui-panel>
        <ui-modal :model-value="retiro !== null" title="Fecha de retiro" description="Con ella se liquidan las prestaciones de quien se va." @update:model-value="retiro = null">
            <ui-date-input v-model="fecha" label="Fecha de retiro" required :min="guardado.ingreso ?? ''" hint="El último día que trabajó." :error="errores.fecha" />
            <template #footer>
                <ui-button label="Cancelar" @click="retiro = null" />
                <ui-button variant="primary" icon="save" label="Guardar" :loading="isGuardando" @click="guardarFecha" />
            </template>
        </ui-modal>`,
};
