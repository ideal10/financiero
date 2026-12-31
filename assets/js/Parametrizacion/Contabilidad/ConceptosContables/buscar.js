/** Programación contable > Conceptos contables de un tipo: Buscar (docs/es/contabilidad/programacion-contable.md). */
import { mountScreen } from "../../../stylebook/index.js";
import { PantallaBuscar } from "../../Nomina/comun/busqueda.js";
import { CONCEPTO, conPorcentaje } from "./concepto.js";

const COLUMNAS = [
    { key: "codigo", label: "Código", align: "center", fit: true },
    { key: "nombre", label: "Nombre" },
    ...(conPorcentaje ? [{ key: "porcentaje", label: "Porcentaje", align: "right", fit: true, format: (porcentaje) => `${porcentaje} %` }] : []),
    { key: "cuentas", label: "Cuentas", align: "right", fit: true },
    { key: "revision", label: "Por revisar" },
];

const REVISAR = [{ value: "", label: "Todos" }, { value: "1", label: "Por revisar" }];

mountScreen({
    components: { PantallaBuscar },
    data: () => ({ CONCEPTO, COLUMNAS, REVISAR }),
    template: `
        <app-frame>
            <pantalla-buscar :parametro="CONCEPTO" :columnas="COLUMNAS" :listas="['cuenta', 'revisar']" :con-estado="false">
                <template #filtros="{ filtros, buscar }">
                    <ui-segmented v-model="filtros.revisar" label="Mostrar" :options="REVISAR" @update:model-value="buscar" />
                    <ui-input v-model="filtros.cuenta" label="Cuenta contable" type="search" inputmode="numeric" placeholder="Comienzo del código" />
                </template>
                <template #cell-revision="{ value }"><ui-status v-if="value" tone="warning" :label="value" /></template>
            </pantalla-buscar>
        </app-frame>`,
});
