/**
 * Contabilidad > Herramientas > Estado de comprobantes: its menu and the three
 * under it. The server says which one it is.
 */
import { mountScreen, page } from "../../../stylebook/index.js";

const { menu, titulo, pagos_por_cxp } = page.screen;

const tarjeta = (ruta, name, icon, text = "") => ({ name, icon, text, href: `${page.url}/contabilidad/herramientas/estado-comprobantes/${ruta}` });

const MENUS = {
    menu: [{
        titulo: "Revisiones",
        tarjetas: [
            tarjeta("estructura", "Estructura", "list", "Cómo están hechos los comprobantes y los saldos de las cuentas."),
            tarjeta("comparacion", "Comparación frente a documento origen", "chart", "Los comprobantes frente a los documentos de tesorería y nómina."),
            tarjeta("trazabilidad", "Trazabilidad", "truck", "Las compras de almacén, del radicado a la orden de pago."),
        ],
    }],
    estructura: [
        {
            titulo: "Valores",
            tarjetas: [
                tarjeta("comprobantes-descuadrados", "Comprobantes descuadrados", "warning"),
                tarjeta("comprobantes-descuadrados-centro-costo", "Comprobantes descuadrados por centros de costo", "warning"),
                tarjeta("comprobantes-incompletos", "Comprobantes incompletos", "warning"),
                tarjeta("comprobantes-completos", "Comprobantes completos", "document"),
                tarjeta("comprobantes-negativos", "Comprobantes negativos", "warning"),
            ],
        },
        {
            titulo: "Comprobantes y cuentas",
            tarjetas: [
                tarjeta("comprobantes-sin-contabilizacion", "Comprobantes sin contabilización", "document"),
                tarjeta("comprobantes-sin-cuenta", "Comprobantes sin cuenta contable", "document"),
                tarjeta("comprobantes-sin-utilizar", "Comprobantes sin utilizar", "document"),
                tarjeta("comprobantes-anulados", "Comprobantes anulados", "document"),
                tarjeta("cabeceras-repetidas", "Cabeceras repetidas", "document"),
                tarjeta("cuentas-no-auxiliares", "Cuentas no auxiliares", "book"),
                tarjeta("cuentas-no-existentes", "Cuentas no existentes en el catálogo", "book"),
            ],
        },
        {
            titulo: "Saldos",
            tarjetas: [
                tarjeta("razonabilidad-saldos-finales", "Razonabilidad saldos finales", "calculator"),
                tarjeta("variaciones-relativas", "Variaciones relativas", "chart"),
            ],
        },
    ],
    comparacion: [
        {
            titulo: "Revisión bancos",
            tarjetas: [
                tarjeta("comparar-banco-egreso", "Comparar valor banco - egreso neto", "money"),
                tarjeta("comparar-banco-egreso-nomina", "Comparar valor banco - egreso nómina neto", "money"),
                tarjeta("comparar-recibos-caja", "Comparar recibo de ingreso (recibo de caja) - contabilidad", "receipt"),
                tarjeta("comparar-ingresos-internos", "Comparar ingresos internos - contabilidad", "receipt"),
                tarjeta("comparar-recaudo-por-clasificar", "Comparar recaudo por clasificar - contabilidad", "receipt"),
                tarjeta("comparar-recaudo-transferencias", "Comparar recaudo por transferencias - contabilidad", "receipt"),
                tarjeta("comparar-recaudo-servicios-publicos", "Comparar recaudo servicios públicos - contabilidad", "receipt"),
                tarjeta("comparar-traslados-bancarios", "Comparar traslados bancarios - contabilidad", "money"),
                tarjeta("comparar-recaudo-terceros", "Comparar pagos recaudos terceros - contabilidad", "money"),
                tarjeta("comparar-otros-egresos", "Comparar pagos otros egresos - contabilidad", "money"),
                tarjeta("comparar-retenciones-ica", "Comparar retenciones ICA - contabilidad", "receipt"),
            ],
        },
        {
            titulo: "Revisión otros documentos",
            tarjetas: [
                tarjeta("liquidaciones-sin-recaudo/reporte", "Liquidaciones sin recaudo", "document"),
                tarjeta("comparar-liquidacion-nomina-hasta-2025", "Comparar liquidación de nómina - contabilidad hasta 2025", "users"),
                tarjeta("comparar-liquidacion-nomina-2026", "Comparar liquidación de nómina - contabilidad 2026", "users"),
                tarjeta("comparar-egreso-nomina-2026", "Comparar egreso de nómina - contabilidad 2026", "users"),
                tarjeta("comparar-nomina-egresos-hasta-2025", "Comparar nómina - egresos hasta 2025", "users"),
                tarjeta("comparar-nomina-egresos", "Comparar nómina - egresos 2026", "users"),
                tarjeta("comparar-liquidacion-ingresos", "Comparar ingresos liquidación - recaudo transferencia o ingresos internos", "document"),
                tarjeta("comparar-liquidacion-ingresos-recibos", "Comparar liquidación ingresos - recibos de caja", "document"),
                tarjeta("comparar-obligacion-egresos", "Comparar obligación - egresos", "document"),
                tarjeta("comparar-egresos-obligacion", "Comparar egresos - obligación", "document"),
                tarjeta("comparar-retenciones", pagos_por_cxp
                    ? "Comparar valor CxP contabilidad - CxP tesorería (retenciones)"
                    : "Comparar valor egreso contabilidad - egreso tesorería (retenciones)", "document"),
                tarjeta("comparar-otros-recaudos", "Comparar otros recaudos - contabilidad", "document"),
                tarjeta("comparar-liquidacion-ingresos-internos", "Comparar liquidación ingresos internos - contabilidad", "document"),
                tarjeta("comparar-liquidacion-recaudo-transferencia", "Comparar liquidación recaudo transferencia - contabilidad", "document"),
                tarjeta("reporte-predial-recibo-caja/reporte", "Liquidaciones predial pagas sin recibo de caja", "document"),
            ],
        },
    ],
    trazabilidad: [{
        titulo: "Almacén",
        tarjetas: [
            tarjeta("trazabilidad-radicados", "Trazabilidad documentos radicados stock de almacén", "document"),
            tarjeta("trazabilidad-entradas-almacen", "Trazabilidad entradas almacén", "box"),
        ],
    }],
};

mountScreen({
    setup: () => ({ grupos: MENUS[menu], titulo }),
    template: `
        <app-frame>
            <div class="ui-page">
                <ui-page-title :title="titulo" icon="document" />
                <div class="ui-page__body">
                    <div class="ui-home-panels">
                        <ui-panel plain v-for="{ titulo: grupo, tarjetas } in grupos" :key="grupo" :title="grupo">
                            <div class="ui-modules"><ui-module-card v-for="tarjeta in tarjetas" :key="tarjeta.href" row v-bind="tarjeta" /></div>
                        </ui-panel>
                    </div>
                </div>
            </div>
        </app-frame>`,
});
