/** <fecha-solicitud :formulario>: the date of the request, with the days the server admits. */
import { dateRange } from "../../../../stylebook/index.js";

export const FechaSolicitud = {
    props: { formulario: { type: Object, required: true } },
    computed: {
        fechas() {
            return this.formulario.fechas;
        },
        limites() {
            const { minima, maxima } = this.fechas;
            if (minima && maxima && minima > maxima) {
                return "Ninguna fecha cabe entre la solicitud anterior y la siguiente.";
            }
            return minima || maxima ? `Se admite ${dateRange(minima, maxima)}.` : "";
        },
        /** Also for the date it opens with, before the user has touched it. */
        isFuera() {
            const { request_date: fecha } = this.formulario.datos;
            return fecha !== "" && ((this.fechas.minima && fecha < this.fechas.minima) || (this.fechas.maxima && fecha > this.fechas.maxima));
        },
    },
    template: `<ui-date-input v-model="formulario.datos.request_date" label="Fecha de la solicitud" required quick :min="fechas.minima" :max="fechas.maxima" :hint="isFuera ? '' : limites" :error="isFuera ? limites : ''" />`,
};
