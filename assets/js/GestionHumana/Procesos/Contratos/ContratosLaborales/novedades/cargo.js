/** Cambiar de cargo: ascenso, traslado, encargo o el fin de uno. El contrato sigue siendo el mismo. */
import { formatMoney, page, toDateInput } from "../../../../../stylebook/index.js";
import { buscarCargos, COLUMNAS_CARGO } from "../formulario/cargo.js";
import { propsVentana, siguienteDia, useNovedad } from "./novedad.js";

const { computed, reactive, watch } = Vue;

const FIN_ENCARGO = "fin_encargo";
const vacio = () => ({ motivo: "ascenso", cargo: null, desde: "", acto: "", acto_fecha: "" });

export const VentanaCargo = {
    props: propsVentana,
    emits: ["update:modelValue", "guardada"],
    setup(props, { emit }) {
        const form = reactive(vacio());
        const isFin = computed(() => form.motivo === FIN_ENCARGO);
        const novedad = useNovedad("cambiar-cargo", {
            reglas: () => [
                ["cargo", "Escoja el cargo nuevo.", !isFin.value && !form.cargo],
                ["desde", "Escriba desde cuándo.", !form.desde],
                ["acto", "Escriba el número.", !isFin.value && !form.acto.trim()],
                ["acto_fecha", "Escriba la fecha.", (!isFin.value || form.acto.trim() !== "") && !form.acto_fecha],
            ],
            datos: () => ({ ...form, cargo: form.cargo?.code ?? "" }),
        });
        watch(() => props.modelValue, (isAbierta) => {
            if (isAbierta) {
                Object.assign(form, vacio(), props.guardado.historial.titular ? { motivo: FIN_ENCARGO } : {});
                novedad.reiniciar();
            }
        });

        return {
            ...novedad, form, isFin, buscarCargos, COLUMNAS_CARGO, formatMoney,
            hoy: toDateInput(new Date()),
            motivos: computed(() => page.screen.motivosCargo.filter(({ value }) => value !== FIN_ENCARGO || props.guardado.historial.titular)),
            minimo: computed(() => siguienteDia(props.guardado.historial.cargos.at(-1).desde)),
            async enviar() {
                const mensaje = await novedad.guardar();
                if (mensaje) {
                    emit("guardada", mensaje);
                }
            },
        };
    },
    template: `
        <ui-modal :model-value="modelValue" size="lg" title="Cambiar de cargo" :description="'Ahora es ' + guardado.cargo.name + ', con ' + formatMoney(guardado.cargo.salario) + '.'" @update:model-value="$emit('update:modelValue', $event)">
            <ui-form-grid :columns="2">
                <ui-segmented v-model="form.motivo" class="ui-span-full" label="Motivo" required :options="motivos" :error="errores.motivo" />
                <ui-alert v-if="isFin" class="ui-span-full">Vuelve a su cargo: {{ guardado.historial.titular }}.</ui-alert>
                <ui-lookup v-else v-model="form.cargo" class="ui-span-full" label="Cargo nuevo" required :columns="COLUMNAS_CARGO" row-key="fila" :search="buscarCargos" search-placeholder="Cargo, código o quien lo ocupa" :hint="form.cargo ? 'Salario del año: ' + formatMoney(form.cargo.salario) : ''" :error="errores.cargo" />
                <ui-date-input v-model="form.desde" class="ui-span-full" :label="isFin ? 'Vuelve desde' : 'Rige desde'" required :min="minimo" :max="hoy" hint="No puede ser una fecha futura." :error="errores.desde" />
                <ui-input v-model="form.acto" label="Acto administrativo" :required="!isFin" maxlength="50" placeholder="Número" autocomplete="off" :error="errores.acto" />
                <ui-date-input v-model="form.acto_fecha" label="Fecha del acto" :required="!isFin" :max="hoy" :error="errores.acto_fecha" />
            </ui-form-grid>
            <ui-alert tone="warning">Las nóminas que haga después toman el salario del cargo nuevo para todo el mes. Las que ya hizo no cambian.</ui-alert>
            <template #footer>
                <ui-button label="Cancelar" @click="$emit('update:modelValue', false)" />
                <ui-button variant="primary" icon="save" label="Guardar el cambio" :loading="isGuardando" @click="enviar" />
            </template>
        </ui-modal>`,
};
