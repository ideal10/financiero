/** Lo común de las tres pantallas de Aprobar liquidación (docs/es/gestion-humana/aprobar-nomina.md). */
import { server } from "../../../../stylebook/index.js";
import { sumar } from "../Preliquidacion/preliquidacion.js";

export const api = server("gestion-humana/procesos/nomina/aprobar");

export const ESTADOS = {
    pendiente: { label: "Pendiente de egreso", tone: "warning" },
    pagada: { label: "Pagada", tone: "success" },
    anulada: { label: "Anulada", tone: "danger" },
};

const VALOR = { format: "money", nowrap: true, fit: true };

/** <afectacion-contable :lineas>: el comprobante, con el saldo de cada cuenta. */
export const AfectacionContable = {
    props: { lineas: { type: Array, required: true }, loading: Boolean, vacia: { type: String, default: "No tiene comprobante." } },
    data: () => ({
        COLUMNAS: [
            { key: "cuenta", label: "Cuenta", nowrap: true, fit: true },
            { key: "nombre", label: "Nombre" },
            { key: "debito", label: "Débito", ...VALOR },
            { key: "credito", label: "Crédito", ...VALOR },
        ],
    }),
    computed: {
        filas() {
            return this.lineas.map((linea) => ({ id: linea.cuenta, ...linea }));
        },
        totales() {
            return this.lineas.length ? { cuenta: "Total", debito: sumar(this.lineas, ({ debito }) => debito), credito: sumar(this.lineas, ({ credito }) => credito) } : null;
        },
    },
    template: `<ui-table caption="Afectación contable" :columns="COLUMNAS" :rows="filas" :totals="totales" :loading="loading" :empty="vacia" />`,
};
