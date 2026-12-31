/** Programación contable > Cuentas de los sectores: una sola lista, que se edita en la tabla (docs/es/contabilidad/programacion-contable.md). */
import { can, matchesWords, mountScreen } from "../../../stylebook/index.js";
import { opcionesDe } from "../../Nomina/comun/opciones.js";
import { useListaEditable } from "../comun/lista_editable.js";

const { computed, ref } = Vue;

const COLUMNAS = [
    { key: "sector", label: "Sector", align: "center", fit: true },
    { key: "nombre", label: "Nombre" },
    { key: "cuentas", label: "Cuentas de gasto", width: "36rem" },
];

mountScreen({
    setup() {
        const lista = useListaEditable("parametrizacion/contabilidad/programacion-contable/sectores", { lista: "sectores", llave: "sector", campos: ["cuentas"] });
        const texto = ref("");
        const buscado = ref("");
        return {
            ...lista, COLUMNAS, texto, isEditable: can("save"),
            visibles: computed(() => lista.filas.value.filter(({ sector, nombre }) => sector === buscado.value.trim() || matchesWords(nombre, buscado.value))),
            resumen: computed(() => `Sectores: ${lista.filas.value.length}` + (lista.cambiadas.value.length ? ` · Sin guardar: ${lista.cambiadas.value.length}` : "")),
            opcionesDe: (escogidas) => opcionesDe(lista.opciones.value.cuentas, escogidas),
            textoDe: (escogidas) => escogidas.map((codigo) => opcionesDe(lista.opciones.value.cuentas, codigo).find(({ value }) => value === codigo).label).join(", ") || "Ninguna",
            buscar: () => { buscado.value = texto.value; },
            limpiar: () => { texto.value = buscado.value = ""; },
        };
    },
    template: `
        <app-frame @action="hacer">
            <ui-search-page icon="calculator" :title="titulo" :loading="isCargando" :results-title="resumen" :columns="COLUMNAS" :rows="visibles" row-key="sector" empty="No se encontraron sectores." :openable="false" @search="buscar" @clear="limpiar">
                <template #note><ui-alert>{{ isEditable ? 'De estas cuentas salen las cuentas débito de los gastos de inversión de cada sector. Puede escoger varias; la nómina solo usa la primera.' : 'Solo puede consultar las cuentas.' }}</ui-alert></template>
                <template #filters><ui-input v-model="texto" class="ui-span-2" label="Buscar" type="search" icon="search" placeholder="Código o nombre del sector" /></template>
                <template #cell-cuentas="{ row }">
                    <template v-if="form.valores[row.sector]">
                        <ui-combobox v-if="isEditable" v-model="form.valores[row.sector].cuentas" multiple clearable :max-tags="99" placeholder="Ninguna" :options="opcionesDe(form.valores[row.sector].cuentas)" :aria-label="'Cuentas del sector ' + row.nombre" />
                        <template v-else>{{ textoDe(form.valores[row.sector].cuentas) }}</template>
                    </template>
                </template>
            </ui-search-page>
        </app-frame>`,
});
