/** <enlace-contrato :rp>: the contract of the RP, with where it is seen: its record and the SECOP, each in another tab. */
import { server } from "../../../stylebook/index.js";

const contratos = server("presupuesto/procesos/registro-contrato");

export const EnlaceContrato = {
    props: { rp: { type: Object, required: true } },
    computed: {
        registro() {
            return this.rp.id_registro_contrato ? contratos.urlOf(`editar/${this.rp.id_registro_contrato}`) : "";
        },
        /** Only a web address becomes a link: it was typed by hand in the contract. */
        secop() {
            const url = this.rp.secop_url.trim();
            return /^https?:\/\//i.test(url) ? url : "";
        },
    },
    template: `
        <a v-if="registro" class="ui-link" :href="registro" target="_blank" rel="noopener" title="Abrir el registro del contrato en otra pestaña">{{ rp.contrato || 'Ver contrato' }}</a>
        <template v-else>{{ rp.contrato || '—' }}</template>
        <template v-if="secop"> · <a class="ui-link" :href="secop" target="_blank" rel="noopener" title="Abrir el contrato en el SECOP, en otra pestaña">SECOP</a></template>`,
};
