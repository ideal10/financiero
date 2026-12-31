/**
 * <informe-contable>: un informe de Informes > Contabilidad, con su aviso, sus filtros, su tabla y sus
 * archivos. La pantalla da los campos de los filtros, las columnas y lo suyo; el título y la ruta los
 * da el servidor (PantallaInformeStylebook::screen()).
 */
import { page, useRowBlocks } from "../../../stylebook/index.js";
import { useObligatorios } from "../../../Contabilidad/Reportes/comun/obligatorios.js";
import { cuantos, escribir, pedidos, useReporte } from "../../../Contabilidad/Reportes/comun/reporte.js";

const { computed, onMounted } = Vue;

export const valor = (key, label) => ({ key, label, format: "money", fit: true });

export const InformeContable = {
    props: {
        /** Lo que da server(); responde getReporte y los archivos. */
        api: { type: Object, required: true },
        /** El índice de los informes, desde la raíz. */
        base: { type: String, required: true },
        /** Los filtros como los lee el servidor, reactivos. */
        filtros: { type: Object, required: true },
        /** {filtro: lo que dice su campo mientras está vacío} */
        obligatorios: { type: Object, required: true },
        /** {inicial, generado}: qué hace el informe, antes y después de generarlo. */
        notas: { type: Object, required: true },
        /** (respuesta) => {lineas, totales…} */
        leer: { type: Function, required: true },
        /**
         * Las tablas del informe; con varias se escoge cuál se ve:
         * {clave, nombre, columnas: (reporte) => [], filas: (reporte) => [], totales: (reporte) => ({}), vacio, isVisible: (reporte) => true}.
         */
        vistas: { type: Array, required: true },
        /** La clave de la que se ve. */
        vista: { type: String, default: "" },
        formatos: { type: Array, default: () => [] },
        /** Lo que va al servidor con los filtros. */
        fijos: { type: Object, default: () => ({}) },
        isDisponible: { type: Function, default: () => true },
        /** Cómo se cuentan las filas: una y varias. */
        nombres: { type: Array, default: () => ["cuenta", "cuentas"] },
        /** (reporte) => lo que dice el resumen después de cuántas filas hay. */
        detalle: { type: Function, default: () => [] },
        /** [{label, value}]: con qué datos reporta la entidad. */
        entidad: { type: Array, default: () => [] },
        /** Lo que dice la tabla antes de generar. */
        pendiente: { type: String, required: true },
        /** [{label, tone}]: qué dicen los colores de las filas. */
        convenciones: { type: Array, default: () => [] },
        tono: { type: Function, default: () => "" },
        negrita: { type: Function, default: () => false },
        /** (fila, reporte) => abre la fila; null si no abren nada. */
        abrir: { type: Function, default: null },
        textoAbrir: { type: String, default: "" },
    },
    emits: ["update:vista"],
    setup(props, { slots }) {
        const { titulo, ruta } = page.screen;
        const { errores, revisar } = useObligatorios(props.filtros, props.obligatorios);
        const { reporte, generar: pedir, ...informe } = useReporte(props.api, {
            base: `${page.url}/${props.base}`, ruta,
            fijos: props.fijos,
            leerFiltros: () => ({ ...props.filtros }),
            leer: props.leer,
            notas: { inicial: props.notas.inicial, generado: () => props.notas.generado },
            formatos: props.formatos,
            rutaDe: (formato) => formato,
            isDisponible: props.isDisponible,
        });
        const ofrecidas = computed(() => props.vistas.filter(({ isVisible }) => !isVisible || (reporte.value !== null && isVisible(reporte.value))));
        const actual = computed(() => ofrecidas.value.find(({ clave }) => clave === props.vista) ?? ofrecidas.value[0]);
        const filas = computed(() => (reporte.value ? actual.value.filas(reporte.value) : []));
        const { visible: visibles, showMore: mostrarMas } = useRowBlocks(() => filas.value);
        const columnas = computed(() => actual.value.columnas(reporte.value));

        function generar() {
            if (revisar()) {
                pedir();
            }
        }

        /** Una dirección con todo lo obligatorio, como la que deja Generar, genera de una vez. */
        onMounted(() => Object.keys(props.obligatorios).every((clave) => pedidos.has(clave)) && generar());

        return {
            ...informe, reporte, titulo, errores, generar, actual, columnas, visibles, mostrarMas, escribir,
            opciones: computed(() => ofrecidas.value.map(({ clave, nombre, filas: leerFilas }) => ({ value: clave, label: nombre, count: reporte.value ? leerFilas(reporte.value).length : "…" }))),
            totales: computed(() => (reporte.value && actual.value.totales ? actual.value.totales(reporte.value) : null)),
            resumen: computed(() => (reporte.value ? [cuantos(filas.value.length, ...props.nombres), ...props.detalle(reporte.value)].join(" · ") : "Informe")),
            vacio: computed(() => (reporte.value ? actual.value.vacio : props.pendiente)),
            /** Cambia el informe sin volver a generarlo. */
            actualizar(cambios) {
                reporte.value = { ...reporte.value, ...cambios };
            },
            /** Las celdas que dibuja la pantalla, y las que solo son texto. */
            celdas: Object.keys(slots).filter((nombre) => nombre.startsWith("cell-")),
            textos: computed(() => columnas.value.filter(({ key }) => !slots[`cell-${key}`])),
        };
    },
    template: `
        <app-frame @action="exportar">
            <div class="ui-page">
                <ui-page-title :title="titulo" icon="chart" />
                <ui-alert tone="warning" :hint="!isDesactualizado">{{ nota }}</ui-alert>
                <ui-filters :buttons="false" @search="generar">
                    <slot name="filtros" :errores="errores" />
                    <ui-button type="submit" variant="primary" label="Generar" :loading="isGenerando" />
                </ui-filters>
                <ui-summary v-if="entidad.length" :items="entidad" />
                <div class="ui-page__results">
                    <h2 class="ui-page__title">{{ resumen }}</h2>
                    <ui-segmented v-if="opciones.length > 1" aria-label="Tabla del informe" :model-value="actual.clave" :options="opciones" @update:model-value="$emit('update:vista', $event)" />
                    <slot v-if="reporte && !isDesactualizado" name="acciones" :reporte="reporte" :actualizar="actualizar" />
                    <ui-legend v-if="convenciones.length" :items="convenciones" />
                </div>
                <ui-table fill :key="actual.clave" :caption="actual.nombre || titulo" :columns="columnas" :rows="visibles" :totals="totales" :empty="vacio" :row-tone="tono"
                    :openable="abrir !== null" :open-text="textoAbrir" @open="abrir($event, reporte)" @end="mostrarMas">
                    <template v-for="columna in textos" :key="columna.key" #[\`cell-\${columna.key}\`]="{ row, value }"><strong v-if="negrita(row)">{{ escribir(columna, value) }}</strong><template v-else>{{ escribir(columna, value) }}</template></template>
                    <template v-for="celda in celdas" :key="celda" #[celda]="alcance"><slot :name="celda" v-bind="alcance" :reporte="reporte" /></template>
                </ui-table>
                <slot name="ventanas" />
            </div>
        </app-frame>`,
};

/** La única tabla de un informe, con lo que da su `leer`. */
export const tabla = (columnas, vacio = "No hay cuentas con datos en el periodo.") => [{
    clave: "unica", nombre: "", vacio,
    columnas: typeof columnas === "function" ? columnas : () => columnas,
    filas: ({ lineas }) => lineas,
    totales: ({ totales }) => totales,
}];
