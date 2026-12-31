/** Las columnas del formato y la columna de cada cuenta, en dos pestañas. */
import { alert, formatNumber } from "../../../../stylebook/index.js";
import { propsFormulario } from "../../../../Parametrizacion/Nomina/comun/pantallas.js";
import { opcionesCon } from "../comun/api.js";
import { LISTA, claveDe, columnasDe } from "./formato.js";

const COLUMNAS = [
    { key: "name", label: "Columna" },
    { key: "calculated", label: "Tipo", align: "center", fit: true, format: (isCalculada) => (isCalculada ? "Calculada" : "Fija") },
    { key: "visible", label: "Visible", align: "center", fit: true },
    // Con otra clave que el dato: donde la celda queda vacía, la tabla escribe el de su clave.
    { key: "limite", label: "Valor límite", align: "right", width: "12rem" },
];
const COLUMNAS_CUENTAS = [
    { key: "concept", label: "Concepto", secondary: "concept_name" },
    { key: "account", label: "Cuenta", secondary: "name" },
    { key: "type_label", label: "Valor que toma", align: "center", nowrap: true, fit: true },
    { key: "column", label: "Columna calculada", width: "35%" },
];
const SIN_COLUMNA = { value: 0, label: "Sin columna" };

export const FormularioFormato = {
    props: propsFormulario,
    data: () => ({ COLUMNAS, COLUMNAS_CUENTAS, claveDe, formatNumber, pestana: "columnas", traidas: [] }),
    computed: {
        formatos() {
            return opcionesCon(this.opciones.formatos ?? [], this.form.formato);
        },
        columnas() {
            return this.opciones.columnas ?? [];
        },
        cuentas() {
            return this.registro?.cuentas ?? this.traidas;
        },
        pestanas() {
            return [
                { key: "columnas", label: "Columnas visibles", count: Object.keys(this.form.limites).length },
                { key: "cuentas", label: "Cuentas con columna", count: `${Object.values(this.form.columnas).filter((columna) => columna > 0).length} de ${this.cuentas.length}`, error: Boolean(this.errores.columnas) },
            ];
        },
        /** Las que puede tener una cuenta. */
        calculadas() {
            return [SIN_COLUMNA, ...this.columnas.filter((columna) => columna.calculated && this.isVisible(columna)).map(({ id, name }) => ({ value: id, label: name }))];
        },
        sinCuentas() {
            return this.registro || this.form.formato ? "Los conceptos de este formato no tienen cuentas activas: agréguelas en Configurar conceptos." : "Escoja primero el formato.";
        },
    },
    methods: {
        isVisible({ id }) {
            return this.form.limites[id] !== undefined;
        },
        /** Las cuentas de una columna que ya no se muestra quedan sin ninguna. */
        cambiarVisible({ id }, isVisible) {
            if (isVisible) {
                this.form.limites[id] = 0;
                return;
            }
            delete this.form.limites[id];
            Object.keys(this.form.columnas).filter((clave) => this.form.columnas[clave] === id).forEach((clave) => { this.form.columnas[clave] = 0; });
        },
        nombreColumna(cuenta) {
            return this.calculadas.find(({ value }) => value === this.form.columnas[claveDe(cuenta)])?.label ?? SIN_COLUMNA.label;
        },
        /** Al crear: las cuentas de los conceptos del formato escogido. */
        async elegirFormato(formato) {
            Object.assign(this.form, { formato, columnas: {} });
            this.traidas = [];
            const respuesta = await LISTA.api.post("cuentas", { formato });
            if (formato !== this.form.formato) {
                return;
            }
            if (!respuesta.status) {
                alert({ title: respuesta.msg, tone: "danger" });
                return;
            }
            this.traidas = respuesta.cuentas;
            this.form.columnas = columnasDe(respuesta.cuentas);
        },
    },
    template: `
        <ui-alert v-if="registro?.anomalias.length" :tone="registro.anomalias.some(({ error }) => error) ? 'danger' : 'warning'" title="Revise:">{{ registro.anomalias.map(({ message }) => message).join(' ') }}</ui-alert>
        <ui-panel v-if="!registro" title="Formato">
            <ui-combobox label="Formato" required placeholder="Seleccione" :options="formatos" :model-value="form.formato" :error="errores.formato" @update:model-value="elegirFormato" />
        </ui-panel>
        <ui-panel>
            <ui-tabs v-model="pestana" label="Partes de la configuración" :tabs="pestanas" lazy>
                <template #panel-columnas>
                    <ui-alert tone="warning" hint>Una columna calculada con valor límite mayor que cero es principal: crea las filas del informe. Las demás solo suman en los comprobantes donde se movió una principal.</ui-alert>
                    <ui-table caption="Columnas del formato" :columns="COLUMNAS" :rows="columnas">
                        <template #cell-visible="{ row }"><ui-switch :model-value="isVisible(row)" :disabled="!editable" :aria-label="'Mostrar la columna ' + row.name" @update:model-value="cambiarVisible(row, $event)" /></template>
                        <template #cell-limite="{ row }">
                            <template v-if="row.calculated && isVisible(row)">
                                <ui-money-input v-if="editable" v-model="form.limites[row.id]" symbol="" :decimals="0" :aria-label="'Valor límite de ' + row.name" />
                                <template v-else>{{ formatNumber(form.limites[row.id]) }}</template>
                            </template>
                        </template>
                    </ui-table>
                </template>
                <template #panel-cuentas>
                    <ui-alert :tone="errores.columnas ? 'danger' : 'warning'">{{ errores.columnas || 'Solo se ofrecen las columnas calculadas visibles.' }}</ui-alert>
                    <ui-table caption="Columna de cada cuenta" :columns="COLUMNAS_CUENTAS" :rows="cuentas" :row-key="claveDe" :empty="sinCuentas">
                        <template #cell-column="{ row }">
                            <ui-select v-if="editable" v-model="form.columnas[claveDe(row)]" size="sm" :aria-label="'Columna de la cuenta ' + row.account" :options="calculadas" />
                            <template v-else>{{ nombreColumna(row) }}</template>
                        </template>
                    </ui-table>
                </template>
            </ui-tabs>
        </ui-panel>`,
};
