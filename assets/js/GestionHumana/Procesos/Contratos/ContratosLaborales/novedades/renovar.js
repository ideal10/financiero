/** Renovar: nuevas condiciones para el mismo contrato. Se puede repetir. */
import { toDateInput } from "../../../../../stylebook/index.js";
import { lista, useContrato } from "../contrato.js";
import { propsVentana, siguienteDia, useNovedad } from "./novedad.js";

const { computed, watch } = Vue;

export const VentanaRenovar = {
    props: {
        ...propsVentana,
        /** Las listas que ya cargó la pantalla. */
        opciones: { type: Object, required: true },
    },
    emits: ["update:modelValue", "guardada"],
    setup(props, { emit }) {
        const contrato = useContrato();
        const { form } = contrato;
        const novedad = useNovedad("renovar", {
            reglas: () => [
                ["tipo", "Escoja el contrato de trabajo.", form.tipo === ""],
                ["fecha_ingreso", "Escriba cuándo empieza.", !form.fecha_ingreso],
                ["fecha_terminacion", "Escriba cuándo termina.", contrato.terminacion === "obligatoria" && !form.fecha_terminacion],
                ["periodo", "Escoja el periodo.", !form.periodo],
                ["cuenta", "Escoja la cuenta.", !form.cuenta],
            ],
            datos() {
                const [banco, cuenta] = form.cuenta.split("|");
                return { tipo: form.tipo, fecha_ingreso: form.fecha_ingreso, fecha_terminacion: contrato.terminacion ? form.fecha_terminacion : "", periodo: form.periodo, banco, cuenta };
            },
        });
        watch(() => props.modelValue, (isAbierta) => {
            if (isAbierta) {
                contrato.opciones = props.opciones;
                contrato.abrir(props.guardado);
                // Sigue a la terminación que tenía; las demás fechas se escriben.
                Object.assign(form, { fecha_ingreso: form.fecha_terminacion ? siguienteDia(form.fecha_terminacion) : "", fecha_terminacion: "" });
                novedad.reiniciar();
            }
        });

        return {
            ...novedad, contrato, form,
            minimo: computed(() => siguienteDia(props.guardado.form.fecha_ingreso)),
            periodos: computed(() => lista(props.opciones.periodos, false)),
            isFutura: computed(() => form.fecha_ingreso > toDateInput(new Date())),
            async enviar() {
                const mensaje = await novedad.guardar();
                if (mensaje) {
                    emit("guardada", mensaje);
                }
            },
        };
    },
    template: `
        <ui-modal :model-value="modelValue" size="lg" title="Renovar el contrato" description="Sigue con la misma persona, el mismo cargo y la fecha de ingreso. Cambie lo que sea distinto." @update:model-value="$emit('update:modelValue', $event)">
            <ui-form-grid :columns="2">
                <ui-select v-if="contrato.tiposContrato.length > 1" v-model="form.tipo" class="ui-span-full" label="Contrato de trabajo" required :options="contrato.tiposContrato" :error="errores.tipo" />
                <ui-date-input v-model="form.fecha_ingreso" label="Empieza" required :min="minimo" :error="errores.fecha_ingreso" />
                <ui-date-input v-if="contrato.terminacion" v-model="form.fecha_terminacion" label="Termina" :required="contrato.terminacion === 'obligatoria'" :min="form.fecha_ingreso" :hint="contrato.terminacion === 'opcional' ? 'Solo si ya se sabe.' : ''" :error="errores.fecha_terminacion" />
                <ui-select v-model="form.periodo" label="Periodo de pago" required :options="periodos" :error="errores.periodo" />
                <ui-select v-model="form.cuenta" label="Cuenta bancaria" required :options="contrato.opcionesCuenta" :error="errores.cuenta" />
            </ui-form-grid>
            <ui-alert v-if="isFutura" tone="warning">Empieza después de hoy. Preliquidación la cuenta desde su fecha, pero Pago de empleados la toma desde que la guarde. Si le falta pagar un mes anterior, hágalo primero.</ui-alert>
            <template #footer>
                <ui-button label="Cancelar" @click="$emit('update:modelValue', false)" />
                <ui-button variant="primary" icon="save" label="Renovar" :loading="isGuardando" @click="enviar" />
            </template>
        </ui-modal>`,
};
