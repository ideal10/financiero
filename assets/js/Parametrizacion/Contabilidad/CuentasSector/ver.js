/** Programación contable > Cuentas de los sectores: una sola lista, que se edita en la tabla (docs/es/contabilidad/programacion-contable.md). */
import { can, matchesWords, mountScreen } from "../../../stylebook/index.js";
import { CampoOpcion, textoEscogido } from "../../Nomina/comun/opciones.js";
import { useListaEditable } from "../comun/lista_editable.js";

const { computed, ref } = Vue;

const COLUMNAS = [
    { key: "sector", label: "Sector", align: "center", fit: true },
    { key: "nombre", label: "Nombre" },
    { key: "cuenta", label: "Cuenta de gasto", width: "28rem" },
];

mountScreen({
    components: { CampoOpcion },
    setup() {
        const lista = useListaEditable("parametrizacion/contabilidad/programacion-contable/sectores", { lista: "sectores", llave: "sector", campos: ["cuenta"] });
        const texto = ref("");
        const buscado = ref("");
        return {
            ...lista, COLUMNAS, texto, textoEscogido, isEditable: can("save"),
            visibles: computed(() => lista.filas.value.filter(({ sector, nombre }) => sector === buscado.value.trim() || matchesWords(nombre, buscado.value))),
            resumen: computed(() => `Sectores: ${lista.filas.value.length}` + (lista.cambiadas.value.length ? ` · Sin guardar: ${lista.cambiadas.value.length}` : "")),
            /** Un sector pudo quedar con varias; se ven hasta que se escoja una. */
            cuentasDe: ({ cuenta }) => [...(lista.opciones.value.cuentas ?? []), ...(cuenta.includes(",") ? [{ codigo: cuenta, nombre: "Varias cuentas" }] : [])],
            buscar: () => { buscado.value = texto.value; },
            limpiar: () => { texto.value = buscado.value = ""; },
        };
    },
    template: `
        <app-frame @action="hacer">
            <ui-search-page icon="calculator" :title="titulo" :loading="isCargando" :results-title="resumen" :columns="COLUMNAS" :rows="visibles" row-key="sector" empty="No se encontraron sectores." :openable="false" @search="buscar" @clear="limpiar">
                <template #note><ui-alert>{{ isEditable ? 'De esta cuenta salen las cuentas débito de los gastos de inversión de cada sector.' : 'Solo puede consultar las cuentas.' }}</ui-alert></template>
                <template #filters><ui-input v-model="texto" class="ui-span-2" label="Buscar" type="search" icon="search" placeholder="Código o nombre del sector" /></template>
                <template #cell-cuenta="{ row }">
                    <template v-if="form.valores[row.sector]">
                        <campo-opcion v-if="isEditable" v-model="form.valores[row.sector].cuenta" :lista="cuentasDe(row)" :aria-label="'Cuenta del sector ' + row.nombre" />
                        <template v-else>{{ textoEscogido(cuentasDe(row), form.valores[row.sector].cuenta) }}</template>
                    </template>
                </template>
            </ui-search-page>
        </app-frame>`,
});
