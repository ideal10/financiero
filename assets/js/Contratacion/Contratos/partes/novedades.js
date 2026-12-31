/** <panel-novedades :contrato="id" :novedades :cambios :anular @cambio>: lo registrado en el seguimiento y quién ha cambiado qué. */
import { alert, formatDate } from "../../../stylebook/index.js";
import { api } from "../../comun/contratos.js";

const { computed, ref } = Vue;

export const PanelNovedades = {
    props: { contrato: { type: Number, required: true }, novedades: { type: Array, required: true }, cambios: { type: Array, required: true }, anular: { type: Boolean, default: false } },
    emits: ["cambio"],
    setup(props, { emit }) {
        const abierta = ref(null);
        const motivo = ref("");
        const error = ref("");
        const isAnulando = ref(false);
        async function anularla() {
            if (!motivo.value.trim()) {
                error.value = "Escriba el motivo.";
                return;
            }
            isAnulando.value = true;
            const respuesta = await api.post("anular", { id: props.contrato, novedad: abierta.value.id, motivo: motivo.value });
            isAnulando.value = false;
            if (!respuesta.status) {
                alert({ title: "No se anuló", message: respuesta.msg, tone: "danger" });
                return;
            }
            abierta.value = null;
            emit("cambio", respuesta.msg);
        }
        return {
            abierta, motivo, error, isAnulando, anularla,
            abrir(novedad) {
                motivo.value = "";
                error.value = "";
                abierta.value = novedad;
            },
            filasCambios: computed(() => props.cambios.map((cambio, id) => ({ ...cambio, id }))),
            COLUMNAS: [{ key: "fecha", label: "Fecha", format: "date", align: "center", fit: true }, { key: "tipo", label: "Novedad", nowrap: true, fit: true }, { key: "detalle", label: "Detalle" }, { key: "usuario", label: "Registrada por" }, { key: "archivo", label: "PDF", align: "center", fit: true }, { key: "vigente", label: "Estado", align: "center", fit: true }, ...(props.anular ? [{ key: "accion", label: "", fit: true }] : [])],
            CAMBIOS: [{ key: "fecha", label: "Fecha", nowrap: true, fit: true, format: (fecha) => `${formatDate(fecha.slice(0, 10))} ${fecha.slice(11, 16)}` }, { key: "usuario", label: "Usuario" }, { key: "accion", label: "Qué hizo" }, { key: "funcion", label: "Dónde" }],
        };
    },
    template: `
        <div class="ui-page__column">
            <ui-panel title="Novedades" icon="news" :count="novedades.length">
                <ui-table :columns="COLUMNAS" :rows="novedades" empty="No se ha registrado ninguna.">
                    <template #cell-archivo="{ value }"><a v-if="value" class="ui-link" :href="value" target="_blank">Abrir</a></template>
                    <template #cell-vigente="{ row, value }"><ui-status :label="value ? 'Vigente' : 'Anulada'" :tone="value ? 'success' : 'danger'" /><span v-if="!value" class="ui-secondary">{{ row.anulado }}</span></template>
                    <template #cell-accion="{ row }"><ui-button v-if="row.vigente" size="sm" variant="ghost" icon="ban" @click="abrir(row)">Anular</ui-button></template>
                </ui-table>
            </ui-panel>
            <ui-panel title="Quién ha cambiado qué" icon="users" :count="cambios.length" description="Lo que guarda la auditoría de los registros de este contrato">
                <ui-table :columns="CAMBIOS" :rows="filasCambios" max-height="20rem" empty="La auditoría no tiene cambios de este contrato." />
            </ui-panel>
            <ui-modal :model-value="Boolean(abierta)" title="Anular la novedad" :description="abierta ? abierta.tipo + '. Deja de contar para el contrato, pero queda en la lista.' : ''" @update:model-value="abierta = null">
                <ui-textarea v-model="motivo" label="Motivo" required :max="500" :error="error" />
                <template #footer="{ close }"><ui-button @click="close">Cancelar</ui-button><ui-button variant="danger" icon="ban" :loading="isAnulando" @click="anularla">Anular la novedad</ui-button></template>
            </ui-modal>
        </div>`,
};
