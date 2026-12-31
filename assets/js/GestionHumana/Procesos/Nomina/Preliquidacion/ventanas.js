/** Las ventanas de una preliquidación: agregar pagos y escoger los aportes de uno. */
import { formatDate, matchesWords } from "../../../../stylebook/index.js";
import { APORTES, SUELDO, mesTexto } from "./preliquidacion.js";

const COLUMNAS = [
    { key: "name", label: "Persona", secondary: "documento" },
    { key: "cargo", label: "Cargo" },
    { key: "salario", label: "Salario", format: "money", nowrap: true, fit: true },
    { key: "dias", label: "Días", align: "center", fit: true },
];

export const VentanaAgregar = {
    props: { modelValue: { type: Boolean, required: true }, preliquidacion: { type: Object, required: true } },
    emits: ["update:modelValue"],
    data: () => ({ variables: [], texto: "", grupo: "trabajaron", marcados: [], COLUMNAS }),
    computed: {
        encontrados() {
            return this.preliquidacion.contratos.filter(({ code, name, documento, cargo }) => matchesWords(`${code} ${name} ${documento} ${cargo}`, this.texto));
        },
        grupos() {
            const trabajaron = this.encontrados.filter(({ dias }) => dias > 0).length;
            return [{ value: "trabajaron", label: `Trabajaron en ${mesTexto(this.preliquidacion.form.mes).toLowerCase()} (${trabajaron})` }, { value: "otros", label: `Los demás (${this.encontrados.length - trabajaron})` }];
        },
        filas() {
            return this.encontrados.filter(({ dias }) => (dias > 0) === (this.grupo === "trabajaron"));
        },
        opciones() {
            return this.preliquidacion.variables.map(({ code, name }) => ({ value: code, label: code === SUELDO ? `${code} - ${name} y auxilios` : `${code} - ${name}` }));
        },
        resumen() {
            const fuera = this.marcados.filter((code) => !this.filas.some((fila) => fila.code === code)).length;
            return this.marcados.length ? `${this.marcados.length} ${this.marcados.length === 1 ? "contrato marcado" : "contratos marcados"}${fuera ? ` (${fuera} fuera de esta lista)` : ""}` : "Ningún contrato marcado";
        },
    },
    watch: {
        modelValue(isAbierta) {
            if (isAbierta) {
                Object.assign(this, { variables: this.preliquidacion.form.sueldos.length ? [] : [SUELDO], texto: "", grupo: "trabajaron", marcados: [] });
            }
        },
        /** Los que ya tienen todo lo escogido no quedan marcados. */
        variables() {
            this.marcados = this.marcados.filter((code) => !this.estaCompleto({ code }));
        },
    },
    methods: {
        formatDate,
        estaCompleto({ code }) {
            return this.variables.length > 0 && this.variables.every((variable) => this.preliquidacion.estaAgregado(variable, code));
        },
        marcar({ code }) {
            this.marcados = this.marcados.includes(code) ? this.marcados.filter((otro) => otro !== code) : [...this.marcados, code];
        },
        agregar() {
            this.preliquidacion.agregar(this.variables, this.preliquidacion.contratos.filter(({ code }) => this.marcados.includes(code)));
            this.$emit("update:modelValue", false);
        },
    },
    template: `
        <ui-modal :model-value="modelValue" size="xl" title="Agregar pagos" @update:model-value="$emit('update:modelValue', $event)">
            <ui-form-grid :columns="2">
                <ui-combobox v-model="variables" multiple label="Qué se paga" required placeholder="Escoja uno o varios" :options="opciones" />
                <ui-input v-model="texto" type="search" icon="search" autocomplete="off" label="A quién" placeholder="Nombre, documento, cargo o contrato" />
                <ui-segmented v-model="grupo" class="ui-span-full" :options="grupos" aria-label="Qué contratos ver" />
            </ui-form-grid>
            <ui-table selectable clickable max-height="45vh" row-key="code" caption="Contratos" :columns="COLUMNAS" :rows="filas" :loading="preliquidacion.isLeyendoContratos" :selected="marcados" :row-disabled="estaCompleto" :empty="preliquidacion.rechazo?.msg ?? 'Ningún contrato coincide.'" @select="marcados = $event" @row-click="marcar">
                <template #cell-name="{ row }">
                    {{ row.name }}<span class="ui-secondary">{{ row.documento }} · Contrato {{ row.code }}</span>
                    <span v-if="row.retiro" class="ui-secondary">Se retiró el {{ formatDate(row.retiro) }}</span>
                    <ui-badge v-if="estaCompleto(row)" tone="info" label="Ya está agregado" />
                </template>
            </ui-table>
            <template #footer>
                <span role="status">{{ resumen }}</span>
                <ui-button v-if="marcados.length" label="Desmarcar" @click="marcados = []" />
                <ui-button variant="primary" icon="add" label="Agregar" :disabled="!marcados.length || !variables.length" @click="agregar" />
            </template>
        </ui-modal>`,
};

/** <ventana-aportes v-model="fila" :filas :editable>: para qué aportes cuenta un pago. `filas`, las del mismo pago. */
export const VentanaAportes = {
    props: { modelValue: { type: Object, default: null }, filas: { type: Array, default: () => [] }, pago: { type: String, default: "" }, editable: { type: Boolean, default: false } },
    emits: ["update:modelValue"],
    data: () => ({ activos: [], APORTES }),
    watch: {
        modelValue(fila) {
            if (fila) {
                this.activos = [...fila.aportes ?? []];
            }
        },
    },
    methods: {
        aplicar(filas) {
            // En el orden de siempre, para que marcar y desmarcar uno no cuente como cambio.
            const activos = APORTES.filter(({ value }) => this.activos.includes(value)).map(({ value }) => value);
            filas.forEach((fila) => { fila.aportes = [...activos]; });
            this.$emit("update:modelValue", null);
        },
    },
    template: `
        <ui-modal :model-value="modelValue !== null" title="Aportes que se calculan con este pago" :description="modelValue ? pago + ' de ' + modelValue.nombre : ''" @update:model-value="$emit('update:modelValue', null)">
            <ui-form-grid :columns="2">
                <ui-checkbox v-for="{ value, label } in APORTES" :key="value" v-model="activos" :value="value" :label="label" :disabled="!editable" />
            </ui-form-grid>
            <template #footer>
                <ui-button :label="editable ? 'Cancelar' : 'Cerrar'" @click="$emit('update:modelValue', null)" />
                <ui-button v-if="editable && filas.length > 1" :label="'Aplicar a los ' + filas.length + ' de ' + pago" @click="aplicar(filas)" />
                <ui-button v-if="editable" variant="primary" label="Aplicar" @click="aplicar([modelValue])" />
            </template>
        </ui-modal>`,
};
