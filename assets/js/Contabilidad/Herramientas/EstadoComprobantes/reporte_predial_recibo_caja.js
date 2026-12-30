/** Contabilidad > Estado de comprobantes > Liquidaciones predial pagas sin recibo de caja. */
import { mountScreen } from "../../../stylebook/index.js";
import { InformePeriodo, PERIODO, leerDireccion, servidor, valor } from "./comun/informe.js";

const INFORME = {
    api: servidor("ReportePredialReciboCaja"),
    columnas: [
        { key: "numero", label: "Nº", align: "center", fit: true },
        { key: "idpredial", label: "Liquidación", align: "center", fit: true },
        { key: "fecha", label: "Fecha", format: "date", fit: true },
        { key: "codigocatastral", label: "Código catastral", fit: true },
        { key: "nombretercero", label: "Contribuyente" },
        { key: "concepto", label: "Concepto" },
        valor("totaliquida", "Valor"),
    ],
    nombre: ["liquidación", "liquidaciones"],
    vacio: "No hay liquidaciones de predial pagas sin recibo de caja en el periodo.",
    leer: ({ data }) => ({ lineas: data.map((fila, indice) => ({ ...fila, numero: indice + 1 })) }),
    abrir: null,
    rutaExcel: "excelExportar",
};

mountScreen({
    components: { InformePeriodo },
    setup: () => ({ INFORME, filtros: leerDireccion(PERIODO) }),
    template: `<informe-periodo v-bind="INFORME" :filtros="filtros" />`,
});
