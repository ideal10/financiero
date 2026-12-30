/** <tabla-rubros :formulario editable @abrir="indice => …">: the budget lines; a double click opens one. */
import { confirm, formatMoney } from "../../../../stylebook/index.js";
import { esDeInversion, estaIncompleta, restanteDelCertificado } from "./linea.js";

/** Under this width, in pixels, the expense validity and the payment method go under the account instead of in their columns. */
const ANCHO_COMPLETO = 900;

const columnas = (editable, isAncha) => [
    { key: "account", label: "Rubro", width: isAncha && editable ? "30%" : "36%" },
    { key: "source", label: "Fuente" },
    { key: "budget_section", label: "Dependencia" },
    ...(isAncha ? [
        { key: "expense_validity", label: "Vig. del gasto" },
        { key: "payment_method", label: "Medio", align: "center", fit: true },
    ] : []),
    { key: "cpc", label: "CPC" },
    { key: "value", label: "Valor", format: "money", width: "10rem" },
];

export const TablaRubros = {
    props: { formulario: { type: Object, required: true }, editable: { type: Boolean, default: false } },
    emits: ["abrir"],
    data: () => ({ isAncha: true }),
    mounted() {
        this.observador = new ResizeObserver(([{ contentRect }]) => { this.isAncha = contentRect.width >= ANCHO_COMPLETO; });
        this.observador.observe(this.$el);
    },
    beforeUnmount() {
        this.observador.disconnect();
    },
    computed: {
        columnas() {
            return columnas(this.editable, this.isAncha);
        },
        filas() {
            return this.formulario.lineas.map((linea, indice) => ({ ...linea, indice, detalle: this.detalle(linea), isPasada: this.editable && this.pasaDelCertificado(linea) }));
        },
    },
    methods: {
        estaIncompleta,
        /** What identifies the line, under its account. */
        detalle(linea) {
            const certificado = this.formulario.certificadoDe(linea);
            return [
                ...(this.isAncha ? [] : [`Vigencia del gasto: ${linea.names.expenseValidity || linea.expense_validity} · ${linea.payment_method}`]),
                ...(esDeInversion(linea) ? [
                    `Proyecto ${linea.project} - ${linea.names.project}`,
                    `Indicador ${linea.program} - ${linea.names.program}${linea.goal ? ` · Meta ${linea.goal}` : ""}`,
                    `Detalle sectorial ${linea.sectoral_detail} · Sectorial de gasto ${linea.sectoral_expense} · Política pública ${linea.public_policy}`,
                ] : []),
                ...(certificado ? [`Certificado de proyecto ${certificado.number}`] : []),
            ];
        },
        pasaDelCertificado(linea) {
            return linea.value > restanteDelCertificado(linea, this.formulario.lineas.filter((otra) => otra !== linea), this.formulario.certificados);
        },
        tono(linea) {
            return this.editable && (estaIncompleta(linea) || linea.isPasada) ? "danger" : "";
        },
        cambiarValor(indice, valor) {
            this.formulario.lineas[indice].value = valor;
        },
        /** Asks only when there is a value to lose. */
        async quitar({ indice, account, value }) {
            const linea = this.formulario.lineas[indice];
            if (!value || await confirm({ title: account ? `¿Quitar el rubro ${account}?` : "¿Quitar este rubro?", message: `Tiene un valor de ${formatMoney(value)}.`, tone: "danger", confirmText: "Quitar el rubro" })) {
                this.formulario.lineas.splice(this.formulario.lineas.indexOf(linea), 1);
            }
        },
    },
    template: `
        <ui-table :columns="columnas" :rows="filas" row-key="indice" :openable="editable" :removable="editable" remove-text="Quitar el rubro" open-text="Doble clic para completar o cambiar el rubro" :row-tone="tono"
            :totals="{ cpc: 'Total', value: formulario.total }" @open="$emit('abrir', $event.indice)" @remove="quitar">
            <template #cell-account="{ row }">
                <ui-badge v-if="estaIncompleta(row)" tone="danger" label="Falta la cuenta CCPET" />
                <template v-else><strong>{{ row.account }}</strong><span class="ui-secondary">{{ row.names.account }}</span></template>
                <span v-for="texto in row.detalle" :key="texto" class="ui-secondary">{{ texto }}</span>
            </template>
            <template #cell-source="{ row }">{{ row.source }}<span class="ui-secondary">{{ row.names.source }}</span></template>
            <template #cell-budget_section="{ row }">{{ row.budget_section }}<span class="ui-secondary">{{ row.names.budgetSection }}</span></template>
            <template #cell-expense_validity="{ row }">{{ row.names.expenseValidity || row.expense_validity }}</template>
            <template #cell-cpc="{ row }">{{ row.cpc || (estaIncompleta(row) ? '—' : 'No lleva') }}<span v-if="row.cpc" class="ui-secondary">{{ row.names.cpc }}</span></template>
            <template v-if="editable" #cell-value="{ row }">
                <ui-money-input :model-value="row.value" :aria-label="'Valor del rubro ' + row.account" :error="row.isPasada ? 'Supera lo que queda del certificado' : ''" @update:model-value="cambiarValor(row.indice, $event)" />
            </template>
        </ui-table>`,
};
