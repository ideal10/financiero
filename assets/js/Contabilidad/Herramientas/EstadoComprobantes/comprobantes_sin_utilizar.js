/** Contabilidad > Estado de comprobantes > Comprobantes sin utilizar (docs/es/contabilidad/comprobantes-sin-utilizar.md). */
import { mountScreen } from "../../../stylebook/index.js";
import { COLUMNAS_COMPROBANTE, CampoTipoComprobante, InformePeriodo, leerDireccion, servidor } from "./comun/informe.js";

const [TIPO, NUMERO] = COLUMNAS_COMPROBANTE;

const INFORME = {
    api: servidor("ComprobantesSinUtilizar"),
    columnas: [TIPO, NUMERO],
    nombre: ["número", "números"],
    vacio: "No hay números de comprobante sin utilizar.",
    inicial: "Pulse Generar. Sin tipo de comprobante, salen los números sin utilizar de todos.",
    leer: ({ data }) => ({ lineas: data.types.flatMap(({ voucher_type_name, numbers }) => numbers.map((voucher_number) => ({ voucher_type_name, voucher_number }))) }),
    /** There is no voucher to open. */
    abrir: null,
};

mountScreen({
    components: { InformePeriodo, CampoTipoComprobante },
    setup: () => ({ INFORME, filtros: leerDireccion({ tipocomprobante: "" }) }),
    template: `
        <informe-periodo v-bind="INFORME" :filtros="filtros">
            <template #filtros="{ datos }"><campo-tipo-comprobante v-model="filtros.tipocomprobante" :tipos="datos.tipos" /></template>
        </informe-periodo>`,
});
