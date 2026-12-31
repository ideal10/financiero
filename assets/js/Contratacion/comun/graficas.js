/**
 * Las gráficas de Contratación, con Chart.js: el stylebook no trae ninguna.
 * Cada una lleva su tabla ("Ver tabla"), con los datos completos, para quien no
 * puede leer la gráfica o quiere el dato exacto.
 */
import { page } from "../../stylebook/index.js";
import { recortar } from "./contratos.js";

const { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } = Vue;

/** Una serie sola lleva el primero; dos, los dos primeros. Se distinguen también con daltonismo. */
export const COLORES = ["#257de0", "#f47230"];

/** El de las barras que no se escogieron. */
const APAGADO = "#c3d9f5";

const FILA = 30;
const EJE = 34;

let cargada = null;
/** Chart.js se carga una vez, y solo en las pantallas que dibujan. */
const cargar = () => (cargada ??= new Promise((listo, fallo) => {
    const script = Object.assign(document.createElement("script"), { src: `${page.url}/node_modules/chart.js/dist/Chart.min.js`, onload: () => listo(window.Chart), onerror: fallo });
    document.head.append(script);
}));

function comunes(lienzo) {
    const estilo = getComputedStyle(lienzo.parentElement);
    const texto = { fontColor: estilo.getPropertyValue("--ui-muted").trim() || "#475569", fontFamily: estilo.fontFamily, fontSize: 12 };
    const linea = estilo.getPropertyValue("--ui-line-soft").trim() || "#e8ecf2";
    return { texto, linea };
}

/** Mantiene una gráfica al día con lo que muestra, y la borra al salir. */
function useGrafica(configurar, alCambiar) {
    const lienzo = ref(null);
    const fallo = ref(false);
    let grafica = null;
    let turno = 0;
    async function dibujar() {
        const mio = ++turno;
        try {
            const Chart = await cargar();
            await nextTick();
            if (mio === turno && lienzo.value) {
                grafica?.destroy();
                lienzo.value.removeAttribute("height");
                grafica = new Chart(lienzo.value, configurar(lienzo.value.parentElement.clientWidth, comunes(lienzo.value)));
            }
        } catch {
            fallo.value = true;
        }
    }
    onMounted(dibujar);
    watch(alCambiar, dibujar);
    onBeforeUnmount(() => { turno++; grafica?.destroy(); });
    return { lienzo, fallo };
}

/**
 * <grafica-barras titulo :datos="[{clave, nombre, valor, nota}]" :formato="fn" :elegido vertical @elegir="clave">:
 * con @elegir, un clic en una barra avisa cuál es y las demás se apagan. Con
 * `maximo`, dibuja esas y el resto queda en la tabla.
 */
