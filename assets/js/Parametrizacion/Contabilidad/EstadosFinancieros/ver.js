/**
 * Parametrización > Contabilidad > Parametros estados financieros: en qué parte del estado va cada
 * cuenta, igual en los dos estados (docs/es/contabilidad/parametros-estados-financieros.md).
 */
import { alert, can, mountScreen, page, server, toast, useRowBlocks, useUnsavedChanges } from "../../../stylebook/index.js";
import { useGuardar } from "../../Nomina/comun/guardar.js";
import { VARIAS, campoDe, clasesDe, filtrar } from "./cuentas.js";

const { computed, onMounted, reactive, ref } = Vue;

const { ruta, titulo, clases: CLASES } = page.screen;
const api = server(ruta);
const isEditable = can("save");

const COLUMNAS = [
    { key: "cuenta", label: "Cuenta", nowrap: true, fit: true },
    { key: "nombre", label: "Nombre" },
    { key: "clase", label: "Va en", width: "18rem" },
];

const SIN_CLASE = { value: "", label: "Sin clasificar" };
const OPCIONES = [SIN_CLASE, ...CLASES];
const OPCIONES_VARIAS = [{ value: VARIAS, label: "Varias", disabled: true }, ...OPCIONES];

/** Los botones de estado: el vacío es "Todas", así que "Sin clasificar" lleva otro valor. */
const NINGUNA = "ninguna";
const TODAS = { texto: "", clase: "" };

mountScreen({
    setup() {
        const cuentas = ref([]);
        const isCargando = ref(true);
        const form = reactive({ clases: {} });
        let guardadas = {};
        const filtros = reactive({ ...TODAS });
        /** Con lo que se hizo la última búsqueda. Al clasificar una cuenta no se va de la lista hasta buscar otra vez. */
        const buscado = ref({ texto: "", clase: "", clases: {} });
        const cambios = reactive(useUnsavedChanges(() => form.clases));
        const cambiadas = computed(() => Object.keys(form.clases).filter((campo) => form.clases[campo] !== guardadas[campo]));

        const filas = computed(() => {
            const { texto, clase, clases } = buscado.value;
            const pedida = clase === NINGUNA ? "" : clase;
            return filtrar(cuentas.value, texto, ({ cuenta }) => clase === "" || clases[campoDe(cuenta)] === pedida);
        });
        const { visible, showMore } = useRowBlocks(() => filas.value);
        const clases = computed(() => clasesDe(filas.value, form.clases));
        const cuantas = computed(() => filas.value.filter(({ clasifica }) => clasifica).length);

        const { guardar } = useGuardar(form, {
            api, faltantesDe: () => ({}),
            paraServidor: () => ({ clases: JSON.stringify(Object.fromEntries(cambiadas.value.map((campo) => [campo, form.clases[campo]]))) }),
        });

        function buscar() {
            buscado.value = { ...filtros, clases: { ...form.clases } };
        }

        async function cargar() {
            isCargando.value = true;
            const respuesta = await api.post("getDatos");
            isCargando.value = false;
            if (!respuesta.status) {
                alert({ title: respuesta.msg, tone: "danger" });
                return;
            }
            guardadas = respuesta.data.registro.clases;
            form.clases = { ...guardadas };
            cuentas.value = respuesta.data.opciones.cuentas;
            cambios.markSaved();
            buscar();
        }

        onMounted(cargar);

        return {
            COLUMNAS, isEditable, titulo, filtros, buscar, isCargando, visible, showMore, clases,
            opcionesDe: ({ cuenta }) => (clases.value[cuenta] === VARIAS ? OPCIONES_VARIAS : OPCIONES),
            nombreDe: ({ cuenta }) => OPCIONES_VARIAS.find(({ value }) => value === clases.value[cuenta])?.label,
            estados: computed(() => {
                const valores = Object.values(form.clases);
                return [
                    { value: "", label: "Todas", count: valores.length },
                    ...CLASES.map(({ value, label }) => ({ value, label, count: valores.filter((clase) => clase === value).length })),
                    { ...SIN_CLASE, value: NINGUNA, count: valores.filter((clase) => clase === "").length },
                ];
            }),
            resumen: computed(() => `Cuentas: ${cuantas.value}` + (cambiadas.value.length ? ` · Sin guardar: ${cambiadas.value.length}` : "")),
            filtrarClase(clase) {
                filtros.clase = clase;
                buscar();
            },
            limpiar() {
                Object.assign(filtros, TODAS);
                buscar();
            },
            /** En una que agrupa, la clase es para todas las suyas que están en la lista. */
            clasificar({ cuenta }, clase) {
                filas.value.filter((fila) => fila.clasifica && fila.cuenta.startsWith(cuenta)).forEach((fila) => {
                    form.clases[campoDe(fila.cuenta)] = clase;
                });
            },
            async hacer() {
                if (!cambios.isDirty) {
                    toast.info("No hay cambios para guardar.");
                    return;
                }
                const respuesta = await guardar(1);
                if (respuesta) {
                    guardadas = { ...form.clases };
                    form.clases = { ...form.clases };
                    cambios.markSaved();
                    toast.success(respuesta.msg);
                }
            },
        };
    },
    template: `
        <app-frame @action="hacer">
            <ui-search-page icon="settings" :title="titulo" :loading="isCargando" :statuses="estados" :status="filtros.clase" :results-title="resumen" :columns="COLUMNAS" :rows="visible" row-key="cuenta" empty="No se encontraron cuentas."
                dense :openable="false" @search="buscar" @clear="limpiar" @status="filtrarClase" @end="showMore">
                <template #note><ui-alert>{{ isEditable ? 'Escoja en qué parte del estado va cada cuenta. Si lo hace en una cuenta en negrilla, se aplica a todas las suyas que están en la lista.' : 'Solo puede consultar la clasificación.' }}</ui-alert></template>
                <template #filters><ui-input v-model="filtros.texto" class="ui-span-2" label="Buscar" type="search" icon="search" placeholder="Comienzo del código o nombre" /></template>
                <template #cell-cuenta="{ row, value }"><template v-if="row.clasifica">{{ value }}</template><strong v-else>{{ value }}</strong></template>
                <template #cell-nombre="{ row, value }"><template v-if="row.clasifica">{{ value }}</template><strong v-else>{{ value }}</strong></template>
                <template #cell-clase="{ row }">
                    <ui-select v-if="isEditable" size="sm" :aria-label="'Dónde va la cuenta ' + row.cuenta" :model-value="clases[row.cuenta]" :options="opcionesDe(row)" @update:model-value="clasificar(row, $event)" />
                    <template v-else>{{ nombreDe(row) }}</template>
                </template>
            </ui-search-page>
        </app-frame>`,
});
