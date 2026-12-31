/** Parametrización > Contabilidad > Destino de compra: Buscar, en las dos listas (docs/es/contabilidad/parametros-destino-compra.md). */
import { mountScreen, page } from "../../../stylebook/index.js";
import { PantallaBuscar } from "../../Nomina/comun/busqueda.js";
import { DESTINO, LISTAS } from "./destino.js";

const COLUMNAS = [
    { key: "codigo", label: "Código", align: "center", fit: true },
    { key: "nombre", label: "Nombre" },
    { key: "cuentas", label: "Cuentas contables" },
];

mountScreen({
    components: { PantallaBuscar },
    data: () => ({ DESTINO, COLUMNAS, LISTAS }),
    methods: {
        cambiarLista(ruta) {
            window.location.href = `${page.url}/${ruta}/buscar`;
        },
    },
    template: `
        <app-frame>
            <pantalla-buscar :parametro="DESTINO" :columnas="COLUMNAS">
                <template #filtros><ui-segmented label="Destinos de" :model-value="DESTINO.ruta" :options="LISTAS" @update:model-value="cambiarLista" /></template>
                <template #cell-cuentas="{ value }"><template v-if="value.length">{{ value.join(", ") }}</template><ui-status v-else tone="warning" label="Sin cuentas" /></template>
            </pantalla-buscar>
        </app-frame>`,
});
