/** The voucher in the tables of the reports, and how one opens it. */
import { page, toast } from "../../../stylebook/index.js";

/** What identifies the voucher of an entry. */
export const COLUMNAS_COMPROBANTE = [
    { key: "date", label: "Fecha", format: "date", fit: true },
    { key: "voucher_type_name", label: "Tipo comp." },
    { key: "voucher_number", label: "No. comp.", align: "center", fit: true },
    { key: "cost_center", label: "CC", align: "center", fit: true },
];

/** The voucher, in another tab; a type that is not in tipo_comprobante has no category to open it with. */
export function abrirComprobante(categoria, tipo, numero) {
    if (categoria === "") {
        toast.info("El tipo de este comprobante no está en el catálogo: no se puede abrir.");
        return;
    }
    window.open(`${page.url}/contabilidad/procesos/comprobantes/buscar/${[categoria, tipo, numero].map(encodeURIComponent).join("/")}`, "_blank");
}

/** <enlace-comprobante :numero @abrir>: the number of the voucher, for a table where only it opens the voucher, by double click or Enter. */
export const EnlaceComprobante = {
    props: { numero: { type: [String, Number], required: true } },
    emits: ["abrir"],
    template: `<a class="ui-link" role="button" tabindex="0" title="Doble clic para abrir el comprobante" @dblclick="$emit('abrir')" @keydown.enter="$emit('abrir')">{{ numero }}</a>`,
};
