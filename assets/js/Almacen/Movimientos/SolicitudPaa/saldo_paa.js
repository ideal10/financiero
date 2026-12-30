/** <saldo-paa :saldo :valor>: the value of the entry in the year and how much is left to certify, SaldoPaa::toArray(). */
export const SaldoPaa = {
    props: {
        saldo: { type: Object, required: true },
        /** What the request asks to certify, to warn when it is more than what is left. */
        valor: { type: Number, default: 0 },
    },
    computed: {
        cifras() {
            return [
                { label: "Valor en la vigencia", value: this.saldo.current_year, format: "money" },
                { label: "Certificado", value: this.saldo.certified, format: "money" },
                { label: "En otras solicitudes", value: this.saldo.pending, format: "money" },
                { label: "Disponible", value: this.saldo.available, format: "money", strong: true },
            ];
        },
    },
    template: `
        <ui-summary :items="cifras" />
        <ui-alert v-if="valor > saldo.available" tone="danger">El valor a certificar pasa del valor disponible.</ui-alert>`,
};
