/** Parametrización > Nómina > Normas de nómina: Buscar (docs/es/gestion-humana/normas.md). */
import { mountScreen } from "../../../stylebook/index.js";
import { PantallaBuscar } from "../comun/busqueda.js";
import { NORMA } from "./norma.js";

const COLUMNAS = [
    { key: "id", label: "Código", align: "center", fit: true },
    { key: "titulo", label: "Concepto" },
    { key: "vigencia", label: "Vigencia", align: "center", fit: true, format: (vigencia) => vigencia ?? "Siempre" },
    { key: "norma", label: "Norma", secondary: "articulo" },
    { key: "dice", label: "Qué dice" },
];

mountScreen({
    components: { PantallaBuscar },
    data: () => ({ NORMA, COLUMNAS, opciones: { al_dia: true, conceptos: [] } }),
    async mounted() {
        const respuesta = await NORMA.api.post("getDatosIniciales", {}, { quiet: true });
        this.opciones = respuesta.opciones ?? this.opciones;
    },
    template: `
        <app-frame>
            <pantalla-buscar :parametro="NORMA" :columnas="COLUMNAS" :listas="['concepto', 'vigencia']" :con-estado="false" paginada ejemplo="Ej. Decreto 1470 o ICBF">
                <template #nota><ui-alert v-if="!opciones.al_dia" tone="warning" hint>No se pudo consultar ideal-10.com. Se muestra la última copia guardada.</ui-alert></template>
                <template #filtros="{ filtros }">
                    <ui-select v-model="filtros.concepto" class="ui-span-2" label="Concepto" placeholder="Todos" :options="opciones.conceptos" value-key="clave" label-key="titulo" />
                    <ui-input v-model="filtros.vigencia" label="Vigencia" type="search" inputmode="numeric" maxlength="4" placeholder="Ej. 2026" />
                </template>
            </pantalla-buscar>
        </app-frame>`,
});
