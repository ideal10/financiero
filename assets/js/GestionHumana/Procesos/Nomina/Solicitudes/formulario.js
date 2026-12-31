/** <formulario-solicitud>: qué liquidación se pide y cuánto por cada cuenta, en Crear y en Ver. */
import { BotonNorma } from "../../../../Parametrizacion/Nomina/comun/norma.js";
import { mesTexto } from "../Preliquidacion/preliquidacion.js";
import { MAX_DESCRIPCION } from "./solicitud.js";

const COLUMNAS = [
    { key: "codigo", label: "Cuenta", nowrap: true, fit: true },
    { key: "nombre", label: "Nombre" },
    { key: "valor", label: "Valor", format: "money", nowrap: true, fit: true },
];

export const FormularioSolicitud = {
    components: { BotonNorma },
    props: {
        /** useSolicitud(). */
        solicitud: { type: Object, required: true },
        errores: { type: Object, default: () => ({}) },
        editable: { type: Boolean, default: false },
        /** En Ver, lo que ya no se cambia. */
        guardada: { type: Object, default: null },
    },
    data: () => ({ COLUMNAS, MAX_DESCRIPCION }),
    computed: {
        form() {
            return this.solicitud.form;
        },
        liquidaciones() {
            return this.solicitud.opciones.liquidaciones.map(({ id, mes, descripcion }) => ({ value: id, label: `${id} - ${mesTexto(mes)} - ${descripcion}` }));
        },
        /** Presupuesto no ve la solicitud de una liquidación de otra vigencia. */
        vigencia() {
            return this.guardada?.vigencia ?? this.solicitud.opciones.liquidaciones.find(({ id }) => id === this.form.liquidacion)?.vigencia ?? "";
        },
        limites() {
            return this.vigencia ? { min: `${this.vigencia}-01-01`, max: `${this.vigencia}-12-31` } : {};
        },
        fijos() {
            const { liquidacion, liquidacion_descripcion: descripcion, planilla, mes, cdp } = this.guardada;
            return [
                { label: "Liquidación", value: `${liquidacion} - ${descripcion}`, wide: true },
                { label: "Qué se paga", value: planilla ? "Planilla de aportes" : "Pago de empleados" },
                { label: "Mes de la nómina", value: mesTexto(mes) },
                { label: "CDP", value: cdp ?? "Pendiente" },
                ...(this.editable ? [] : [{ label: "Fecha", value: this.form.fecha, format: "date" }, { label: "Objeto", value: this.form.descripcion, wide: true }]),
            ];
        },
        filas() {
            return this.form.lineas.map((linea, indice) => ({ id: indice, ...linea }));
        },
        vacia() {
            if (this.solicitud.rechazo) {
                return "No se pudo calcular.";
            }
            return this.form.liquidacion ? "No tiene valores para pedir." : "Escoja la liquidación para ver lo que se pide.";
        },
    },
    template: `
        <ui-panel title="Datos">
            <ui-details v-if="guardada" :items="fijos" />
            <ui-form-grid v-if="editable">
                <ui-combobox v-if="!guardada" v-model="form.liquidacion" class="ui-span-2" label="Liquidación" required placeholder="Escoja una sin solicitud" :options="liquidaciones" :error="errores.liquidacion" />
                <ui-date-input v-model="form.fecha" label="Fecha" required v-bind="limites" :error="errores.fecha" />
                <ui-textarea v-model="form.descripcion" class="ui-span-3" label="Objeto" required :maxlength="MAX_DESCRIPCION" :error="errores.descripcion" />
            </ui-form-grid>
        </ui-panel>
        <ui-panel title="Lo que se pide" :description="guardada ? '' : 'Por cuenta de gasto, con las mismas reglas con que Presupuesto hace el CDP.'">
            <template #actions><boton-norma :norma="solicitud.opciones.normas.aprobacion_nomina" :vigencia="vigencia" /></template>
            <ui-alert v-if="solicitud.rechazo" tone="danger" title="No se pudo calcular">{{ solicitud.rechazo }}</ui-alert>
            <ui-alert v-if="solicitud.problemas.length" tone="danger" title="Presupuesto no podría hacer el CDP. Corrija esto antes de pedirlo">
                <div v-for="problema in solicitud.problemas" :key="problema">{{ problema }}</div>
            </ui-alert>
            <ui-table caption="Valor por cuenta" :columns="COLUMNAS" :rows="filas" :totals="filas.length ? { codigo: 'Total', valor: form.total } : null" :loading="solicitud.isCalculando" :empty="vacia">
                <template #cell-codigo="{ row }"><template v-if="row.codigo">{{ row.codigo }}</template><ui-badge v-else tone="danger" label="Sin cuenta" /></template>
            </ui-table>
        </ui-panel>`,
};
