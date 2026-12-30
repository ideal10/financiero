/** Los motivos de retiro: se crean, se corrigen y se eliminan los que no están en ningún retiro. */
import { alert, confirm, page, toast } from "../../../../../stylebook/index.js";
import { api } from "../contrato.js";

const { permisos } = page.screen;
const COLUMNAS = [
    { key: "motivo", label: "Motivo" },
    { key: "usos", label: "Retiros", format: "number", fit: true },
    ...(permisos.editar ? [{ key: "corregir", label: "", fit: true }] : []),
    ...(permisos.eliminar ? [{ key: "eliminar", label: "", fit: true }] : []),
];

export const VentanaMotivos = {
    props: { modelValue: { type: Boolean, required: true }, motivos: { type: Array, required: true } },
    emits: ["update:modelValue", "cambiaron"],
    data: () => ({ COLUMNAS, permisos, id: 0, motivo: "", error: "", isGuardando: false }),
    watch: {
        modelValue() {
            this.editar();
        },
    },
    methods: {
        editar(fila = { id: 0, motivo: "" }) {
            Object.assign(this, { id: fila.id, motivo: fila.motivo, error: "" });
        },
        async guardar() {
            if (this.isGuardando) {
                return;
            }
            this.isGuardando = true;
            const respuesta = await api.post("guardar-motivo", { id: this.id, motivo: this.motivo });
            this.isGuardando = false;
            if (!respuesta.status) {
                this.error = respuesta.msg;
                return;
            }
            toast.success(respuesta.msg);
            this.editar();
            this.$emit("cambiaron");
        },
        async eliminar(fila) {
            if (!await confirm({ title: "¿Eliminar el motivo?", message: fila.motivo, tone: "danger", confirmText: "Eliminar" })) {
                return;
            }
            const respuesta = await api.post("eliminar-motivo", { id: fila.id });
            if (!respuesta.status) {
                await alert({ title: "No se eliminó", message: respuesta.msg, tone: "danger" });
                return;
            }
            toast.success(respuesta.msg);
            this.editar();
            this.$emit("cambiaron");
        },
    },
    template: `
        <ui-modal :model-value="modelValue" size="lg" title="Motivos de retiro" description="Si corrige uno, cambia también en los retiros que ya lo tienen." @update:model-value="$emit('update:modelValue', $event)">
            <ui-form-row v-if="id ? permisos.editar : permisos.crear">
                <ui-input v-model="motivo" :label="id ? 'Corregir el motivo' : 'Motivo nuevo'" maxlength="100" autocomplete="off" :error="error" @keydown.enter.prevent="guardar" />
                <ui-button v-if="id" label="Cancelar" @click="editar()" />
                <ui-button variant="primary" :icon="id ? 'save' : 'add'" :label="id ? 'Guardar' : 'Agregar'" :loading="isGuardando" @click="guardar" />
            </ui-form-row>
            <ui-table caption="Motivos de retiro" :columns="COLUMNAS" :rows="motivos" empty="Todavía no hay motivos.">
                <template #cell-corregir="{ row }">
                    <ui-button size="sm" icon="edit" :aria-label="'Corregir ' + row.motivo" title="Corregir" @click="editar(row)" />
                </template>
                <template #cell-eliminar="{ row }">
                    <ui-button v-if="!row.usos" size="sm" icon="trash" :aria-label="'Eliminar ' + row.motivo" title="Eliminar" @click="eliminar(row)" />
                </template>
            </ui-table>
        </ui-modal>`,
};
