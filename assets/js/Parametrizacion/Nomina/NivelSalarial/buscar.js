/** Parametrización > Nómina > Nivel salarial: Buscar, con el salario que rige en el año escogido (docs/es/gestion-humana/nivel-salarial.md). */
import { mountScreen } from "../../../stylebook/index.js";
import { PantallaBuscar } from "../comun/busqueda.js";
import { NIVEL, anioActual } from "./nivel.js";

const COLUMNAS = [
    { key: "id", label: "Código", align: "center", fit: true },
    { key: "nombre", label: "Nombre" },
    { key: "valor", label: "Salario", format: "money" },
    { key: "desde", label: "Rige desde", align: "center", title: "El año en que se registró. Si un año no tiene salario propio, rige el último anterior." },
];

mountScreen({
    components: { PantallaBuscar },
    data: () => ({ NIVEL, COLUMNAS, inicio: { vigencia: anioActual() } }),
    template: `
        <app-frame>
            <pantalla-buscar :parametro="NIVEL" :columnas="COLUMNAS" :inicio="inicio">
                <template #filtros="{ filtros }"><ui-input v-model="filtros.vigencia" label="Salario del año" inputmode="numeric" maxlength="4" autocomplete="off" /></template>
                <template #cell-desde="{ value }"><template v-if="value">{{ value }}</template><ui-status v-else tone="warning" label="Sin salario" /></template>
            </pantalla-buscar>
        </app-frame>`,
});
