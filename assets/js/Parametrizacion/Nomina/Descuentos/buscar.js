/** Parametrización > Nómina > Variables de descuentos: Buscar (docs/es/gestion-humana/variables-descuentos.md). */
import { mountScreen } from "../../../stylebook/index.js";
import { PantallaBuscar } from "../comun/busqueda.js";
import { DESCUENTO } from "./descuento.js";

const COLUMNAS = [
    { key: "codigo", label: "Código", align: "center", fit: true },
    { key: "nombre", label: "Nombre" },
    { key: "clase", label: "Clase", align: "center", fit: true },
    { key: "tercero", label: "Tercero" },
    { key: "cuenta", label: "Cuenta crédito" },
];

mountScreen({
    components: { PantallaBuscar },
    data: () => ({ DESCUENTO, COLUMNAS }),
    template: `
        <app-frame>
            <pantalla-buscar :parametro="DESCUENTO" :columnas="COLUMNAS" ejemplo="Código, nombre o documento del tercero">
                <template #cell-clase="{ value }"><ui-status v-if="value === 'Sin definir'" tone="warning" :label="value" /><template v-else>{{ value }}</template></template>
                <template #cell-tercero="{ value }">{{ value.code }}<span class="ui-secondary">{{ value.name || 'No está en Terceros' }}</span></template>
                <template #cell-cuenta="{ value }"><template v-if="value.code">{{ value.code }}<span class="ui-secondary">{{ value.name || 'No está en el plan de cuentas' }}</span></template><ui-status v-else tone="warning" label="Sin cuenta" /></template>
            </pantalla-buscar>
        </app-frame>`,
});
