/**
 * Las gráficas de Auditoría, sobre lo que devuelve auditoria/graficas (ver
 * modules/Administracion/Auditoria/GraficasAuditoria.php). Cada una devuelve
 * { tipo, datos, opciones } para el componente
 * assets/js/Presupuesto/Reportes/Ejecuciones/graficas/grafica.js.
 */
import { Grafica } from "../../Presupuesto/Reportes/Ejecuciones/graficas/grafica.js";

/**
 * La gráfica en el tamaño que se le da. Chart.js mide la caja que la contiene,
 * que tiene que ser su referencia de posición.
 */
export const LienzoGrafica = {
    components: { Grafica },
    props: { config: { type: Object, required: true }, alto: { type: Number, default: 300 }, tamano: { type: Object, default: () => ({}) } },
    template: `<grafica :config="config" :alto="alto" :style="{ position: 'relative', ...tamano }" />`,
};

const COLOR = "#00bc7d";
const LARGO_NOMBRE = 28;

const numero = (valor) => valor.toLocaleString("en-US");
const acciones = (valor) => `${numero(valor)} ${valor === 1 ? "acción" : "acciones"}`;
/** El eje de cantidades: desde cero y sin decimales, que no hay medias acciones. */
const ejeCantidad = { ticks: { beginAtZero: true, precision: 0, callback: numero } };

const DIAS = ["Lunes", "Martes", "Miércoles", "Jueves", "Viernes", "Sábado", "Domingo"];
const SIN_ACTIVIDAD = "#e9edf2";
/** Las fechas de la primera y la última semana que no entran en el rango: la casilla está, pero no se ve. */
const FUERA = "transparent";
/** De menos a más actividad. */
const NIVELES = ["#b9f3d9", "#66dcb0", "#00bc7d", "#008a5c", "#00523a"];
const hora = (valor) => String(valor).padStart(2, "0");
const corto = (nombre) => (nombre.length > LARGO_NOMBRE ? nombre.slice(0, LARGO_NOMBRE) + "…" : nombre);

/**
 * El color de cada cantidad y su leyenda. `cortes` es la mayor cantidad de cada
 * nivel, de menos a más; cero va siempre aparte, en gris.
 */
function escala(cortes) {
    const color = (total) => (total ? NIVELES[cortes.findIndex((corte) => total <= corte)] : SIN_ACTIVIDAD);
    const leyenda = [{ text: "Sin actividad", fillStyle: SIN_ACTIVIDAD }];
    cortes.forEach((hasta, i) => {
        const desde = (cortes[i - 1] ?? 0) + 1;
        leyenda.push({ text: desde === hasta ? numero(desde) : `${numero(desde)} a ${numero(hasta)}`, fillStyle: NIVELES[i] });
    });
    return { color, leyenda };
}

/**
 * Una cuadrícula de siete días por columnas. Chart.js 2 no trae mapas de calor:
 * son barras apiladas, una capa por día de la semana y todas las casillas del
 * mismo alto, donde la cantidad va en el color y en la etiqueta emergente.
 */
function cuadricula({ columnas, colores, leyenda, ejeX, callbacks }) {
    return {
        tipo: "bar",
        datos: {
            labels: columnas,
            datasets: colores.map((fila, i) => ({
                label: DIAS[i],
                data: fila.map(() => 1),
                backgroundColor: fila,
                hoverBackgroundColor: fila,
                hoverBorderColor: fila.map((color) => (color === FUERA ? FUERA : "#1e293b")),
                borderColor: "#fff",
                borderWidth: 2,
                borderSkipped: false,
                barPercentage: 1,
                categoryPercentage: 1,
            })),
        },
        opciones: {
            // Solo la casilla señalada, y sin cambiarle el color, que es el dato.
            hover: { mode: "nearest", intersect: true },
            legend: { position: "bottom", onClick: null, labels: { boxWidth: 14, generateLabels: () => leyenda.map((nivel) => ({ ...nivel, lineWidth: 0 })) } },
            scales: {
                xAxes: [{ stacked: true, gridLines: { display: false }, ...ejeX }],
                // La casilla de cada día va de un entero al siguiente: su nombre, en la mitad.
                yAxes: [{ stacked: true, gridLines: { display: false }, ticks: { reverse: true, min: 0, max: DIAS.length, stepSize: 0.5, autoSkip: false, callback: (valor) => (valor % 1 ? DIAS[Math.floor(valor)] : null) } }],
            },
            tooltips: { callbacks },
        },
    };
}

