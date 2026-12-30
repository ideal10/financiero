/** Las entidades de seguridad social y lo que se le descuenta. */
import { CampoTercero } from "../../../../../Parametrizacion/Nomina/comun/campo_tercero.js";
import { CESANTIAS, ENTIDADES, api, nombreDe, personaTexto, propsParte } from "../contrato.js";

export const PanelSeguridad = {
    components: { CampoTercero },
    props: propsParte,
    data: () => ({ CESANTIAS, ENTIDADES, api }),
    computed: {
        riesgos() {
            return (this.contrato.opciones.riesgos ?? []).map(({ codigo, nombre, tarifa }) => ({ value: codigo, label: codigo === 0 ? nombre : `${codigo} - ${nombre} (${tarifa} %)` }));
        },
        entidades() {
            const { form } = this.contrato;
            return Object.entries(ENTIDADES).flatMap(([campo, nombre]) => [
                { label: nombre, value: personaTexto(form[campo]) },
                { label: `Afiliación a ${nombre}`, value: form[`fecha_${campo}`], format: "date" },
            ]);
        },
        aportes() {
            const { form } = this.contrato;
            return [
                { label: "Nivel de riesgo", value: this.riesgos.find(({ value }) => value === form.riesgo)?.label },
                { label: "Pago de cesantías", value: nombreDe(CESANTIAS, form.cesantias) },
                { label: "Salud", value: `${form.salud} %` },
                { label: "Pensión", value: `${form.pension} %` },
            ];
        },
    },
    template: `
        <ui-panel title="Entidades" :description="editable ? 'Deje en blanco la que no tenga. Sin fecha de afiliación, queda la de ingreso.' : ''">
            <ui-form-grid v-if="editable">
                <template v-for="(nombre, campo) in ENTIDADES" :key="campo">
                    <campo-tercero v-model="contrato.form[campo]" class="ui-span-2" :api="api" :label="nombre" clearable :error="errores[campo]" />
                    <ui-date-input v-model="contrato.form['fecha_' + campo]" :label="'Afiliación a ' + nombre" :error="errores['fecha_' + campo]" />
                </template>
            </ui-form-grid>
            <ui-details v-else :items="entidades" />
        </ui-panel>
        <ui-panel title="Riesgo y descuentos">
            <ui-form-grid v-if="editable" :columns="2">
                <ui-select v-model="contrato.form.riesgo" label="Nivel de riesgo" required placeholder="Seleccione" :options="riesgos" :error="errores.riesgo" />
                <ui-select v-model="contrato.form.cesantias" label="Pago de cesantías" required :options="CESANTIAS" :error="errores.cesantias" />
                <ui-money-input v-model="contrato.form.salud" symbol="%" label="Salud que paga la persona" required :error="errores.salud" />
                <ui-money-input v-model="contrato.form.pension" symbol="%" label="Pensión que paga la persona" required :error="errores.pension" />
            </ui-form-grid>
            <ui-details v-else :items="aportes" />
        </ui-panel>`,
};