export const GraficaBarras = {
    props: {
        titulo: { type: String, required: true },
        descripcion: { type: String, default: "" },
        datos: { type: Array, required: true },
        formato: { type: Function, default: String },
        /** Para el eje y las etiquetas, si el formato es muy largo. */
        corto: { type: Function, default: null },
        elegido: { type: String, default: "" },
        elegible: { type: Boolean, default: false },
        vertical: { type: Boolean, default: false },
        maximo: { type: Number, default: 10 },
        categoria: { type: String, default: "Nombre" },
        medida: { type: String, default: "Valor" },
    },
    emits: ["elegir"],
    setup(props, { emit }) {
        const esTabla = ref(false);
        const visibles = computed(() => (props.vertical ? props.datos : props.datos.slice(0, props.maximo)));
        const { lienzo, fallo } = useGrafica((ancho, { texto, linea }) => {
            const corto = props.corto ?? props.formato;
            const datos = visibles.value;
            const valores = { ticks: { ...texto, beginAtZero: true, maxTicksLimit: 5, precision: 0, callback: (valor) => corto(valor) }, gridLines: { color: linea, zeroLineColor: linea, drawBorder: false } };
            const nombres = { ticks: { ...texto, callback: (nombre) => recortar(String(nombre), ancho < 420 ? 18 : 30) }, gridLines: { display: false } };
            return {
                type: props.vertical ? "bar" : "horizontalBar",
                data: {
                    labels: datos.map(({ nombre }) => nombre),
                    datasets: [{ data: datos.map(({ valor }) => valor || null), backgroundColor: datos.map(({ clave }) => (props.elegido && clave !== props.elegido ? APAGADO : COLORES[0])), maxBarThickness: 20 }],
                },
                options: {
                    animation: { duration: 350 },
                    aspectRatio: Math.max(0.4, ancho / (props.vertical ? 240 : Math.max(3, datos.length) * FILA + EJE)),
                    legend: { display: false },
                    scales: props.vertical ? { xAxes: [nombres], yAxes: [valores] } : { xAxes: [valores], yAxes: [nombres] },
                    tooltips: {
                        displayColors: false,
                        callbacks: {
                            title: ([punto]) => datos[punto.index].nombre,
                            label: ({ index }) => [props.formato(datos[index].valor), ...(datos[index].nota ? [datos[index].nota] : [])],
                        },
                    },
                    onClick: (_evento, barras) => {
                        if (props.elegible && barras.length) {
                            elegir(datos[barras[0]._index].clave);
                        }
                    },
                },
            };
        }, () => [props.datos, props.elegido, esTabla.value]);
        const elegir = (clave) => emit("elegir", clave === props.elegido ? "" : clave);

        return {
            esTabla, lienzo, fallo, elegir,
            hayMas: computed(() => Math.max(0, props.datos.length - visibles.value.length)),
            columnas: computed(() => [
                { key: "nombre", label: props.categoria },
                { key: "valor", label: props.medida, align: "right", nowrap: true, fit: true, format: (valor) => props.formato(valor) },
            ]),
        };
    },
    template: `
        <ui-panel :title="titulo" :description="descripcion">
            <template #actions>
                <ui-button v-if="elegido" size="sm" variant="ghost" icon="close" @click="elegir(elegido)">Quitar filtro</ui-button>
                <ui-button v-if="datos.length" size="sm" variant="ghost" :icon="esTabla ? 'chart' : 'list'" @click="esTabla = !esTabla">{{ esTabla ? 'Ver gráfica' : 'Ver tabla' }}</ui-button>
            </template>
            <ui-empty v-if="!datos.length" icon="chart" text="No hay datos para esta gráfica." />
            <ui-table v-else-if="esTabla || fallo" dense max-height="22rem" row-key="clave" :columns="columnas" :rows="datos" :clickable="elegible" :current="elegido || null" @row-click="elegir($event.clave)" />
            <div v-else><canvas ref="lienzo" role="img" :aria-label="titulo + '. Los datos están en Ver tabla.'"></canvas></div>
            <span v-if="hayMas && !esTabla" class="ui-secondary">Y {{ hayMas }} más, en la tabla.</span>
        </ui-panel>`,
};

/**
 * <grafica-lineas titulo :series="[{nombre, puntos: [{fecha, valor}]}]" :formato :corto :tope>:
 * lo acumulado en el tiempo. Cada valor dura hasta el siguiente, por eso va en escalones.
 */
export const GraficaLineas = {
    props: {
        titulo: { type: String, required: true },
        descripcion: { type: String, default: "" },
        series: { type: Array, required: true },
        formato: { type: Function, default: String },
        corto: { type: Function, default: String },
        /** Hasta dónde podría llegar: el eje llega ahí. */
        tope: { type: Number, default: 0 },
    },
    setup(props) {
        const esTabla = ref(false);
        const dia = (texto) => new Date(`${texto}T00:00:00`).getTime();
        const escribir = (momento) => new Date(momento).toLocaleDateString("es-CO", { day: "2-digit", month: "short", year: "2-digit" });
        const { lienzo, fallo } = useGrafica((ancho, { texto, linea }) => {
            return {
                type: "scatter",
                data: {
                    datasets: props.series.map(({ nombre, puntos }, indice) => ({
                        label: nombre, data: puntos.map(({ fecha, valor }) => ({ x: dia(fecha), y: valor })), showLine: true, steppedLine: "before", fill: false,
                        borderColor: COLORES[indice], backgroundColor: COLORES[indice], borderWidth: 2, pointRadius: 4, pointHoverRadius: 6, pointBorderColor: "#ffffff", pointBorderWidth: 2, pointHitRadius: 12,
                    })),
                },
                options: {
                    animation: { duration: 350 },
                    aspectRatio: Math.max(1, ancho / 260),
                    legend: { position: "bottom", labels: { ...texto, usePointStyle: true, boxWidth: 8 } },
                    scales: {
                        xAxes: [{ ticks: { ...texto, maxTicksLimit: 7, callback: escribir }, gridLines: { display: false } }],
                        yAxes: [{ ticks: { ...texto, beginAtZero: true, suggestedMax: props.tope || undefined, maxTicksLimit: 5, callback: props.corto }, gridLines: { color: linea, zeroLineColor: linea, drawBorder: false } }],
                    },
                    tooltips: { callbacks: { title: ([punto]) => escribir(punto.xLabel), label: (punto) => `${props.series[punto.datasetIndex].nombre}: ${props.formato(punto.yLabel)}` } },
                },
            };
        }, () => [props.series, esTabla.value]);

        return {
            esTabla, lienzo, fallo,
            columnas: [{ key: "fecha", label: "Fecha", format: "date", align: "center", fit: true }, { key: "serie", label: "Serie" }, { key: "valor", label: "Acumulado", align: "right", nowrap: true, format: (valor) => props.formato(valor) }],
            filas: computed(() => props.series.flatMap(({ nombre, puntos }) => puntos.map((punto, indice) => ({ ...punto, serie: nombre, id: `${nombre}-${indice}` }))).sort((uno, otro) => uno.fecha.localeCompare(otro.fecha))),
        };
    },
    template: `
        <ui-panel :title="titulo" :description="descripcion">
            <template #actions><ui-button v-if="filas.length" size="sm" variant="ghost" :icon="esTabla ? 'chart' : 'list'" @click="esTabla = !esTabla">{{ esTabla ? 'Ver gráfica' : 'Ver tabla' }}</ui-button></template>
            <ui-empty v-if="!filas.length" icon="chart" text="Todavía no hay obligaciones ni pagos." />
            <ui-table v-else-if="esTabla || fallo" dense max-height="22rem" :columns="columnas" :rows="filas" />
            <div v-else><canvas ref="lienzo" role="img" :aria-label="titulo + '. Los datos están en Ver tabla.'"></canvas></div>
        </ui-panel>`,
};