/** "Miércoles, 09:00 a 09:59"; el día, desde 0, lunes. */
export const horario = (dia, numeroHora) => `${DIAS[dia]}, ${hora(numeroHora)}:00 a ${hora(numeroHora)}:59`;

/** La actividad por día de la semana y hora. Los niveles parten en tramos iguales de cero a la casilla con más acciones. */
export function mapa(dias) {
    const mayor = Math.max(...dias.flat());
    const tramo = Math.max(1, Math.ceil(mayor / NIVELES.length));
    const { color, leyenda } = escala([...new Set(NIVELES.map((_, i) => Math.min((i + 1) * tramo, mayor)))]);
    return cuadricula({
        columnas: dias[0].map((_, i) => hora(i)),
        colores: dias.map((horas) => horas.map(color)),
        leyenda,
        ejeX: { scaleLabel: { display: true, labelString: "Hora del día" } },
        callbacks: {
            title: ([item]) => horario(item.datasetIndex, item.index),
            label: (item) => acciones(dias[item.datasetIndex][item.index]),
        },
    });
}

const UN_DIA = 86400000;
const SEMANAS_MINIMAS = 14;
const MESES = ["Ene", "Feb", "Mar", "Abr", "May", "Jun", "Jul", "Ago", "Sep", "Oct", "Nov", "Dic"];
/** "2026-12-28" => "Lunes, 28 de diciembre de 2026" */
export function fechaLarga(fecha) {
    const texto = new Date(fecha).toLocaleDateString("es-CO", { weekday: "long", day: "numeric", month: "long", year: "numeric", timeZone: "UTC" });
    return texto.charAt(0).toUpperCase() + texto.slice(1);
}

/** Las semanas del rango, cada una con sus siete fechas desde el lunes; null en las que quedan fuera. Todo en UTC, para que ningún cambio de hora corra un día. */
function semanas({ desde, hasta }) {
    const inicio = Date.parse(desde);
    const fin = Date.parse(hasta);
    const lunes = inicio - ((new Date(inicio).getUTCDay() + 6) % 7) * UN_DIA;
    const lista = [];
    for (let semana = lunes; semana <= fin; semana += 7 * UN_DIA) {
        lista.push(DIAS.map((_, i) => semana + i * UN_DIA).map((dia) => (dia < inicio || dia > fin ? null : new Date(dia).toISOString().slice(0, 10))));
    }
    return lista;
}

/** El mes, sobre la semana en que empieza; el año, debajo del primero y de cada enero. */
function rotulosMeses(lista) {
    const meses = lista.map((semana) => semana.findLast(Boolean).slice(0, 7));
    // Un rango que empieza a fin de mes: esos pocos días comparten rótulo con el mes siguiente ("Nov-Dic"), que por separado se montarían.
    const inicial = lista[0].find(Boolean).slice(0, 7);
    const primera = lista.length > 12 && meses[1] !== meses[0] ? 1 : 0;
    return meses.map((mes, i) => {
        if (i < primera || (i > primera && mes === meses[i - 1])) {
            return "";
        }
        const [anio, numeroMes] = mes.split("-");
        const nombre = MESES[numeroMes - 1];
        if (i === primera && inicial !== mes) {
            return [`${MESES[inicial.slice(5) - 1]}-${nombre}`, anio];
        }
        return i === primera || numeroMes === "01" ? [nombre, anio] : nombre;
    });
}

/**
 * La actividad de cada fecha, una columna por semana. Los días con mucha
 * actividad son pocos: los niveles reparten por igual los días activos, que con
 * tramos iguales casi todos saldrían del mismo color.
 */
export function calendario(datos) {
    const lista = semanas(datos);
    const rotulos = rotulosMeses(lista);
    // Un rango corto se completa con semanas en blanco, para que sus casillas no queden enormes.
    while (lista.length < SEMANAS_MINIMAS) {
        lista.push(DIAS.map(() => null));
    }
    const total = (fecha) => datos.dias[fecha]?.total ?? 0;
    const totales = Object.values(datos.dias).map((dia) => dia.total).sort((a, b) => a - b);
    const { color, leyenda } = escala([...new Set(NIVELES.map((_, i) => totales[Math.ceil(((i + 1) * totales.length) / NIVELES.length) - 1]))]);
    const fecha = (item) => lista[item.index][item.datasetIndex];
    const enRango = (item) => fecha(item) !== null;
    const grafica = cuadricula({
        columnas: lista.map((_, i) => rotulos[i] ?? ""),
        colores: DIAS.map((_, i) => lista.map((semana) => (semana[i] ? color(total(semana[i])) : FUERA))),
        leyenda,
        ejeX: { position: "top", ticks: { autoSkip: false, maxRotation: 0 } },
        callbacks: {
            title: (items) => items.map((item) => fechaLarga(fecha(item))),
            label: (item) => (total(fecha(item)) === 1 ? "1 acción registrada" : `${numero(total(fecha(item)))} acciones registradas`),
            afterBody: (items) => items.flatMap((item) => Object.entries(datos.dias[fecha(item)]?.acciones ?? {}).map(([tipo, cuantas]) => `${tipo}: ${numero(cuantas)}`)),
        },
    });
    Object.assign(grafica.opciones.tooltips, { filter: enRango, displayColors: false });
    return { ...grafica, semanas: lista };
}

