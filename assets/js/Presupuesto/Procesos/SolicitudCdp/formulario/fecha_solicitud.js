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
        /** "Viernes, 20 de noviembre de 2026": the day of the week is what tells a wrong date. */
        enPalabras() {
            const { request_date: fecha } = this.formulario.datos;
            const texto = fecha ? new Date(`${fecha}T00:00`).toLocaleDateString("es-CO", { weekday: "long", day: "numeric", month: "long", year: "numeric" }) : "";
            return texto && `${texto[0].toUpperCase()}${texto.slice(1)}.`;
        },
        /** Also for the date it opens with, before the user has touched it. */
        isFuera() {
            const { request_date: fecha } = this.formulario.datos;
            return fecha !== "" && ((this.fechas.minima && fecha < this.fechas.minima) || (this.fechas.maxima && fecha > this.fechas.maxima));
        },
    },
    template: `<ui-date-input v-model="formulario.datos.request_date" label="Fecha de la solicitud" required quick :min="fechas.minima" :max="fechas.maxima" :hint="isFuera ? '' : [enPalabras, limites].filter(Boolean).join(' ')" :error="isFuera ? limites : ''" />`,
};
