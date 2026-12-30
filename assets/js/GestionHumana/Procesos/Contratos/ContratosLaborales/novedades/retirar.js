/** Retirar a la persona: el contrato queda terminado. Desde aquí se administran los motivos. */
import { page } from "../../../../../stylebook/index.js";
import { api } from "../contrato.js";
import { VentanaMotivos } from "./motivos.js";
import { propsVentana, useNovedad } from "./novedad.js";

const { computed, reactive, ref, watch } = Vue;

export const VentanaRetirar = {
    components: { VentanaMotivos },
    props: propsVentana,
    emits: ["update:modelValue", "guardada"],
    setup(props, { emit }) {
        const form = reactive({ motivo: "", fecha: "" });
        const motivos = ref([]);
        const isMotivos = ref(false);
        const novedad = useNovedad("retirar", {
            reglas: () => [["motivo", "Escoja el motivo.", !form.motivo], ["fecha", "Escriba la fecha de retiro.", !form.fecha]],
            datos: () => form,
        });
        async function cargarMotivos() {
            motivos.value = (await api.post("motivos")).motivos ?? [];
            if (!motivos.value.some(({ id }) => id === form.motivo)) {
                form.motivo = "";
            }
        }
        watch(() => props.modelValue, (isAbierta) => {
            if (isAbierta) {
                Object.assign(form, { motivo: "", fecha: "" });
                novedad.reiniciar();
                cargarMotivos();
            }
        });

        return {
            ...novedad, form, motivos, isMotivos, cargarMotivos,
            puedeMotivos: Object.values(page.screen.permisos).some(Boolean),
            opciones: computed(() => motivos.value.map(({ id, motivo }) => ({ value: id, label: motivo }))),
            minimo: computed(() => props.guardado.historial.cargos.at(-1).desde),
            async enviar() {
                const mensaje = await novedad.guardar();
                if (mensaje) {
                    emit("guardada", mensaje);
                }
            },
        };
    },
    template: `
        <ui-modal :model-value="modelValue" title="Retirar del contrato" :description="guardado.form.tercero?.name" @update:model-value="$emit('update:modelValue', $event)">
            <ui-form-grid :columns="1">
                <ui-select v-model="form.motivo" label="Motivo" required placeholder="Seleccione" :options="opciones" :error="errores.motivo" />
                <ui-date-input v-model="form.fecha" label="Fecha de retiro" required :min="minimo" hint="El último día que trabaja." :error="errores.fecha" />
            </ui-form-grid>
            <ui-alert tone="warning" title="Qué sigue">El contrato queda terminado y solo se consulta. En Nómina, Preliquidación, se le pagan los días y las prestaciones que se le deban hasta esa fecha.</ui-alert>
            <template #footer>
                <ui-button v-if="puedeMotivos" icon="list" label="Motivos" @click="isMotivos = true" />
                <ui-button label="Cancelar" @click="$emit('update:modelValue', false)" />
                <ui-button variant="danger" icon="ban" label="Retirar" :loading="isGuardando" @click="enviar" />
            </template>
        </ui-modal>
        <ventana-motivos v-model="isMotivos" :motivos="motivos" @cambiaron="cargarMotivos" />`,
};
