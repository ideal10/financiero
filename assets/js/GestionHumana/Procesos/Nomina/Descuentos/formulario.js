/** Las partes de un descuento: de qué es y sus cuotas. Al crear se escribe todo; después, lo que no está en una nómina. */
import { formatDate, formatMoney } from "../../../../stylebook/index.js";
import { BotonNorma } from "../../../../Parametrizacion/Nomina/comun/norma.js";
import { CampoOpcion, opcionesDe, textoEscogido } from "../../../../Parametrizacion/Nomina/comun/opciones.js";
import { MAX_CUOTAS, MODOS, mesTexto } from "./descuento.js";

const props = {
    /** useDescuento(). */
    descuento: { type: Object, required: true },
    errores: { type: Object, default: () => ({}) },
    editable: { type: Boolean, default: false },
    /** Al crear se escoge el contrato, la variable y cuántas cuotas. */
    nuevo: { type: Boolean, default: false },
};

const COLUMNAS_CONTRATO = [
    { key: "code", label: "Contrato", align: "center", fit: true },
    { key: "name", label: "Persona", secondary: "documento" },
    { key: "retiro", label: "Retiro", format: (retiro) => (retiro ? formatDate(retiro) : ""), align: "center", fit: true },
];

export const PanelDescuento = {
    components: { CampoOpcion },
    props,
    data: () => ({ COLUMNAS_CONTRATO, MAX_CUOTAS, MODOS }),
    computed: {
        fijos() {
            const { form, variables } = this.descuento;
            return [
                { label: "Modo de pago", value: MODOS.find(({ value }) => value === form.modo)?.label },
                { label: "Variable de descuento", value: textoEscogido(variables, form.variable), wide: true },
                ...(this.editable ? [] : [
                    { label: "Fecha", value: form.fecha, format: "date" },
                    { label: "Valor", value: form.valor, format: "money" },
                    { label: "Descripción", value: form.descripcion, wide: true },
                ]),
            ];
        },
        /** Sin cuotas por pagar, el valor ya no cambia. */
        valorFijo() {
            return !this.nuevo && !this.descuento.form.cuotas.some(({ estado }) => estado === "pendiente");
        },
    },
    methods: {
        cambiar(campo, valor) {
            this.descuento.form[campo] = valor;
            if (this.nuevo) {
                this.descuento.generar();
            } else {
                this.descuento.repartir();
            }
        },
    },
    template: `
        <ui-panel title="Descuento">
            <ui-details v-if="!nuevo" :items="fijos" />
            <ui-form-grid v-if="editable">
                <template v-if="nuevo">
                    <ui-lookup v-model="descuento.form.contrato" class="ui-span-2" label="Contrato laboral" required title="Elegir el contrato" placeholder="Clic para buscar a la persona" search-placeholder="Nombre, documento o número del contrato" :columns="COLUMNAS_CONTRATO" :items="descuento.opciones.contratos" :error="errores.contrato" />
                    <ui-date-input v-model="descuento.form.fecha" label="Fecha" required :error="errores.fecha" />
                    <ui-segmented class="ui-span-full" label="Modo de pago" :model-value="descuento.form.modo" :options="MODOS" @update:model-value="descuento.escogerModo" />
                    <campo-opcion class="ui-span-full" label="Variable de descuento" required :model-value="descuento.form.variable" :lista="descuento.variables" :error="errores.variable || errores.modo" @update:model-value="descuento.escogerVariable" />
                </template>
                <ui-textarea v-model="descuento.form.descripcion" class="ui-span-full" label="Descripción" required maxlength="250" :error="errores.descripcion" />
                <ui-money-input :model-value="descuento.form.valor" label="Valor" required :disabled="valorFijo" :hint="nuevo || valorFijo ? '' : 'Lo que cambie se reparte entre las cuotas pendientes.'" :error="errores.valor" @update:model-value="cambiar('valor', $event)" />
                <template v-if="nuevo">
                    <ui-input :model-value="descuento.form.numero" type="number" min="1" :max="MAX_CUOTAS" label="Cuotas" required :error="errores.numero" @update:model-value="cambiar('numero', $event)" />
                    <ui-input :model-value="descuento.form.primera" type="month" label="Mes de la primera cuota" required @update:model-value="cambiar('primera', $event)" />
                </template>
                <ui-date-input v-else v-model="descuento.form.fecha" label="Fecha" required :error="errores.fecha" />
            </ui-form-grid>
        </ui-panel>`,
};

const ESTADOS_CUOTA = { pagada: { label: "Pagada", tone: "success" }, en_nomina: { label: "En nómina", tone: "info" }, pendiente: { label: "Pendiente", tone: "warning" } };

