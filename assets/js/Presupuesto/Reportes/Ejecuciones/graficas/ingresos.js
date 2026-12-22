/**
 * Las gráficas de la ejecución de ingresos por dependencia, sobre lo que
 * devuelve ingresos/graficas (ver GraficasIngresos y PronosticoSgp en
 * modules/Presupuesto/EjecucionIngresosDependencia). Cada una devuelve
 * { tipo, datos, opciones } para el componente de grafica.js.
 */
import { COLORES, acumular, dona, ejeDinero } from "./configuraciones.js";

const RECAUDO = COLORES.compromisos;
const nombres = (mensual) => mensual.map((mes) => mes.nombre);

/** Definitivo, recaudo y saldo por recaudar del rango. */
export function resumenIngresos(resumen) {
    return {
        tipo: "horizontalBar",
        datos: {
            labels: ["Definitivo", "Recaudo", "Saldo por recaudar"],
            datasets: [{ label: "", data: [resumen.definitivo, resumen.recaudo, resumen.saldo], backgroundColor: [COLORES.definitivo, RECAUDO, COLORES.proyectado] }],
        },
        opciones: { legend: { display: false }, ...ejeDinero(true) },
    };
}

export function recaudadoRestante(resumen) {
    return dona(["Recaudo", "Saldo por recaudar"], [resumen.recaudo, resumen.saldo], [RECAUDO, COLORES.restante]);
}

/** El recaudo acumulado contra el definitivo acumulado. */
export function tendenciaRecaudo(mensual) {
    return {
        tipo: "line",
        datos: {
            labels: nombres(mensual),
            datasets: [
                { label: "Definitivo", data: mensual.map((mes) => mes.definitivo), borderColor: COLORES.definitivo, fill: false, borderDash: [6, 4] },
                { label: "Recaudo acumulado", data: acumular(mensual.map((mes) => mes.recaudo)), borderColor: RECAUDO, backgroundColor: RECAUDO + "33", fill: true },
            ],
        },
        opciones: ejeDinero(),
    };
}

export function recaudoMensual(mensual) {
    return {
        tipo: "bar",
        datos: { labels: nombres(mensual), datasets: [{ label: "Recaudo", data: mensual.map((mes) => mes.recaudo), backgroundColor: RECAUDO }] },
        opciones: { legend: { display: false }, ...ejeDinero() },
    };
}

/** El definitivo que había en cada mes y lo que se recaudó en él. */
export function definitivoRecaudo(mensual) {
    return {
        tipo: "bar",
        datos: {
            labels: nombres(mensual),
            datasets: [
                { label: "Definitivo", data: mensual.map((mes) => mes.definitivo), backgroundColor: COLORES.definitivo },
                { label: "Recaudo del mes", data: mensual.map((mes) => mes.recaudo), backgroundColor: RECAUDO },
            ],
        },
        opciones: ejeDinero(),
    };
}

export function modificacionesIngresos(mensual) {
    return {
        tipo: "bar",
        datos: {
            labels: nombres(mensual),
            datasets: [
                { label: "Adiciones", data: mensual.map((mes) => mes.adicion), backgroundColor: COLORES.definitivo },
                { label: "Reducciones", data: mensual.map((mes) => mes.reduccion), backgroundColor: COLORES.reduccion },
            ],
        },
        opciones: ejeDinero(),
    };
}

/** El recaudo del SGP: lo recaudado y, encima en el mes en curso, lo que falta según la proyección. */
export function pronosticoSgp(pronostico) {
    const { historicos, proyectados } = pronostico;
    const eje = ejeDinero();
    return {
        tipo: "bar",
        datos: {
            labels: [...nombres(historicos), ...nombres(proyectados)],
            datasets: [
                { label: "Recaudado", data: [...historicos.map((mes) => mes.valor), ...proyectados.map((mes) => mes.recaudado)], backgroundColor: RECAUDO },
                { label: "Por recaudar (proyectado)", data: [...historicos.map(() => 0), ...proyectados.map((mes) => mes.pendiente)], backgroundColor: COLORES.proyectado },
            ],
        },
        opciones: { ...eje, scales: { xAxes: [{ stacked: true }], yAxes: [{ ...eje.scales.yAxes[0], stacked: true }] } },
    };
}
