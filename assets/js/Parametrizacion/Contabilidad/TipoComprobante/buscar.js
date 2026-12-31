/** Parametrización > Contabilidad > Tipo Comprobantes: Buscar (docs/es/contabilidad/parametros-tipos-comprobantes.md). */
import { mountScreen } from "../../../stylebook/index.js";
import { PantallaBuscar } from "../../Nomina/comun/busqueda.js";
import { CampoOpcion } from "../../Nomina/comun/opciones.js";
import { TIPO } from "./tipo.js";

const COLUMNAS = [
    { key: "codigo", label: "Código", align: "center", fit: true },
    { key: "nombre", label: "Nombre" },
    { key: "categoria", label: "Categoría" },
    { key: "movimiento", label: "Movimiento", align: "center", fit: true },
    { key: "manual", label: "Quién lo hace", align: "center", fit: true, format: (manual) => (manual ? "Contabilidad, a mano" : "Un módulo") },
];

const LISTAS = [{ value: "", label: "Tipos" }, { value: "reversiones", label: "Los que reversan" }];

mountScreen({
    components: { PantallaBuscar, CampoOpcion },
    data: () => ({ TIPO, COLUMNAS, LISTAS, categorias: [] }),
    async mounted() {
        const respuesta = await TIPO.api.post("getDatosIniciales", {}, { quiet: true });
        this.categorias = respuesta.opciones?.categorias ?? [];
    },
    template: `
        <app-frame>
            <pantalla-buscar :parametro="TIPO" :columnas="COLUMNAS" :listas="['lista', 'categoria']">
                <template #filtros="{ filtros, buscar }">
                    <ui-segmented v-model="filtros.lista" label="Mostrar" :options="LISTAS" @update:model-value="buscar" />
                    <campo-opcion v-model="filtros.categoria" :lista="categorias" label="Categoría" placeholder="Todas" @update:model-value="buscar" />
                </template>
                <template #cell-categoria="{ value }"><template v-if="value">{{ value }}</template><ui-status v-else tone="warning" label="Sin categoría" /></template>
            </pantalla-buscar>
        </app-frame>`,
});
