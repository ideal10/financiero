/**
 * Las gráficas del reporte de contratos, para el componente Grafica, sobre
 * ReporteContratos::graficas() (modules/Contratacion/ReporteContratos).
 */
import { COLORES, millones, pesos } from "../../Presupuesto/Reportes/Graficos/configuraciones.js";

const recortar = (texto, largo = window.innerWidth < 900 ? 18 : 34) => (texto.length > largo ? texto.slice(0, largo - 1) + "…" : texto);
const contratos = (cantidad) => cantidad + (cantidad == 1 ? " contrato" : " contratos");

/** Una barra horizontal por nombre ({ nombre, cantidad, valor }), con su valor al final. */
export const barras = (filas) => ({
    tipo: "horizontalBar",
    alto: Math.max(160, 50 + filas.length * 34),
    datos: { labels: filas.map((fila) => recortar(fila.nombre)), datasets: [{ label: "Valor", data: filas.map((fila) => fila.valor), backgroundColor: COLORES.recaudo, barPercentage: 0.7 }] },
    opciones: {
        legend: { display: false },
        layout: { padding: { right: 80 } },
        scales: {
            xAxes: [{ gridLines: { color: COLORES.rejilla, drawBorder: false }, ticks: { beginAtZero: true, maxTicksLimit: 5, callback: millones } }],
            yAxes: [{ gridLines: { display: false } }],
        },
        tooltips: { callbacks: { title: (puntos) => filas[puntos[0].index].nombre, label: (punto) => pesos(punto.xLabel) + " · " + contratos(filas[punto.index].cantidad) } },
        plugins: { datalabels: { display: true, anchor: "end", align: "end", color: COLORES.tinta, font: { size: 10 }, formatter: millones } },
    },
});

/** Cuántos contratos inician y cuántos terminan cada mes. */
export const iniciosYFinales = (meses) => {
    const serie = (label, campo, color) => ({ label, data: meses.map((mes) => mes[campo]), backgroundColor: color });
    return {
        tipo: "bar",
        datos: { labels: meses.map((mes) => mes.mes), datasets: [serie("Inician", "inician", COLORES.recaudo), serie("Terminan", "terminan", COLORES.obligado)] },
        opciones: {
            layout: { padding: { top: 18 } },
            scales: {
                xAxes: [{ gridLines: { display: false } }],
                yAxes: [{ gridLines: { color: COLORES.rejilla, drawBorder: false }, ticks: { beginAtZero: true, maxTicksLimit: 6, callback: (valor) => (Number.isInteger(valor) ? valor : "") } }],
            },
            tooltips: { mode: "index", intersect: false },
            plugins: { datalabels: { display: (contexto) => contexto.dataset.data[contexto.dataIndex] > 0, anchor: "end", align: "end", color: COLORES.tinta, font: { size: 10 } } },
        },
    };
};
