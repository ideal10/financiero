/**
 * Contabilidad > Estado de comprobantes > Trazabilidad documentos radicados and
 * entradas almacén (docs/es/contabilidad/trazabilidad-almacen.md): one script
 * for the two, told apart by the report the server gives.
 */
import { mountScreen, page } from "../../../stylebook/index.js";
import { InformePeriodo, PERIODO, leerDireccion, servidor, valor } from "./comun/informe.js";

const { reporte, vacio } = page.screen;

const dato = (key, label) => ({ key, label, align: "center", fit: true });
const fecha = (key, label) => ({ key, label, format: "date", fit: true });

/** The payment orders and the warehouse entries side by side, and their totals, as many times as the report repeats them. */
function lineasRadicado({ payment_orders: ordenes, warehouse_entries: entradas, payment_orders_total, warehouse_entries_total, repetitions }) {
    const pares = Array.from({ length: Math.max(ordenes.length, entradas.length) }, (_, i) => ({
        orden: ordenes[i]?.number, fecha_orden: ordenes[i]?.date, valor_orden: ordenes[i]?.amount,
        entrada: entradas[i]?.number, fecha_entrada: entradas[i]?.date, valor_entrada: entradas[i]?.amount,
    }));
    const total = { orden: "Total", valor_orden: payment_orders_total, entrada: "Total", valor_entrada: warehouse_entries_total };
    return Array.from({ length: repetitions }, () => [...pares, total]).flat();
}

const REPORTES = {
    radicados: {
        nombre: ["radicado", "radicados"],
        columnas: [
            dato("filing_id", "Radicado"), fecha("date", "Fecha"), dato("budget_commitment", "RP"), valor("amount", "Valor RP"),
            dato("orden", "Orden de pago"), fecha("fecha_orden", "Fecha orden"), valor("valor_orden", "Valor orden"),
            dato("entrada", "Entrada almacén"), fecha("fecha_entrada", "Fecha entrada"), valor("valor_entrada", "Valor entrada"),
        ],
        lineas: lineasRadicado,
    },
    entradas: {
        nombre: ["entrada", "entradas"],
        columnas: [
            dato("number", "Entrada"), dato("register_type", "Tipo entrada"), fecha("date", "Fecha"), dato("budget_commitment", "RP"), valor("amount", "Valor entrada"),
            dato("radicado", "Radicado"), dato("cuenta", "Cuenta"), { key: "destino", label: "Destino compra" },
        ],
        lineas: ({ destinations }) => destinations.map(({ filing_id, account, purchase_destination_name }) => ({ radicado: filing_id, cuenta: account, destino: purchase_destination_name })),
    },
};

const { nombre, columnas, lineas } = REPORTES[reporte === "radicados" ? "radicados" : "entradas"];

/** A document is a row with its first line; the others go under it. */
function filaDe(traza) {
    const [primera, ...detalles] = lineas(traza);
    return { ...traza, ...primera, detalles };
}

const urlRadicado = (id) => `${page.url}/contabilidad/procesos/radicar-destino/ver/${encodeURIComponent(id)}`;

const INFORME = {
    api: servidor("TrazabilidadAlmacen"),
    fijos: { reporte },
    columnas, nombre, vacio,
    leer: ({ data }) => ({ lineas: data.map(filaDe) }),
    detalles: (fila) => fila.detalles,
    inicial: "Escoja el periodo y pulse Generar. El número del radicado lo abre en otra pestaña.",
    /** A row can have several filings: each number opens its own. */
    abrir: null,
};

mountScreen({
    components: { InformePeriodo },
    setup: () => ({ INFORME, urlRadicado, filtros: leerDireccion(PERIODO) }),
    template: `
        <informe-periodo v-bind="INFORME" :filtros="filtros">
            <template v-for="celda in ['cell-filing_id', 'cell-radicado', 'detail-radicado']" #[celda]="{ value }"><ui-button v-if="value" variant="link" size="sm" :label="String(value)" :href="urlRadicado(value)" target="_blank" /></template>
        </informe-periodo>`,
});
