/** Cambiar de cargo: ascenso, traslado, encargo o el fin de uno. El contrato sigue siendo el mismo. */
import { formatMoney, page, toDateInput } from "../../../../../stylebook/index.js";
import { BotonNorma } from "../../../../../Parametrizacion/Nomina/comun/norma.js";
import { buscarCargos, COLUMNAS_CARGO } from "../formulario/cargo.js";
import { propsVentana, siguienteDia, useNovedad } from "./novedad.js";

const { computed, reactive, watch } = Vue;

const ENCARGO = "encargo";
const FIN_ENCARGO = "fin_encargo";
const DIFERENCIA = [{ value: "S", label: "Sí, gana lo del encargo" }, { value: "N", label: "No, sigue con su salario" }];
const vacio = () => ({ motivo: "ascenso", cargo: null, paga_diferencia: "", desde: "", acto: "", acto_fecha: "" });

export const VentanaCargo = {
    components: { BotonNorma },
    props: propsVentana,
    emits: ["update:modelValue", "guardada"],
    setup(props, { emit }) {
        const form = reactive(vacio());
        const isFin = computed(() => form.motivo === FIN_ENCARGO);
        const novedad = useNovedad("cambiar-cargo", {
            reglas: () => [
                ["cargo", "Escoja el cargo nuevo.", !isFin.value && !form.cargo],
                ["paga_diferencia", "Diga si se paga la diferencia.", form.motivo === ENCARGO && !form.paga_diferencia],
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
            ...novedad, form, isFin, isEncargo: computed(() => form.motivo === ENCARGO), norma: page.screen.normaEncargo, DIFERENCIA, buscarCargos, COLUMNAS_CARGO, formatMoney,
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
                <template v-if="isEncargo">
                    <ui-segmented v-model="form.paga_diferencia" class="ui-span-full" label="¿Se paga la diferencia salarial?" required :options="DIFERENCIA" hint="Se paga solo si el titular del cargo no está recibiendo ese salario." :error="errores.paga_diferencia" />
                    <div class="ui-span-full"><boton-norma :norma="norma" /></div>
                </template>
                <ui-date-input v-model="form.desde" class="ui-span-full" :label="isFin ? 'Vuelve desde' : 'Rige desde'" required :min="minimo" :max="hoy" hint="No puede ser una fecha futura." :error="errores.desde" />
                <ui-input v-model="form.acto" label="Acto administrativo" :required="!isFin" maxlength="50" placeholder="Número" autocomplete="off" :error="errores.acto" />
                <ui-date-input v-model="form.acto_fecha" label="Fecha del acto" :required="!isFin" :max="hoy" :error="errores.acto_fecha" />
            </ui-form-grid>
            <ui-alert tone="info">La preliquidación de ese mes sale con un renglón por cada cargo, con sus días y su salario. Las que ya están liquidadas no cambian.</ui-alert>
            <template #footer>
                <ui-button label="Cancelar" @click="$emit('update:modelValue', false)" />
                <ui-button variant="primary" icon="save" label="Guardar el cambio" :loading="isGuardando" @click="enviar" />
            </template>
        </ui-modal>`,
};
