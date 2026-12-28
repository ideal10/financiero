/** Step 4: the whole request, to read, with what is good to know before saving. */
import { AvisoMenorValor } from "./menor_valor.js";
import { avisos } from "./requisitos.js";
import { ResumenSolicitud } from "./resumen.js";
import { VigenciasFuturas } from "./vigencias_futuras.js";

export const PasoRevisar = {
    components: { AvisoMenorValor, ResumenSolicitud, VigenciasFuturas },
    props: { formulario: { type: Object, required: true } },
    computed: {
        avisos() {
            return avisos(this.formulario);
        },
    },
    template: `
        <aviso-menor-valor :formulario="formulario" />
        <ui-alert v-for="aviso in avisos" :key="aviso" tone="warning">{{ aviso }}</ui-alert>
        <resumen-solicitud :formulario="formulario" />
        <vigencias-futuras :formulario="formulario" />`,
};
