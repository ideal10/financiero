/** <ventana-extractos v-model :datos :extractos :cerrada @cambio>: the bank statements of the account and period, to upload, download or delete. */
import { alert, confirm, dateRange, toast } from "../../../stylebook/index.js";
import { api } from "./conciliacion.js";

const { computed, ref, watch } = Vue;

const COLUMNAS = [
    { key: "id", label: "Id", fit: true },
    { key: "file", label: "Archivo" },
    { key: "url", label: "Descarga", align: "center", fit: true },
    { key: "balance", label: "Saldo", format: "money", fit: true },
    { key: "user_name", label: "Usuario" },
    { key: "created", label: "Creado", format: "date", fit: true },
];

export const VentanaExtractos = {
    props: {
        modelValue: { type: Boolean, required: true },
        /** The account, the period and the balances on screen, which are saved with the file. */
        datos: { type: Object, required: true },
        extractos: { type: Array, required: true },
        cerrada: { type: Boolean, default: false },
    },
    emits: ["update:modelValue", "cambio"],
    setup(props, { emit }) {
        const archivo = ref(null);
        const isRevisado = ref(false);
        const isGuardando = ref(false);

        function limpiar() {
            archivo.value = null;
            isRevisado.value = false;
        }
        watch(() => props.modelValue, limpiar);

        function terminar({ status, msg }) {
            if (!status) {
                alert({ title: msg, tone: "danger" });
                return;
            }
            toast.success(msg);
            limpiar();
            emit("cambio");
        }

        return {
            COLUMNAS, archivo, isRevisado, isGuardando,
            descripcion: computed(() => `Cuenta ${props.datos.cuenta} ${dateRange(props.datos.fecha_inicial, props.datos.fecha_final)}`),
            async guardar() {
                isRevisado.value = true;
                if (!archivo.value || isGuardando.value) {
                    return;
                }
                isGuardando.value = true;
                const respuesta = await api.post("guardarExtracto", { ...props.datos, pdf_extracto: archivo.value });
                isGuardando.value = false;
                terminar(respuesta);
            },
            async eliminar({ id }) {
                if (await confirm({ title: "¿Eliminar el extracto?", message: "Deja de aparecer en la conciliación de este periodo.", tone: "danger", confirmText: "Eliminar el extracto" })) {
                    terminar(await api.post("eliminarExtracto", { id }));
                }
            },
        };
    },
    template: `
        <ui-modal :model-value="modelValue" size="lg" title="Ingreso de Extractos Bancarios" :description="descripcion" @update:model-value="$emit('update:modelValue', $event)">
            <template v-if="!cerrada">
                <ui-file-input v-model="archivo" label="Extracto" required accept=".pdf" :error="isRevisado && !archivo ? 'Elija el archivo' : ''" />
                <ui-button-group><ui-button variant="primary" label="Guardar extracto" :loading="isGuardando" @click="guardar" /></ui-button-group>
            </template>
            <ui-table caption="Extractos" max-height="40vh" :columns="COLUMNAS" :rows="extractos" empty="No hay extractos de este periodo." :removable="!cerrada" remove-text="Eliminar el extracto" @remove="eliminar">
                <template #cell-url="{ value }"><ui-button v-if="value" variant="ghost" size="sm" icon="download" icon-only label="Descargar el extracto" :href="value" target="_blank" /><template v-else>Sin extracto</template></template>
            </ui-table>
        </ui-modal>`,
};
