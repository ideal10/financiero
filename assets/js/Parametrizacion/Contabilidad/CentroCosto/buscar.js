/** Parametrización > Contabilidad > Centro Costos: Buscar (docs/es/contabilidad/parametros-centro-costo.md). */
import { mountScreen } from "../../../stylebook/index.js";
import { PantallaBuscar } from "../../Nomina/comun/busqueda.js";
import { CuentaLeida, escogida } from "../comun/cuentas.js";
import { CENTRO, TIPOS, nombreTipo } from "./centro.js";

const COLUMNAS = [
    { key: "codigo", label: "Código", align: "center", fit: true },
    { key: "nombre", label: "Nombre" },
    { key: "tipo", label: "Tipo", align: "center", fit: true, format: nombreTipo },
    { key: "cuenta", label: "Cuenta de patrimonio" },
];

mountScreen({
    components: { PantallaBuscar, CuentaLeida },
    data: () => ({ CENTRO, COLUMNAS, OPCIONES: [{ value: "", label: "Todos" }, ...TIPOS] }),
    methods: { cuentaDe: ({ cuenta, cuenta_nombre }) => escogida({ code: cuenta, name: cuenta_nombre }) },
    template: `
        <app-frame>
            <pantalla-buscar :parametro="CENTRO" :columnas="COLUMNAS" :listas="['tipo']">
                <template #filtros="{ filtros, buscar }"><ui-segmented v-model="filtros.tipo" label="Tipo" :options="OPCIONES" @update:model-value="buscar" /></template>
                <template #cell-cuenta="{ row }"><cuenta-leida :cuenta="cuentaDe(row)" /></template>
            </pantalla-buscar>
        </app-frame>`,
});
