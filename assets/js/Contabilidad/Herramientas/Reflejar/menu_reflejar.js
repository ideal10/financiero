/** Contabilidad > Herramientas > Reflejar documentos: the screens that post again the voucher of a document. */
import { enlace, montarMenu } from "../../Reportes/comun/menu_reportes.js";

const HERRAMIENTAS = "contabilidad/herramientas";

montarMenu("Reflejar Documentos", [
    {
        titulo: "Tesorería: recaudo",
        reportes: [
            enlace(`${HERRAMIENTAS}/reflejar/recibo-caja/ver`, "Recibos de caja", "receipt"),
            enlace(`${HERRAMIENTAS}/liquidacion-transferencia/buscar`, "Liquidar recaudo transferencia", "document"),
            enlace(`${HERRAMIENTAS}/comprobante-transferencia/buscar`, "Recaudo transferencia", "receipt"),
            enlace("cont-recaudos-reflejar.php", "Liquidación otros tributos", "document"),
            enlace(`${HERRAMIENTAS}/liquidacion-ingresos-internos/buscar`, "Liquidación ingresos internos", "document"),
            enlace(`${HERRAMIENTAS}/comprobante-ingresos-internos/buscar`, "Recaudo ingresos internos", "receipt"),
            enlace("cont-recaudotransferenciasgr-reflejar.php", "Recaudo transferencia SGR", "receipt"),
        ],
    },
    {
        titulo: "Tesorería: pago e impuestos",
        reportes: [
            enlace(`${HERRAMIENTAS}/pago-recaudo-terceros/buscar`, "Pago recaudo a terceros", "money"),
            enlace("cont-pagotercerosvigant-reflejar.php", "Egresos no presupuestal", "money"),
            enlace("cont-industriaver-reflejar.php", "Liquidación industria y comercio", "document"),
            enlace("cont-abono-reflejar.php", "Abonos de predial", "receipt"),
        ],
    },
    {
        titulo: "Almacén e inventario",
        reportes: [
            enlace("cont-entradacompra-reflejar.php", "Entradas por compra", "truck"),
            enlace("cont-entradaDonacion-reflejar.php", "Entradas por donación", "truck"),
            enlace("cont-ordenactivacion-reflejar.php", "Orden de activación", "tasks"),
            enlace("cont-salidadirecta-reflejar.php", "Salida directa de almacén", "truck"),
        ],
    },
    {
        titulo: "Servicios públicos",
        reportes: [enlace("serv-comparacion-cont-serv.php", "Reflejar recaudo completo", "receipt")],
    },
], "mirror");
