/** <panel-ejecucion :contrato>: registros, RP, lo acumulado en el tiempo y los ítems. */
import { round2 } from "../../../stylebook/index.js";
import { pesos, pesosCortos, porciento } from "../../comun/contratos.js";
import { GraficaLineas } from "../../comun/graficas.js";

/** Lo que va sumando una clase de hechos, un punto por día. */
function acumular(hechos, comienzo) {
    const dias = new Map();
    let suma = 0;
    hechos.filter(({ etapa, titulo }) => etapa === "pagos" && titulo.startsWith(comienzo)).forEach(({ fecha, valor }) => {
        suma = round2(suma + valor);
        dias.set(fecha, suma);
    });
    return [...dias].map(([fecha, valor]) => ({ fecha, valor }));
}

const dinero = (key, label) => ({ key, label, format: "money" });

export const PanelEjecucion = {
    components: { GraficaLineas },
    props: { contrato: { type: Object, required: true } },
    setup: () => ({
        pesos, pesosCortos, porciento,
        REGISTROS: [
            { key: "codigo", label: "Registro", align: "center", fit: true }, { key: "cdp", label: "CDP", align: "center", fit: true }, { key: "fecha", label: "Fecha", format: "date", align: "center", fit: true },
            { key: "inicio", label: "Inicio", format: "date", align: "center", fit: true }, { key: "terminacion", label: "Terminación", format: "date", align: "center", fit: true }, { key: "plazo", label: "Plazo" }, dinero("valor", "Valor"),
        ],
        RPS: [{ key: "numero", label: "RP", align: "center", fit: true }, { key: "cdp", label: "CDP", align: "center", fit: true }, { key: "fecha", label: "Fecha", format: "date", align: "center", fit: true }, dinero("compromiso", "Comprometido"), dinero("obligacion", "Ejecutado"), dinero("pago", "Pagado"), { key: "porcentaje", label: "Ejecutado", align: "right", fit: true, format: porciento }],
        ITEMS: [{ key: "descripcion", label: "Descripción" }, { key: "unidad", label: "Unidad", align: "center", fit: true }, { key: "cantidad", label: "Cantidad", format: "number" }, dinero("unitario", "Valor unitario"), dinero("total", "Valor total")],
    }),
    computed: {
        series() {
            return [{ nombre: "Ejecutado", puntos: acumular(this.contrato.hechos, "Obligación") }, { nombre: "Pagado", puntos: acumular(this.contrato.hechos, "Egreso") }].filter(({ puntos }) => puntos.length);
        },
        items() {
            return this.contrato.items.map((item, id) => ({ ...item, id }));
        },
    },
    template: `
        <div class="ui-page__column">
            <grafica-lineas titulo="Ejecutado y pagado en el tiempo" :descripcion="'Acumulado, de un valor total de ' + pesos(contrato.total)" :series="series" :formato="pesos" :corto="pesosCortos" :tope="contrato.total" />
            <ui-panel title="Registros" :count="contrato.registros.length" description="El del contrato y los de sus adiciones">
                <ui-table :columns="REGISTROS" :rows="contrato.registros"><template #cell-codigo="{ row, value }"><a v-if="row.enlace" class="ui-link" :href="row.enlace.url" target="_blank">{{ value }}</a><template v-else>{{ value }}</template></template></ui-table>
            </ui-panel>
            <ui-panel title="Registros presupuestales" :count="contrato.rps.length"><ui-table row-key="numero" :columns="RPS" :rows="contrato.rps" max-height="24rem" empty="Todavía no tiene RP." :totals="contrato.rps.length > 1 ? { compromiso: contrato.compromiso, obligacion: contrato.obligacion, pago: contrato.pago } : null" /></ui-panel>
            <ui-panel v-if="items.length" title="Bienes y servicios" :count="items.length"><ui-table :columns="ITEMS" :rows="items" max-height="24rem" /></ui-panel>
        </div>`,
};
