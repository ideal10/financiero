/**
 * Las gráficas propias del tablero de proyectos, sobre lo que devuelve
 * graficos/tablero/datos y meses (ver TableroProyectos en
 * modules/Planeacion/TableroProyectos). Cada una devuelve
 * { tipo, datos, opciones, alto, tabla } para el componente FichaGrafica, con
 * las piezas y los colores del tablero presupuestal.
 */
import { alElegir, angosta, COLORES, eje, ejeNombres, emergente, etiqueta, linea, millones, pesos, recortar, serie } from "../../../Presupuesto/Reportes/Graficos/configuraciones.js";

const SIN_PROGRAMACION = "sin_programacion";
/** El cuatrienio, el fondo de las donas y lo que falta. */
const NEUTRO = COLORES.presupuesto;
/** Los proyectos que caben en una gráfica; la tabla los trae todos. */
const MAXIMO_PROYECTOS = 15;
/** Los estados de la radiografía (EstadoCuadre). */
const CUADRE = { E: "#b3263b", D: "#f0c64a", C: "#0a7d55" };

const dosDecimales = new Intl.NumberFormat("es-CO", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
/** De una fracción: "62,01 %". Sin dato, `sinDato`. */
export const deFraccion = (fraccion, sinDato = "—") => (fraccion === null ? sinDato : dosDecimales.format(fraccion * 100) + " %");
export const puntos = (valor) => (valor === null ? "—" : (valor > 0 ? "+" : "") + dosDecimales.format(valor));
const enCien = (fraccion) => (fraccion === null ? null : fraccion * 100);
const ejePorcentaje = (mas = {}) => eje((valor) => valor + " %", { ...mas, ticks: { max: 100, ...(mas.ticks ?? {}) } });
const rangoDe = (rangos, clave) => rangos.find((rango) => rango.clave === clave);
/** Las etiquetas largas se salen de una pantalla angosta. */
const derecha = (ancho) => ({ padding: { right: angosta() ? 60 : ancho } });

/** 1 y 2. Lo que se avanzó y lo que falta. */
export function avanceFisico(resumen, rangos) {
    const avance = enCien(resumen.avance);
    const rango = rangoDe(rangos, resumen.rango);
    return {
        tipo: "doughnut",
        alto: 220,
        datos: { labels: ["Avance", "Por cumplir"], datasets: [{ data: [avance ?? 0, 100 - (avance ?? 0)], backgroundColor: [rango.color, COLORES.rejilla], borderColor: "#ffffff", borderWidth: 2 }] },
        opciones: { cutoutPercentage: 70, legend: { display: false }, tooltips: { callbacks: { label: (punto, datos) => datos.labels[punto.index] + ": " + dosDecimales.format(datos.datasets[0].data[punto.index]) + " %" } } },
        tabla: {
            columnas: ["", "Valor"],
            filas: avance === null ? [] : [["Avance", deFraccion(resumen.avance)], ["Rango", rango.nombre], ["Metas programadas", String(resumen.programadas)], ["Metas sin programación", String(resumen.metas - resumen.programadas)]],
        },
    };
}

/** 3. Cuántas metas hay en cada rango. */
export function metasPorRango(total, rangos) {
    const filas = rangos.map((rango) => ({ ...rango, metas: total.por_rango[rango.clave] }));
    const parte = (fila) => (fila.clave === SIN_PROGRAMACION || !total.programadas ? "" : deFraccion(fila.metas / total.programadas));
    return {
        tipo: "horizontalBar",
        alto: 280,
        datos: { labels: filas.map((fila) => fila.nombre), datasets: [serie("Metas", filas.map((fila) => fila.metas), filas.map((fila) => fila.color), { barPercentage: 0.7 })] },
        opciones: {
            legend: { display: false },
            layout: derecha(90),
            scales: { xAxes: [eje((valor) => (Number.isInteger(valor) ? valor : ""))], yAxes: [ejeNombres()] },
            tooltips: emergente((punto) => [filas[punto.index].metas + " metas", filas[punto.index].limites]),
            plugins: { datalabels: etiqueta((valor, { dataIndex }) => [valor, parte(filas[dataIndex])].filter((texto) => texto !== "").join(" · ")) },
        },
        tabla: { columnas: ["Rango", "Avance", "Metas", "% de las programadas"], filas: filas.map((fila) => [fila.nombre, fila.limites, String(fila.metas), parte(fila) || "—"]) },
    };
}

/** 4. Presupuesto, certificado, comprometido, obligado y pagado. */
export function delPresupuestoAlPago(total) {
    const pasos = [["Presupuesto", total.definitivo, COLORES.presupuesto], ["Certificado", total.certificado, "#9ec5f0"], ["Comprometido", total.compromisos, COLORES.compromisos], ["Obligado", total.obligado, COLORES.obligado], ["Pagado", total.pagos, COLORES.pagos]];
    const parte = (valor) => deFraccion(total.definitivo > 0 ? valor / total.definitivo : null);
    return {
        tipo: "horizontalBar",
        alto: 280,
        datos: { labels: pasos.map(([nombre]) => nombre), datasets: [serie("Valor", pasos.map(([, valor]) => valor), pasos.map(([, , color]) => color), { barPercentage: 0.7 })] },
        opciones: {
            legend: { display: false },
            layout: derecha(140),
            scales: { xAxes: [eje(millones)], yAxes: [ejeNombres()] },
            tooltips: emergente((punto) => pesos(punto.xLabel) + " · " + parte(punto.xLabel) + " del presupuesto"),
            plugins: { datalabels: etiqueta((valor) => (angosta() ? "" : millones(valor) + " · ") + parte(valor)) },
        },
        tabla: { columnas: ["Paso", "Valor", "% del presupuesto"], filas: total.definitivo ? pasos.map(([nombre, valor]) => [nombre, pesos(valor), parte(valor)]) : [] },
    };
}

/** 5. Lo acumulado al final de cada mes frente al presupuesto que había. */
export function ejecucionPorMes(meses) {
    const series = [["Presupuesto", "definitivo", { borderColor: "#64748b", backgroundColor: "#64748b", borderDash: [6, 4], pointRadius: 0 }], ["Comprometido", "compromisos"], ["Obligado", "obligado"], ["Pagado", "pagos", { borderDash: [2, 3] }]];
    return {
        tipo: "line",
        alto: 320,
        datos: { labels: meses.map((mes) => mes.mes), datasets: series.map(([nombre, campo, mas = {}]) => linea(nombre, meses.map((mes) => mes[campo]), COLORES[campo], mas)) },
        opciones: { scales: { yAxes: [eje(millones)], xAxes: [ejeNombres()] }, tooltips: emergente((punto, datos) => datos.datasets[punto.datasetIndex].label + ": " + pesos(punto.yLabel)) },
        tabla: {
            columnas: ["Mes", ...series.map(([nombre]) => nombre), "Desvío", "% ejecutado"],
            filas: meses.map((mes) => [mes.mes, ...series.map(([, campo]) => pesos(mes[campo])), pesos(mes.desvio), deFraccion(mes.ejecucion)]),
        },
    };
}

/** 6. El avance de la vigencia, con el color de su rango, y el del cuatrienio. */
export function avancePorGrupo(filas, rangos, vigencia) {
    const nombres = (fila) => [recortar(fila.nombre, 45), fila.programadas + " de " + fila.metas + " metas programadas"];
    const ancho = { categoryPercentage: 0.7, barPercentage: 0.85 };
    const cuatrienio = serie("Cuatrienio", filas.map((fila) => enCien(fila.cuatrienio)), NEUTRO, ancho);
    const series = vigencia ? [serie(vigencia, filas.map((fila) => enCien(fila.avance)), filas.map((fila) => rangoDe(rangos, fila.rango).color), ancho), cuatrienio] : [{ ...cuatrienio, backgroundColor: filas.map((fila) => rangoDe(rangos, fila.rango).color) }];
    const texto = (fila, posicion) => (vigencia && posicion === 1 ? deFraccion(fila.cuatrienio, "Sin programación") : deFraccion(fila.avance, "Sin programación") + (fila.avance === null ? "" : " · " + rangoDe(rangos, fila.rango).nombre));
    return {
        tipo: "horizontalBar",
        alto: filas.length * 54 + 60,
        datos: { labels: filas.map(nombres), datasets: series.map((una) => ({ ...una, data: una.data.map((valor) => valor ?? 0) })) },
        opciones: {
            // El color de la vigencia cambia con el rango: una leyenda mostraría solo el primero.
            legend: { display: false },
            layout: derecha(130),
            scales: { xAxes: [ejePorcentaje()], yAxes: [ejeNombres()] },
            tooltips: emergente((punto, datos) => datos.datasets[punto.datasetIndex].label + ": " + texto(filas[punto.index], punto.datasetIndex), (puntosDe) => filas[puntosDe[0].index].nombre),
            plugins: { datalabels: etiqueta((valor, { dataIndex, datasetIndex }) => texto(filas[dataIndex], datasetIndex)) },
        },
        tabla: {
            columnas: ["Nombre", "Metas", "Programadas", ...(vigencia ? ["Avance " + vigencia] : []), "Cuatrienio", "Rango"],
            filas: filas.map((fila) => [fila.nombre, String(fila.metas), String(fila.programadas), ...(vigencia ? [deFraccion(fila.avance)] : []), deFraccion(fila.cuatrienio), rangoDe(rangos, fila.rango).nombre]),
        },
    };
}

/** 7. Cómo se reparten las metas programadas de cada grupo. */
export function rangosPorGrupo(filas, rangos) {
    const conRango = rangos.filter((rango) => rango.clave !== SIN_PROGRAMACION);
    const conMetas = filas.filter((fila) => fila.programadas);
    return {
        tipo: "horizontalBar",
        alto: conMetas.length * 34 + 90,
        datos: {
            labels: conMetas.map((fila) => recortar(fila.nombre, 45) + " (" + fila.programadas + ")"),
            datasets: conRango.map((rango) => serie(rango.nombre, conMetas.map((fila) => (fila.por_rango[rango.clave] / fila.programadas) * 100), rango.color, { barPercentage: 0.7, borderColor: "#ffffff", borderWidth: { right: 2 } })),
        },
        opciones: {
            scales: { xAxes: [ejePorcentaje({ stacked: true })], yAxes: [ejeNombres({ stacked: true })] },
            tooltips: emergente((punto, datos) => datos.datasets[punto.datasetIndex].label + ": " + conMetas[punto.index].por_rango[conRango[punto.datasetIndex].clave] + " metas", (puntosDe) => conMetas[puntosDe[0].index].nombre),
            plugins: {
                datalabels: {
                    display: ({ datasetIndex, dataIndex }) => conMetas[dataIndex].por_rango[conRango[datasetIndex].clave] > 0,
                    // Sobre el amarillo y el naranja el blanco no se lee.
                    color: ({ datasetIndex }) => (["bajo", "medio"].includes(conRango[datasetIndex].clave) ? COLORES.tinta : "#ffffff"),
                    font: { size: 10, weight: "bold" },
                    formatter: (_, { datasetIndex, dataIndex }) => conMetas[dataIndex].por_rango[conRango[datasetIndex].clave],
                },
            },
        },
        tabla: { columnas: ["Nombre", ...rangos.map((rango) => rango.nombre), "Total"], filas: filas.map((fila) => [fila.nombre, ...rangos.map((rango) => String(fila.por_rango[rango.clave])), String(fila.metas)]) },
    };
}

/** 8. Cada año del plan; el que no tiene programación o no ha empezado lo dice, y no es un 0 %. */
export function avancePorVigencia(filas, rangos) {
    const conAvance = (fila) => fila.empezada && fila.avance !== null;
    const texto = (fila) => (!fila.empezada ? "Posterior a la fecha de corte" : fila.avance === null ? "Sin programación" : deFraccion(fila.avance) + " · " + rangoDe(rangos, fila.rango).nombre);
    return {
        tipo: "horizontalBar",
        alto: filas.length * 44 + 50,
        datos: { labels: filas.map((fila) => fila.vigencia), datasets: [serie("Avance", filas.map((fila) => (conAvance(fila) ? enCien(fila.avance) : 0)), filas.map((fila) => rangoDe(rangos, fila.rango).color), { barPercentage: 0.6 })] },
        opciones: {
            legend: { display: false },
            layout: derecha(130),
            scales: { xAxes: [ejePorcentaje()], yAxes: [ejeNombres()] },
            tooltips: emergente((punto) => [texto(filas[punto.index]), filas[punto.index].programadas + " metas programadas"]),
            plugins: { datalabels: etiqueta((_, { dataIndex }) => texto(filas[dataIndex])) },
        },
        tabla: { columnas: ["Vigencia", "Metas programadas", "Avance"], filas: filas.map((fila) => [fila.vigencia, String(fila.programadas), texto(fila)]) },
    };
}

/** 10. Lo obligado y lo que falta de cada grupo; primero, donde más falta. */
export function desvio(lista) {
    const filas = lista.filter((fila) => fila.definitivo > 0).sort((una, otra) => otra.desvio - una.desvio);
    const falta = (fila) => deFraccion(fila.desvio / fila.definitivo);
    return {
        tipo: "horizontalBar",
        alto: filas.length * 34 + 90,
        datos: {
            labels: filas.map((fila) => recortar(fila.nombre, 45)),
            datasets: [serie("Obligado", filas.map((fila) => fila.obligado), COLORES.obligado, { barPercentage: 0.7 }), serie("Por obligar", filas.map((fila) => Math.max(0, fila.desvio)), NEUTRO, { barPercentage: 0.7 })],
        },
        opciones: {
            layout: derecha(150),
            scales: { xAxes: [eje(millones, { stacked: true })], yAxes: [ejeNombres({ stacked: true })] },
            tooltips: emergente((punto, datos) => datos.datasets[punto.datasetIndex].label + ": " + pesos(punto.xLabel), (puntosDe) => filas[puntosDe[0].index].nombre),
            plugins: { datalabels: etiqueta((_, { dataIndex }) => (angosta() ? "" : "Faltan " + millones(filas[dataIndex].desvio) + " · ") + falta(filas[dataIndex]), { display: ({ datasetIndex }) => datasetIndex === 1 }) },
        },
        tabla: { columnas: ["Nombre", "Presupuesto", "Obligado", "Desvío", "% por obligar"], filas: filas.map((fila) => [fila.nombre, pesos(fila.definitivo), pesos(fila.obligado), pesos(fila.desvio), falta(fila)]) },
    };
}

/** 11. Presupuesto y obligado de cada tipo de fuente. */
export function tiposDeFuente(filas) {
    const series = [["Presupuesto", "definitivo", COLORES.presupuesto], ["Obligado", "obligado", COLORES.obligado]];
    return {
        tipo: "horizontalBar",
        alto: filas.length * 54 + 90,
        datos: { labels: filas.map((fila) => recortar(fila.nombre, 45)), datasets: series.map(([nombre, campo, color]) => serie(nombre, filas.map((fila) => fila[campo]), color, { categoryPercentage: 0.75, barPercentage: 0.85 })) },
        opciones: {
            layout: derecha(140),
            scales: { xAxes: [eje(millones)], yAxes: [ejeNombres()] },
            tooltips: emergente((punto, datos) => datos.datasets[punto.datasetIndex].label + ": " + pesos(punto.xLabel), (puntosDe) => filas[puntosDe[0].index].nombre),
            plugins: { datalabels: etiqueta((valor, { datasetIndex, dataIndex }) => millones(valor) + (datasetIndex === 1 ? " · " + deFraccion(filas[dataIndex].ejecucion) : "")) },
        },
        tabla: { columnas: ["Tipo de fuente", "Presupuesto", "Obligado", "Desvío", "% ejecutado"], filas: filas.map((fila) => [fila.nombre, pesos(fila.definitivo), pesos(fila.obligado), pesos(fila.desvio), deFraccion(fila.ejecucion)]) },
    };
}

/** 13. En cuántos proyectos cuadra Planeación con Presupuesto. */
export function cuadre(filas) {
    return {
        tipo: "horizontalBar",
        alto: 200,
        datos: { labels: filas.map((fila) => fila.nombre), datasets: [serie("Proyectos", filas.map((fila) => fila.cantidad), filas.map((fila) => CUADRE[fila.clave]), { barPercentage: 0.7 })] },
        opciones: {
            legend: { display: false },
            layout: derecha(40),
            scales: { xAxes: [eje((valor) => (Number.isInteger(valor) ? valor : ""))], yAxes: [ejeNombres()] },
            tooltips: emergente((punto) => punto.xLabel + " proyectos"),
            plugins: { datalabels: etiqueta((valor) => valor) },
        },
        tabla: { columnas: ["Estado", "Proyectos"], filas: filas.some((fila) => fila.cantidad) ? filas.map((fila) => [fila.nombre, String(fila.cantidad)]) : [] },
    };
}

/** 14. Lo certificado frente a lo obligado de cada proyecto; primero, donde más se alejan. */
export function fisicoYFinanciero(lista, elegir) {
    const todos = lista.filter((proyecto) => proyecto.brecha !== null).sort((uno, otro) => Math.abs(otro.brecha) - Math.abs(uno.brecha));
    const visibles = todos.slice(0, MAXIMO_PROYECTOS);
    const series = [["Avance físico", "avance", COLORES.recaudo], ["Avance financiero", "ejecucion", COLORES.obligado]];
    return {
        tipo: "horizontalBar",
        alto: visibles.length * 50 + 90,
        total: todos.length,
        visibles: visibles.length,
        datos: {
            labels: visibles.map((proyecto) => [recortar(proyecto.nombre, 45), proyecto.bpin + " · " + puntos(proyecto.brecha) + " puntos"]),
            datasets: series.map(([nombre, campo, color]) => serie(nombre, visibles.map((proyecto) => enCien(proyecto[campo])), color, { categoryPercentage: 0.75, barPercentage: 0.85 })),
        },
        opciones: {
            layout: derecha(60),
            scales: { xAxes: [ejePorcentaje()], yAxes: [ejeNombres()] },
            tooltips: emergente((punto, datos) => datos.datasets[punto.datasetIndex].label + ": " + dosDecimales.format(punto.xLabel) + " %", (puntosDe) => recortar(visibles[puntosDe[0].index].nombre, 80, 80)),
            plugins: { datalabels: etiqueta((valor) => dosDecimales.format(valor) + " %") },
            ...(elegir ? alElegir((posicion) => elegir(visibles[posicion]), true) : {}),
        },
        tabla: { columnas: ["BPIN", "Proyecto", "Avance físico", "Avance financiero", "Diferencia (puntos)"], filas: todos.map((proyecto) => [proyecto.bpin, proyecto.nombre, deFraccion(proyecto.avance), deFraccion(proyecto.ejecucion), puntos(proyecto.brecha)]) },
    };
}
