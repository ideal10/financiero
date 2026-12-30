/** Contabilidad > Estado de comprobantes > Liquidaciones sin recaudo. */
import { mountScreen } from "../../../stylebook/index.js";
import { InformePeriodo, PERIODO, leerDireccion, servidor, valor } from "./comun/informe.js";

const INFORME = {
    api: servidor("LiquidacionesSinRecaudo"),
    columnas: [
        { key: "numero", label: "Nº", align: "center", fit: true },
        { key: "codigo", label: "Liquidación", align: "center", fit: true },
        { key: "detalle", label: "Descripción" },
        { key: "fecha", label: "Fecha", format: "date", fit: true },
        valor("valor", "Valor"),
    ],
    obligatorios: { tipo: "Escoja el tipo" },
    nombre: ["liquidación", "liquidaciones"],
    vacio: "No hay liquidaciones sin recaudo en el periodo.",
    inicial: "Escoja el periodo y el tipo de liquidación y pulse Generar.",
    leer: ({ data }) => ({ lineas: data.map((fila, indice) => ({ ...fila, numero: indice + 1 })) }),
    abrir: null,
    rutaExcel: "excelExportar",
};

const TIPOS = ["Industria y comercio", "Otros tributos", "Ingresos internos", "Recaudo transferencia", "Bienes y servicios"]
    .map((nombre, indice) => ({ value: String(indice + 1), label: `${indice + 1} - ${nombre}` }));

mountScreen({
    components: { InformePeriodo },
    setup: () => ({ INFORME, TIPOS, filtros: leerDireccion({ ...PERIODO, tipo: "" }) }),
    template: `
        <informe-periodo v-bind="INFORME" :filtros="filtros">
            <template #filtros="{ errores }"><ui-select v-model="filtros.tipo" class="ui-span-2" label="Tipo de liquidación" required placeholder="Seleccione" :error="errores.tipo" :options="TIPOS" /></template>
        </informe-periodo>`,
});