/** <grafica-puntos titulo :puntos="[{id, nombre, x, y, nota}]" ejeX ejeY @abrir="id">: dos porcentajes de cada contrato, y la diagonal donde van iguales. */
export const GraficaPuntos = {
    props: {
        titulo: { type: String, required: true },
        descripcion: { type: String, default: "" },
        puntos: { type: Array, required: true },
        ejeX: { type: String, required: true },
        ejeY: { type: String, required: true },
    },
    emits: ["abrir"],
    setup(props, { emit }) {
        const esTabla = ref(false);
        const { lienzo, fallo } = useGrafica((ancho, { texto, linea }) => {
            const eje = (nombre) => ({ scaleLabel: { ...texto, display: true, labelString: nombre }, ticks: { ...texto, min: 0, max: 100, stepSize: 25, callback: (valor) => `${valor} %` }, gridLines: { color: linea, zeroLineColor: linea, drawBorder: false } });
            return {
                type: "scatter",
                data: {
                    datasets: [
                        { data: props.puntos.map(({ x, y }) => ({ x, y })), backgroundColor: COLORES[0], borderColor: "#ffffff", borderWidth: 2, pointRadius: 7, pointHoverRadius: 9, pointHitRadius: 10 },
                        { data: [{ x: 0, y: 0 }, { x: 100, y: 100 }], showLine: true, fill: false, borderColor: "#94a3b8", borderWidth: 1, pointRadius: 0, pointHitRadius: 0 },
                    ],
                },
                options: {
                    animation: { duration: 350 },
                    aspectRatio: Math.max(0.9, ancho / 320),
                    legend: { display: false },
                    scales: { xAxes: [eje(props.ejeX)], yAxes: [eje(props.ejeY)] },
                    tooltips: { displayColors: false, filter: ({ datasetIndex }) => datasetIndex === 0, callbacks: { title: ([punto]) => (punto ? props.puntos[punto.index].nombre : ""), label: ({ index }) => props.puntos[index].nota } },
                    onClick: (_evento, elementos) => {
                        if (elementos.length && elementos[0]._datasetIndex === 0) {
                            emit("abrir", props.puntos[elementos[0]._index].id);
                        }
                    },
                },
            };
        }, () => [props.puntos, esTabla.value]);
        const escribir = (valor) => `${String(valor).replace(".", ",")} %`;

        return { esTabla, lienzo, fallo, columnas: [{ key: "nombre", label: "Contrato" }, { key: "x", label: props.ejeX, align: "right", format: escribir }, { key: "y", label: props.ejeY, align: "right", format: escribir }] };
    },
    template: `
        <ui-panel :title="titulo" :description="descripcion">
            <template #actions><ui-button v-if="puntos.length" size="sm" variant="ghost" :icon="esTabla ? 'chart' : 'list'" @click="esTabla = !esTabla">{{ esTabla ? 'Ver gráfica' : 'Ver tabla' }}</ui-button></template>
            <ui-empty v-if="!puntos.length" icon="chart" text="No hay contratos en ejecución con estos filtros." />
            <ui-table v-else-if="esTabla || fallo" dense max-height="22rem" :columns="columnas" :rows="puntos" openable @open="$emit('abrir', $event.id)" />
            <div v-else><canvas ref="lienzo" role="img" :aria-label="titulo + '. Los datos están en Ver tabla.'"></canvas></div>
        </ui-panel>`,
};
