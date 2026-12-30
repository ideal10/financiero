/** <partes-rubro :partes :de @quitar="indice => …">: the accounts and CPC a budget line is being split into; `de` is what it was worth, null for a new one. */
import { confirm, formatMoney, sumOf } from "../../../../stylebook/index.js";

const COLUMNAS = [
    { key: "account", label: "Cuenta CCPET" },
    { key: "cpc", label: "CPC" },
    { key: "value", label: "Valor", format: "money", width: "10rem" },
];

export const PartesRubro = {
    props: { partes: { type: Array, required: true }, de: { type: Number, default: null } },
    emits: ["quitar"],
    data: () => ({ COLUMNAS }),
    computed: {
        filas() {
            return this.partes.map((parte, indice) => ({ ...parte, indice }));
        },
        totales() {
            return { cpc: this.de === null ? "Repartido" : `Repartido de ${formatMoney(this.de)}`, value: sumOf(this.partes) };
        },
    },
    methods: {
        async quitar({ indice, account, value }) {
            if (await confirm({ title: `¿Quitar la parte de la cuenta ${account}?`, message: `Tiene un valor de ${formatMoney(value)}.`, tone: "danger", confirmText: "Quitar la parte" })) {
                this.$emit("quitar", indice);
            }
        },
    },
    template: `
        <ui-table :columns="COLUMNAS" :rows="filas" row-key="indice" removable remove-text="Quitar esta parte" :totals="totales" @remove="quitar">
            <template #cell-account="{ row }"><strong>{{ row.account }}</strong><span class="ui-secondary">{{ row.names.account }}</span></template>
            <template #cell-cpc="{ row }">{{ row.cpc || 'No lleva' }}<span v-if="row.cpc" class="ui-secondary">{{ row.names.cpc }}</span></template>
        </ui-table>`,
};
