/** Step 4: the whole request, to read, with what is good to know before saving. */
import { AvisosPorAceptar } from "./por_aceptar.js";
import { avisos } from "./requisitos.js";
import { ResumenSolicitud } from "./resumen.js";
import { VigenciasFuturas } from "./vigencias_futuras.js";

export const PasoRevisar = {
    components: { AvisosPorAceptar, ResumenSolicitud, VigenciasFuturas },
    props: { formulario: { type: Object, required: true } },
    computed: {
        avisos() {
            return avisos(this.formulario);
        },
    },
    template: `
        <avisos-por-aceptar :formulario="formulario" />
        <ui-alert v-for="aviso in avisos" :key="aviso" tone="warning">{{ aviso }}</ui-alert>
        <resumen-solicitud :formulario="formulario" />
        <vigencias-futuras :formulario="formulario" />`,
};