export const PanelCuotas = {
    components: { BotonNorma },
    props,
    computed: {
        columnas() {
            return [
                { key: "cuota", label: "Cuota", align: "center", fit: true },
                { key: "mes", label: "Mes", fit: true },
                { key: "valor", label: "Valor", format: "money", nowrap: true, fit: true },
                { key: "tipo_pago", label: "Se descuenta de" },
                { key: "cupo", label: "Cupo del mes", align: "right", nowrap: true, fit: true },
                ...(this.nuevo ? [] : [{ key: "estado", label: "Estado", align: "center", fit: true }]),
            ];
        },
        cuotas() {
            return this.descuento.form.cuotas;
        },
        ultima() {
            return this.cuotas.findLast(({ estado }) => estado === "pendiente");
        },
        /** Lo que hay que saber del límite, según de qué es el descuento. */
        aviso() {
            const { clase, cupos, form } = this.descuento;
            if (!cupos.length || form.modo !== "CSF") {
                return "";
            }
            return {
                L: "Es una libranza: la persona debe recibir al menos la mitad de su neto. El cupo es esa mitad menos sus otros descuentos del mes.",
                E: `El valor del embargo lo ordena el juez. Como guía, la norma permite hasta ${formatMoney(cupos[0].embargo.alimentos)} por alimentos o deudas con cooperativas, y hasta ${formatMoney(cupos[0].embargo.demas)} por otras deudas.`,
                "": "No se revisa el límite: la variable no dice si es una libranza. Complete su clase en Parametrización > Nómina > Variables de descuentos.",
            }[clase] ?? "";
        },
    },
    methods: {
        formatMoney, mesTexto, textoEscogido,
        esEditable({ estado }) {
            return this.editable && estado === "pendiente";
        },
        opcionesPago({ tipo_pago }) {
            return opcionesDe(this.descuento.opciones.pagos, tipo_pago);
        },
        cambiarValor(cuota, valor) {
            cuota.valor = valor;
            this.descuento.cuadrar();
        },
        estadoDe: ({ estado }) => ESTADOS_CUOTA[estado],
        /** Dónde está la cuota. */
        documentosDe: ({ liquidacion, aprobacion, egreso, cuenta }) => [
            aprobacion ? `Nómina aprobada ${aprobacion}` : liquidacion && `Liquidación ${liquidacion}`, egreso && `Egreso ${egreso}`, cuenta && `Cuenta ${cuenta}`,
        ].filter(Boolean),
    },
    template: `
        <ui-panel title="Cuotas">
            <template #actions><boton-norma v-for="(norma, clave) in descuento.opciones.normas" :key="clave" :norma="norma" etiqueta="Límites" /></template>
            <ui-alert v-if="aviso" tone="warning" :hint="descuento.clase !== ''">{{ aviso }}</ui-alert>
            <ui-alert v-if="errores.cuotas" tone="danger">{{ errores.cuotas }}</ui-alert>
            <ui-table caption="Cuotas del descuento" :columns="columnas" :rows="cuotas" bare :empty="nuevo ? 'Escriba el valor y el número de cuotas.' : 'Este descuento no tiene cuotas guardadas.'">
                <template #cell-mes="{ row }">
                    <ui-input v-if="esEditable(row)" v-model="row.mes" type="month" :aria-label="'Mes de la cuota ' + row.cuota" />
                    <template v-else>{{ mesTexto(row.mes) }}</template>
                </template>
                <template #cell-valor="{ row }">
                    <ui-money-input v-if="esEditable(row) && row !== ultima" :model-value="row.valor" :aria-label="'Valor de la cuota ' + row.cuota" @update:model-value="cambiarValor(row, $event)" />
                    <template v-else>{{ formatMoney(row.valor) }}</template>
                </template>
                <template #cell-tipo_pago="{ row }">
                    <ui-select v-if="esEditable(row)" v-model="row.tipo_pago" :options="opcionesPago(row)" :aria-label="'De qué se descuenta la cuota ' + row.cuota" />
                    <template v-else>{{ textoEscogido(descuento.opciones.pagos, row.tipo_pago) }}</template>
                </template>
                <template #cell-cupo="{ row }">
                    <template v-if="descuento.cupoDe(row)">
                        <ui-status v-if="descuento.noCabe(row)" tone="danger" :label="formatMoney(descuento.cupoDe(row).disponible)" />
                        <template v-else>{{ formatMoney(descuento.cupoDe(row).disponible) }}</template>
                        <span class="ui-secondary">Neto {{ formatMoney(descuento.cupoDe(row).neto) }}</span>
                        <span class="ui-secondary">Otros descuentos {{ formatMoney(descuento.cupoDe(row).otros) }}</span>
                    </template>
                </template>
                <template #cell-estado="{ row }">
                    <ui-status :tone="estadoDe(row).tone" :label="estadoDe(row).label" />
                    <span v-for="documento in documentosDe(row)" :key="documento" class="ui-secondary">{{ documento }}</span>
                </template>
            </ui-table>
        </ui-panel>`,
};
