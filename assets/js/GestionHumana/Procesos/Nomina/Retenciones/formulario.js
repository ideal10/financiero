/** <formulario-retencion>: las personas de la preliquidación con su retención, en Crear y en Ver. */
import { formatMoney } from "../../../../stylebook/index.js";
import { BotonNorma } from "../../../../Parametrizacion/Nomina/comun/norma.js";
import { mesTexto, sumar } from "../Preliquidacion/preliquidacion.js";
import { esOtroValor, totalRetenido } from "./retencion.js";

const COLUMNAS = [
    { key: "nombre", label: "Persona" },
    { key: "base", label: "Base", format: "money", nowrap: true, fit: true },
    { key: "calculada", label: "Calculada", format: "money", nowrap: true, fit: true },
    { key: "retencion", label: "Retención", format: "money", nowrap: true, width: "11rem" },
    { key: "tipo_pago", label: "Se descuenta de", width: "16rem" },
    { key: "cuenta", label: "Cuenta", align: "center", fit: true },
];
const COLUMNAS_CUENTA = [
    { key: "texto", label: "Concepto", secondary: "detalle" },
    { key: "valor", label: "Valor", align: "right", nowrap: true, fit: true },
    { key: "norma", label: "Norma", align: "center", fit: true },
];

/** <cuenta-retencion v-model="documento">: la cuenta de una persona y lo que se escoge para hacerla. */
const CuentaRetencion = {
    components: { BotonNorma },
    props: { modelValue: { type: String, default: "" }, retencion: { type: Object, required: true }, editable: { type: Boolean, default: false } },
    emits: ["update:modelValue"],
    data: () => ({ COLUMNAS_CUENTA, PROCEDIMIENTOS: [{ value: 1, label: "1: tabla del mes" }, { value: 2, label: "2: porcentaje fijo" }] }),
    computed: {
        fila() {
            return this.retencion.form.filas.find(({ documento }) => documento === this.modelValue) ?? null;
        },
        lineas() {
            return this.fila.pasos.map((paso, indice) => ({ ...paso, id: indice }));
        },
        anio() {
            return this.retencion.form.fecha.slice(0, 4);
        },
        escogido() {
            const { procedimiento, dependientes, vivienda, medicina } = this.fila;
            return [
                { label: "Procedimiento", value: procedimiento },
                { label: "Dependientes", value: dependientes ? "Sí" : "No" },
                { label: "Intereses de vivienda", value: vivienda, format: "money" },
                { label: "Medicina prepagada", value: medicina, format: "money" },
            ];
        },
    },
    methods: {
        valorDe: ({ tipo, valor }) => (tipo === "porcentaje" ? `${valor} %` : formatMoney(valor)),
    },
    template: `
        <ui-modal :model-value="fila !== null" size="lg" :title="fila?.nombre ?? ''" :description="fila?.documento ?? ''" @update:model-value="$emit('update:modelValue', '')">
            <template v-if="fila">
                <ui-form-grid v-if="editable" :columns="2">
                    <ui-segmented v-model="fila.procedimiento" label="Procedimiento" :options="PROCEDIMIENTOS" />
                    <ui-checkbox v-model="fila.dependientes" label="Tiene dependientes" />
                    <ui-money-input v-model="fila.vivienda" label="Intereses de vivienda, al mes" />
                    <ui-money-input v-model="fila.medicina" label="Medicina prepagada, al mes" />
                </ui-form-grid>
                <ui-details v-else :items="escogido" />
                <ui-alert v-if="fila.propuesta" tone="info">Se propone lo que se escogió en la retención {{ fila.propuesta }}. Revise que siga igual.</ui-alert>
                <ui-alert v-if="retencion.rechazo" tone="danger">{{ retencion.rechazo }}</ui-alert>
                <ui-alert v-if="fila.aviso" tone="warning">{{ fila.aviso }}</ui-alert>
                <ui-table caption="Cuenta de la retención" :columns="COLUMNAS_CUENTA" :rows="lineas" :loading="retencion.isCalculando" empty="Se guardó antes de que el sistema conservara la cuenta.">
                    <template #cell-valor="{ row }"><strong v-if="row.resultado">{{ valorDe(row) }}</strong><template v-else>{{ valorDe(row) }}</template></template>
                    <template #cell-norma="{ row }"><boton-norma v-if="row.norma" :norma="retencion.normas[row.norma]" :vigencia="anio" etiqueta="Ver" /></template>
                </ui-table>
            </template>
            <template #footer>
                <span v-if="editable" role="status">{{ retencion.isCalculando ? "Calculando…" : "" }}</span>
                <ui-button label="Cerrar" @click="$emit('update:modelValue', '')" />
            </template>
        </ui-modal>`,
};

