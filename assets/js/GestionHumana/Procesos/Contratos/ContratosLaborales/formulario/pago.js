/** Vinculación, fechas y pago. */
import { BotonNorma } from "../../../../../Parametrizacion/Nomina/comun/norma.js";
import { lista, norma, propsParte, vinculaciones } from "../contrato.js";

export const PanelPago = {
    components: { BotonNorma },
    props: {
        ...propsParte,
        /** De un contrato renovado, las fechas son las de la renovación. */
        renovado: { type: Boolean, default: false },
    },
    data: () => ({ norma, opcionesVinculacion: vinculaciones.filter(({ codigo }) => codigo).map(({ codigo, nombre }) => ({ value: codigo, label: nombre })) }),
    computed: {
        periodos() {
            return lista(this.contrato.opciones.periodos, false);
        },
        ingreso() {
            return this.renovado ? "Inicio de la renovación" : "Fecha de ingreso";
        },
        ayudaTipo() {
            return this.contrato.tiposContrato.find(({ value }) => value === this.contrato.form.tipo)?.ayuda ?? "";
        },
        datos() {
            const { form, vinculacion, tieneContrato, terminacion, tiposContrato, opcionesCuenta } = this.contrato;
            return [
                { label: "Tipo de vinculación", value: vinculacion?.nombre },
                ...(tieneContrato ? [{ label: "Contrato de trabajo", value: tiposContrato.find(({ value }) => value === form.tipo)?.label }] : []),
                { label: this.ingreso, value: form.fecha_ingreso, format: "date" },
                ...(terminacion ? [{ label: "Fecha de terminación", value: form.fecha_terminacion, format: "date" }] : []),
                { label: "Periodo de pago", value: this.periodos.find(({ value }) => value === form.periodo)?.label },
                { label: "Cuenta bancaria", value: opcionesCuenta.find(({ value }) => value === form.cuenta)?.label },
            ];
        },
    },
    template: `
        <ui-panel title="Vinculación y pago">
            <template #actions><boton-norma :norma="norma" /></template>
            <ui-form-grid v-if="editable" :columns="2">
                <ui-select :model-value="contrato.form.tipo_vinculacion" class="ui-span-full" label="Tipo de vinculación" required placeholder="Seleccione" :options="opcionesVinculacion" :hint="contrato.vinculacion?.ayuda" :error="errores.tipo_vinculacion" @update:model-value="contrato.escogerVinculacion" />
                <ui-select v-if="contrato.tiposContrato.length > 1" v-model="contrato.form.tipo" class="ui-span-full" label="Contrato de trabajo" required placeholder="Seleccione" :options="contrato.tiposContrato" :hint="ayudaTipo" :error="errores.tipo" />
                <ui-date-input v-model="contrato.form.fecha_ingreso" :label="ingreso" required :error="errores.fecha_ingreso" />
                <ui-date-input v-if="contrato.terminacion" v-model="contrato.form.fecha_terminacion" label="Fecha de terminación" :required="contrato.terminacion === 'obligatoria'" :min="contrato.form.fecha_ingreso" :hint="contrato.terminacion === 'opcional' ? 'Solo si ya se sabe.' : ''" :error="errores.fecha_terminacion" />
                <ui-select v-model="contrato.form.periodo" label="Periodo de pago" required placeholder="Seleccione" :options="periodos" :error="errores.periodo" />
                <ui-select v-model="contrato.form.cuenta" label="Cuenta bancaria" required placeholder="Seleccione" :options="contrato.opcionesCuenta" :hint="contrato.form.tercero && !contrato.opcionesCuenta.length ? 'Esta persona no tiene cuentas: regístrela en Terceros.' : ''" :error="errores.cuenta" />
            </ui-form-grid>
            <ui-details v-else :items="datos" />
        </ui-panel>`,
};
