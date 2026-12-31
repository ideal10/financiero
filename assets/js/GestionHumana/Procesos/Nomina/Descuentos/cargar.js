/** La ventana que crea descuentos desde Excel: dice qué filas no se guardaron y por qué. Las reglas, en CargaDescuentos. */
import { page } from "../../../../stylebook/index.js";
import { api } from "./descuento.js";

const { computed, ref, watch } = Vue;

const RECHAZADOS = [
    { key: "fila", label: "Fila", align: "center", fit: true },
    { key: "contrato", label: "Contrato", align: "center", fit: true },
    { key: "motivo", label: "Por qué no se guardó" },
];

export const VentanaCargar = {
    props: { modelValue: { type: Boolean, required: true } },
    emits: ["update:modelValue", "cargada"],
    setup(props, { emit }) {
        const archivo = ref(null);
        const error = ref("");
        const resultado = ref(null);
        const isCargando = ref(false);
        watch(() => props.modelValue, () => {
            archivo.value = null;
            resultado.value = null;
        });
        watch(archivo, () => { error.value = ""; });

        return {
            RECHAZADOS, archivo, error, resultado, isCargando, plantilla: page.screen.plantilla,
            guardados: computed(() => (resultado.value?.guardados === 1 ? "Se guardó 1 descuento." : `Se guardaron ${resultado.value?.guardados} descuentos.`)),
            async cargar() {
                if (!archivo.value) {
                    error.value = "Elija el archivo.";
                    return;
                }
                isCargando.value = true;
                const respuesta = await api.post("cargar", { archivo: archivo.value });
                isCargando.value = false;
                if (!respuesta.status) {
                    error.value = respuesta.msg;
                    return;
                }
                resultado.value = respuesta;
                emit("cargada");
            },
        };
    },
    template: `
        <ui-modal :model-value="modelValue" size="lg" title="Cargar descuentos desde Excel" :persistent="isCargando" @update:model-value="$emit('update:modelValue', $event)">
            <template v-if="!resultado">
                <ui-alert tone="warning" hint>Use la plantilla: trae una hoja con los códigos. La primera cuota es la de este mes. Las filas con errores no se guardan y se muestran aquí.</ui-alert>
                <ui-file-input v-model="archivo" label="Archivo de Excel" required accept=".xls,.xlsx" :error="error" />
            </template>
            <template v-else>
                <ui-alert :tone="resultado.rechazados.length ? 'warning' : 'success'" :title="guardados">{{ resultado.rechazados.length ? 'Corrija estas filas y cargue un archivo solo con ellas: las demás ya quedaron guardadas.' : '' }}</ui-alert>
                <ui-table v-if="resultado.rechazados.length" caption="Filas que no se guardaron" :columns="RECHAZADOS" :rows="resultado.rechazados" row-key="fila" />
            </template>
            <template #footer>
                <ui-button v-if="!resultado" icon="download" label="Plantilla" :href="plantilla" />
                <ui-button :label="resultado ? 'Cerrar' : 'Cancelar'" @click="$emit('update:modelValue', false)" />
                <ui-button v-if="!resultado" variant="primary" icon="upload" label="Cargar" :loading="isCargando" @click="cargar" />
            </template>
        </ui-modal>`,
};