export const FormularioRetencion = {
    components: { CuentaRetencion },
    props: {
        /** useRetencion(). */
        retencion: { type: Object, required: true },
        errores: { type: Object, default: () => ({}) },
        editable: { type: Boolean, default: false },
        /** En Ver, la preliquidación ya no se cambia: {numero, descripcion, mes}. */
        guardada: { type: Object, default: null },
    },
    data: () => ({ grupo: "todas", abierta: "", COLUMNAS }),
    created() {
        this.alVolver = () => {
            if (this.editable && document.visibilityState === "visible") {
                this.retencion.actualizar();
            }
        };
        document.addEventListener("visibilitychange", this.alVolver);
    },
    unmounted() {
        document.removeEventListener("visibilitychange", this.alVolver);
    },
    computed: {
        form() {
            return this.retencion.form;
        },
        opciones() {
            return this.retencion.preliquidaciones.map(({ id, mes, descripcion }) => ({ value: id, label: `${id} - ${mesTexto(mes)} - ${descripcion}` }));
        },
        fijos() {
            const { preliquidacion, mes, descripcion } = this.guardada;
            return [
                { label: "Preliquidación", value: preliquidacion },
                { label: "Mes que se paga", value: mesTexto(mes) },
                ...(this.editable ? [] : [{ label: "Fecha", value: this.form.fecha, format: "date" }]),
                { label: "Descripción", value: descripcion, wide: true },
            ];
        },
        /** Quienes tienen retención, calculada o escrita, o una cuenta por revisar. */
        conRetencion() {
            return this.form.filas.filter(({ calculada, retencion, aviso }) => calculada > 0 || Number(retencion) !== 0 || aviso);
        },
        grupos() {
            return [{ value: "todas", label: `Todas (${this.form.filas.length})` }, { value: "retencion", label: `Con retención (${this.conRetencion.length})` }];
        },
        filas() {
            return (this.grupo === "retencion" ? this.conRetencion : this.form.filas).map((fila) => ({ id: fila.documento, fila, ...fila }));
        },
        sinCalculo() {
            return this.form.filas.every(({ calculada }) => calculada === null);
        },
        resumen() {
            const { filas } = this.form;
            return [
                { label: "Personas", value: filas.length },
                { label: "Con retención", value: filas.filter(({ retencion }) => Number(retencion) > 0).length },
                ...(this.sinCalculo ? [] : [{ label: "Calculada", value: sumar(filas, ({ calculada }) => calculada ?? 0), format: "money" }]),
                { label: "Total a retener", value: totalRetenido(filas), format: "money" },
            ];
        },
        totales() {
            return this.filas.length ? { nombre: "Total", calculada: this.sinCalculo ? null : sumar(this.filas, ({ calculada }) => calculada ?? 0), retencion: totalRetenido(this.filas) } : null;
        },
        vacia() {
            if (this.retencion.rechazo) {
                return "No se pudo calcular.";
            }
            return this.form.preliquidacion ? "Nadie tiene pagos con retención." : "Escoja la preliquidación para ver sus personas.";
        },
    },
    methods: {
        esOtroValor, formatMoney,
        pagos: ({ variables }) => variables.map(({ codigo, nombre }) => ({ value: codigo, label: `${codigo} - ${nombre}` })),
        nombrePago: ({ tipo_pago: codigo, variables }) => (codigo ? `${codigo} - ${variables.find((una) => una.codigo === codigo)?.nombre ?? ""}` : ""),
    },
    template: `
        <ui-panel title="Datos">
            <ui-details v-if="guardada" :items="fijos" />
            <ui-form-grid v-if="editable">
                <ui-combobox v-if="!guardada" v-model="form.preliquidacion" class="ui-span-2" label="Preliquidación" required placeholder="Escoja una sin retención" :options="opciones" :error="errores.preliquidacion" />
                <ui-date-input v-model="form.fecha" label="Fecha" required :error="errores.fecha" />
            </ui-form-grid>
        </ui-panel>
        <ui-panel title="Personas" description="La cuenta de cada una dice de dónde sale el valor. Ahí se escogen el procedimiento y las deducciones.">
            <ui-details v-if="form.filas.length" :items="resumen" />
            <ui-alert v-if="retencion.rechazo" tone="danger" title="No se pudo calcular">{{ retencion.rechazo }}</ui-alert>
            <ui-alert v-if="errores.filas" tone="danger">{{ errores.filas }}</ui-alert>
            <ui-segmented v-if="form.filas.length" v-model="grupo" :options="grupos" aria-label="Qué personas ver" />
            <ui-table caption="Personas con su retención" :columns="COLUMNAS" :rows="filas" :totals="totales" :loading="retencion.isCalculando && !form.filas.length" :empty="vacia">
                <template #cell-nombre="{ row }">
                    {{ row.nombre }}<span class="ui-secondary">{{ row.documento }}<template v-if="row.recibido !== null"> · Recibe {{ formatMoney(row.recibido) }}</template></span>
                    <ui-badge v-if="row.aviso" tone="warning" label="Revise su cuenta" />
                    <ui-badge v-if="row.propuesta" tone="info" :label="'Con lo escogido en la retención ' + row.propuesta" />
                </template>
                <template #cell-retencion="{ row }">
                    <ui-money-input v-if="editable" v-model="row.fila.retencion" :aria-label="'Retención de ' + row.nombre" />
                    <template v-else>{{ formatMoney(row.retencion) }}</template>
                    <ui-button v-if="editable && esOtroValor(row)" size="sm" variant="ghost" label="Usar la calculada" @click="row.fila.retencion = row.calculada" />
                    <span v-else-if="esOtroValor(row)" class="ui-secondary">Se escribió otro valor</span>
                </template>
                <template #cell-tipo_pago="{ row }">
                    <ui-select v-if="editable && row.variables.length > 1" v-model="row.fila.tipo_pago" :options="pagos(row)" :aria-label="'De qué pago se le descuenta a ' + row.nombre" />
                    <template v-else>{{ nombrePago(row) }}</template>
                </template>
                <template #cell-cuenta="{ row }"><ui-button size="sm" label="Ver" :aria-label="'Ver la cuenta de ' + row.nombre" @click="abierta = row.documento" /></template>
            </ui-table>
        </ui-panel>
        <cuenta-retencion v-model="abierta" :retencion="retencion" :editable="editable" />`,
};