/** La casilla bajo el puntero: su columna y su día, desde 0, lunes; null fuera de una. */
export function casillaBajo(evento) {
    const chart = Object.values(Chart.instances).find(({ canvas }) => canvas === evento.target);
    const [casilla] = chart?.getElementAtEvent(evento) ?? [];
    return casilla ? { columna: casilla._index, dia: casilla._datasetIndex } : null;
}

/** El color de cada tipo de acción es el mismo en todos los roles. */
const COLOR_ACCION = {
    Crear: COLOR,
    Editar: "#004aad",
    Anular: "#dc3545",
    Reversar: "#f8ba00",
    Reflejar: "#8b5cf6",
    Eliminar: "#7f1d1d",
    Exportar: "#0ea5e9",
    Cerrar: "#475569",
    Reabrir: "#f97316",
    "Sin clasificar": "#94a3b8",
};

/** Las funciones que más usa un rol, cada barra partida por tipo de acción; al final, su total. */
export function rol({ funciones }) {
    const tipos = Object.keys(COLOR_ACCION).filter((tipo) => funciones.some((funcion) => funcion.acciones[tipo]));
    return {
        tipo: "horizontalBar",
        datos: {
            labels: funciones.map((funcion) => funcion.nombre),
            datasets: tipos.map((tipo) => ({ label: tipo, data: funciones.map((funcion) => funcion.acciones[tipo] ?? 0), backgroundColor: COLOR_ACCION[tipo], maxBarThickness: 26 })),
        },
        opciones: {
            legend: { position: "bottom", labels: { boxWidth: 14 }, onClick: null },
            layout: { padding: { right: 45 } },
            scales: {
                xAxes: [{ ...ejeCantidad, stacked: true }],
                yAxes: [{ stacked: true, gridLines: { display: false }, ticks: { callback: corto } }],
            },
            tooltips: { callbacks: { label: (item) => `${tipos[item.datasetIndex]}: ${acciones(item.xLabel)}` } },
            plugins: {
                datalabels: {
                    display: ({ datasetIndex }) => datasetIndex === tipos.length - 1,
                    anchor: "end",
                    align: "end",
                    color: "#1e293b",
                    formatter: (_, { dataIndex }) => numero(funciones[dataIndex].total),
                },
            },
        },
    };
}

/** Las acciones a lo largo del rango. */
export function tiempo({ puntos }) {
    return {
        tipo: "line",
        datos: {
            labels: puntos.map((punto) => punto.etiqueta),
            datasets: [{ label: "Acciones", data: puntos.map((punto) => punto.total), borderColor: COLOR, backgroundColor: COLOR + "33", fill: true, lineTension: 0, pointRadius: 3 }],
        },
        opciones: {
            legend: { display: false },
            scales: { yAxes: [ejeCantidad] },
            tooltips: { callbacks: { label: (item) => acciones(item.yLabel) } },
        },
    };
}

/** Barras horizontales, para que quepan los nombres largos; el completo va en la etiqueta emergente, con su parte de `total`. */
export function barras({ barras: filas }, total) {
    return {
        tipo: "horizontalBar",
        datos: { labels: filas.map((fila) => fila.nombre), datasets: [{ data: filas.map((fila) => fila.total), backgroundColor: COLOR, maxBarThickness: 26 }] },
        opciones: {
            legend: { display: false },
            layout: { padding: { right: 45 } },
            scales: {
                xAxes: [ejeCantidad],
                yAxes: [{ gridLines: { display: false }, ticks: { callback: corto } }],
            },
            tooltips: { callbacks: { label: (item) => `${acciones(item.xLabel)} · ${((item.xLabel * 100) / total).toFixed(1)}% del total` } },
            plugins: { datalabels: { display: true, anchor: "end", align: "end", color: "#1e293b", formatter: numero } },
        },
    };
}
