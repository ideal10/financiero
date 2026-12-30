/** <pestana-retenciones :form :retenciones :editable>: the withholdings that apply to the RP, or that none does. */
import { alert, confirm, formatMoney, server } from "../../../stylebook/index.js";
import { retencionAplicada, totalDe } from "./radicado.js";

const COLUMNAS = [
    { key: "codigo", label: "Código", fit: true },
    { key: "nombre", label: "Nombre de la retención" },
    { key: "porcentaje", label: "Porcentaje", align: "right", fit: true, format: (porcentaje) => `${porcentaje} %` },
    { key: "valor", label: "Valor", format: "money", width: "12rem" },
];
/** It opens by its code, which is not its id. */
const urlDeRetencion = (codigo) => server("tesoreria/recursos/retenciones-pagos").urlOf(`editar/${encodeURIComponent(codigo)}`);

export const PestanaRetenciones = {
    props: {
        form: { type: Object, required: true },
        /** The active ones, as DestinoCompraCatalog::withholdings() gives them. */
        retenciones: { type: Array, required: true },
        editable: { type: Boolean, default: false },
    },
    data: () => ({ COLUMNAS }),
    computed: {
        /** With what each one takes of the RP. */
        opciones() {
            return this.retenciones.map((retencion) => retencionAplicada(retencion, this.form.valorRp));
        },
        total() {
            return totalDe(this.form.retenciones);
        },
        isSinRp() {
            return this.form.rubros.length === 0;
        },
        pista() {
            return this.isSinRp ? "Elija primero el registro presupuestal" : "";
        },
    },
    methods: {
        urlDeRetencion,
        estaAgregada({ id }) {
            return this.form.retenciones.some((agregada) => agregada.id === id);
        },
        agregar(retencion) {
            if (this.total + retencion.valor > this.form.valorRp) {
                alert({ title: "No se puede agregar la retención", message: `El total de las retenciones no puede ser mayor al valor del RP, ${formatMoney(this.form.valorRp)}.`, tone: "warning" });
                return;
            }
            this.form.retenciones.push({ ...retencion });
        },
        /** Asks only when there is a value to lose. */
        async quitar({ id, nombre, valor }) {
            if (!valor || await confirm({ title: "¿Quitar la retención?", message: `${nombre}, por ${formatMoney(valor)}.`, tone: "danger", confirmText: "Quitar la retención" })) {
                this.form.retenciones = this.form.retenciones.filter((retencion) => retencion.id !== id);
            }
        },
        async marcarNoAplica(noAplica) {
            const cuantas = this.form.retenciones.length;
            if (noAplica && cuantas && !await confirm({ title: "¿No aplican retenciones?", message: cuantas === 1 ? "Se quitará la retención que ya agregó." : `Se quitarán las ${cuantas} retenciones que ya agregó.`, tone: "danger", confirmText: cuantas === 1 ? "Quitar la retención" : "Quitar las retenciones" })) {
                return;
            }
            Object.assign(this.form, { noAplica, retenciones: noAplica ? [] : this.form.retenciones });
        },
    },
    template: `
        <ui-form-grid v-if="editable">
            <ui-lookup class="ui-span-2" label="Agregar retención" title="Retenciones y descuentos" placeholder="Clic para buscar la retención" :columns="COLUMNAS" :items="opciones" code-key="codigo" name-key="nombre" row-key="id" :row-disabled="estaAgregada"
                :disabled="isSinRp || form.noAplica" :hint="pista" :model-value="null" @update:model-value="agregar" />
            <ui-switch label="No aplica retenciones" :disabled="isSinRp" :model-value="form.noAplica" @update:model-value="marcarNoAplica" />
        </ui-form-grid>
        <ui-table :columns="COLUMNAS" :rows="form.retenciones" :empty="form.noAplica ? 'No aplica retenciones.' : 'No se han agregado retenciones.'" :removable="editable" remove-text="Quitar la retención" :totals="{ nombre: 'Total', valor: total }" @remove="quitar">
            <template #cell-codigo="{ row }"><a class="ui-link" :href="urlDeRetencion(row.codigo)" target="_blank" rel="noopener" title="Abrir la retención en otra pestaña">{{ row.codigo }}</a></template>
        </ui-table>`,
};
