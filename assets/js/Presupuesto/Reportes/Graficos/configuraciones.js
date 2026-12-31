/**
 * Las configuraciones de Chart.js 2 del tablero presupuestal, una función por
 * gráfica, sobre lo que devuelve graficos/tablero/datos e historico (ver
 * Tablero y TableroQuery en modules/Presupuesto/Tablero). Cada una devuelve
 * { tipo, datos, opciones, alto, tabla } para el componente FichaGrafica;
 * `tabla` es la misma información en filas, con los valores completos.
 */

/** El color sigue a lo que se mide y es el mismo en todas las gráficas. */
export const COLORES = {
    recaudo: "#2a78d6",
    compromisos: "#1baf7a",
    obligado: "#eda100",
    pagos: "#4a3aa7",
    presupuesto: "#cbd5e1",
    alerta: "#c04b4b",
    tinta: "#1e293b",
    rejilla: "#eef2f6",
};
const TIPOS = [
    { campo: "funcionamiento", nombre: "Funcionamiento", color: "#008a17" },
    { campo: "deuda", nombre: "Servicio de la deuda", color: "#ee7fac" },
    { campo: "inversion", nombre: "Inversión", color: "#785ba0" },
    { campo: "comercial", nombre: "Operación comercial", color: "#f47230" },
];
/** Los años, del más viejo al actual: el actual resalta. */
const TONOS_ANIOS = ["#cbd5e1", "#94a3b8", "#64748b", "#2a78d6"];
/** Las fuentes que caben en una gráfica; la tabla las trae todas. */
const MAXIMO_FUENTES = 15;
export const MAXIMO_TERCEROS = 10;
const MESES = ["Ene", "Feb", "Mar", "Abr", "May", "Jun", "Jul", "Ago", "Sep", "Oct", "Nov", "Dic"];

const entero = new Intl.NumberFormat("es-CO", { maximumFractionDigits: 0 });
const decimal = new Intl.NumberFormat("es-CO", { minimumFractionDigits: 1, maximumFractionDigits: 1 });
/** "-$59", y no "$-59" ni "-$0". */
const conPesos = (valor) => {
    const texto = entero.format(Math.abs(valor));
    return (valor < 0 && texto != "0" ? "-$" : "$") + texto;
};
export const pesos = (valor) => conPesos(valor || 0);
export const millones = (valor) => conPesos((valor || 0) / 1000000) + " M";
export const porcentaje = (parte, total) => (total ? (parte / total) * 100 : 0);
export const unDecimal = (valor) => decimal.format(valor) + " %";
export const conSigno = (valor) => (valor > 0 && valor < 0.5 ? "< 1 %" : entero.format(valor) + " %");
/** En una pantalla angosta no caben los nombres largos ni las etiquetas completas. */
export const angosta = () => window.innerWidth < 900;
export const recortar = (texto, maximo, largo = angosta() ? 16 : maximo) => (texto.length > largo ? texto.slice(0, largo - 1) + "…" : texto);
const nombreFuente = (fuente) => recortar((fuente.codigo ? fuente.codigo + " " : "") + fuente.nombre, 48);

export const eje = (formato, mas = {}) => ({ gridLines: { color: COLORES.rejilla, zeroLineColor: "#94a3b8", drawBorder: false }, ...mas, ticks: { beginAtZero: true, maxTicksLimit: 6, callback: formato, ...(mas.ticks ?? {}) } });
export const ejeNombres = (mas = {}) => ({ gridLines: { display: false }, ...mas });
export const etiqueta = (formatter, mas = {}) => ({ display: true, anchor: "end", align: "end", color: COLORES.tinta, font: { size: 10 }, formatter, ...mas });
export const serie = (label, data, color, mas = {}) => ({ label, data, backgroundColor: color, borderColor: color, ...mas });
export const linea = (label, data, color, mas = {}) => serie(label, data, color, { fill: false, lineTension: 0, borderWidth: 2, pointRadius: 3, pointHitRadius: 12, ...mas });
export const emergente = (label, title) => ({ mode: "index", intersect: false, callbacks: { label, ...(title ? { title } : {}) } });

/** Llama a `elegir(posición)` al pulsar en cualquier punto de una fila o columna, y muestra la mano. */
export const alElegir = (elegir, horizontal) => ({
    onClick(evento) {
        const punto = this.getElementsAtEventForMode(evento, "index", { intersect: false, axis: horizontal ? "y" : "x" })[0];
        if (punto) {
            elegir(punto._index);
        }
    },
    onHover(evento, puntos) {
        evento.target.style.cursor = puntos.length ? "pointer" : "default";
    },
});

/** 1. Definitivo, disponibilidades, compromisos, obligaciones y pagos: cuánto queda en cada paso. */
export function embudo(gastos, elegir) {
    const pasos = [["Definitivo", gastos.definitivo], ["Disponibilidades", gastos.cdp], ["Compromisos", gastos.rp], ["Obligaciones", gastos.cxp], ["Pagos", gastos.egreso]];
    const parte = (valor) => porcentaje(valor, gastos.definitivo);
    return {
        tipo: "horizontalBar",
        alto: 280,
        datos: { labels: pasos.map(([nombre]) => nombre), datasets: [serie("Valor", pasos.map(([, valor]) => valor), [COLORES.presupuesto, "#9ec5f0", COLORES.compromisos, COLORES.obligado, COLORES.pagos], { barPercentage: 0.7 })] },
        opciones: {
            legend: { display: false },
            layout: { padding: { right: angosta() ? 45 : 110 } },
            scales: { xAxes: [eje(millones)], yAxes: [ejeNombres()] },
            tooltips: emergente((punto) => pesos(punto.xLabel) + " · " + unDecimal(parte(punto.xLabel)) + " del definitivo"),
            plugins: { datalabels: etiqueta((valor) => (angosta() ? "" : millones(valor) + " · ") + conSigno(parte(valor))) },
            ...alElegir(elegir, true),
        },
        tabla: { columnas: ["Paso", "Valor", "% del definitivo"], filas: pasos.map(([nombre, valor]) => [nombre, pesos(valor), unDecimal(parte(valor))]) },
    };
}

/** 2. Lo acumulado al final de cada mes. */
export function acumulado(mensual) {
    const series = [["Recaudo", "recaudo"], ["Compromisos", "compromisos"], ["Pagos", "pagos"]];
    return {
        tipo: "line",
        alto: 280,
        datos: { labels: mensual.map((mes) => mes.mes), datasets: series.map(([nombre, campo]) => linea(nombre, mensual.map((mes) => mes[campo]), COLORES[campo])) },
        opciones: {
            scales: { yAxes: [eje(millones)], xAxes: [ejeNombres()] },
            tooltips: emergente((punto, datos) => datos.datasets[punto.datasetIndex].label + ": " + pesos(punto.yLabel)),
        },
        tabla: { columnas: ["Mes", ...series.map(([nombre]) => nombre)], filas: mensual.map((mes) => [mes.mes, ...series.map(([, campo]) => pesos(mes[campo]))]) },
    };
}

/** 4. Lo recaudado y lo que falta de cada fuente; primero, a la que más le falta. */
export function metaPorFuente(fuentes, elegir) {
    const falta = (fuente) => fuente.meta - fuente.recaudo;
    const todas = fuentes.filter((fuente) => fuente.meta || fuente.recaudo).sort((una, otra) => falta(otra) - falta(una));
    const visibles = todas.slice(0, MAXIMO_FUENTES);
    return {
        tipo: "horizontalBar",
        alto: visibles.length * 30 + 90,
        total: todas.length,
        visibles: visibles.length,
        datos: {
            labels: visibles.map(nombreFuente),
            datasets: [
                serie("Recaudado", visibles.map((fuente) => fuente.recaudo), COLORES.recaudo, { barPercentage: 0.7 }),
                serie("Por recaudar", visibles.map((fuente) => Math.max(0, falta(fuente))), COLORES.presupuesto, { barPercentage: 0.7 }),
            ],
        },
        opciones: {
            layout: { padding: { right: 130 } },
            scales: { xAxes: [eje(millones, { stacked: true })], yAxes: [ejeNombres({ stacked: true })] },
            tooltips: emergente((punto, datos) => datos.datasets[punto.datasetIndex].label + ": " + pesos(punto.xLabel), (puntos) => visibles[puntos[0].index].nombre),
            plugins: { datalabels: etiqueta((valor, { dataIndex }) => (falta(visibles[dataIndex]) > 0 ? "Faltan " + millones(falta(visibles[dataIndex])) : "Meta cumplida"), { display: ({ datasetIndex }) => datasetIndex == 1 }) },
            ...alElegir((posicion) => elegir(visibles[posicion]), true),
        },
        tabla: {
            columnas: ["Fuente", "Presupuesto de ingresos", "Recaudado", "Por recaudar", "% recaudado"],
            filas: todas.map((fuente) => [(fuente.codigo + " " + fuente.nombre).trim(), pesos(fuente.meta), pesos(fuente.recaudo), pesos(falta(fuente)), fuente.meta ? unDecimal(porcentaje(fuente.recaudo, fuente.meta)) : "Sin meta"]),
        },
    };
}

/** 5. El recaudo de cada mes, un año por línea. */
export function recaudoPorAnio(anios) {
    const tonos = TONOS_ANIOS.slice(-anios.length);
    return {
        tipo: "line",
        alto: 320,
        datos: {
            labels: MESES,
            datasets: anios.map((anio, posicion) => {
                const actual = posicion == anios.length - 1;
                return linea(String(anio.anio), anio.recaudos, tonos[posicion], { borderWidth: actual ? 3 : 2, borderDash: actual ? [] : [[2, 3], [6, 3], [10, 3]].slice(-(anios.length - 1))[posicion], pointRadius: actual ? 4 : 2 });
            }),
        },
        opciones: {
            scales: { yAxes: [eje(millones)], xAxes: [ejeNombres()] },
            tooltips: emergente((punto, datos) => datos.datasets[punto.datasetIndex].label + ": " + pesos(punto.yLabel)),
        },
        tabla: { columnas: ["Mes", ...anios.map((anio) => String(anio.anio))], filas: MESES.map((mes, posicion) => [mes, ...anios.map((anio) => (anio.recaudos[posicion] === null ? "—" : pesos(anio.recaudos[posicion])))]) },
    };
}

/** 6. Lo comprometido, obligado y pagado de cada sector o dependencia, en porcentaje de su presupuesto. */
export function avance(filas, elegir) {
    const series = [["Comprometido", "compromisos"], ["Obligado", "obligado"], ["Pagado", "pagos"]];
    const conPresupuesto = filas.filter((fila) => fila.definitivo > 0);
    // Lo que pasa de 100 % por centavos no debe alargar el eje.
    const mayor = Math.max(100, ...conPresupuesto.flatMap((fila) => series.map(([, campo]) => porcentaje(fila[campo], fila.definitivo))));
    const maximo = mayor < 101 ? 101 : undefined;
    return {
        tipo: "horizontalBar",
        alto: conPresupuesto.length * 58 + 90,
        datos: {
            labels: conPresupuesto.map((fila) => [recortar(fila.nombre, 40), millones(fila.definitivo)]),
            datasets: series.map(([nombre, campo]) => serie(nombre, conPresupuesto.map((fila) => porcentaje(fila[campo], fila.definitivo)), COLORES[campo], { categoryPercentage: 0.75, barPercentage: 0.85 })),
        },
        opciones: {
            layout: { padding: { right: 40 } },
            scales: { xAxes: [eje(conSigno, { ticks: { max: maximo }, afterBuildTicks: (_, cortes) => (maximo ? cortes.filter((corte) => corte <= 100) : cortes) })], yAxes: [ejeNombres()] },
            tooltips: emergente(
                (punto, datos) => datos.datasets[punto.datasetIndex].label + ": " + pesos(conPresupuesto[punto.index][series[punto.datasetIndex][1]]) + " · " + unDecimal(punto.xLabel),
                (puntos) => conPresupuesto[puntos[0].index].nombre + ": " + pesos(conPresupuesto[puntos[0].index].definitivo),
            ),
            plugins: { datalabels: etiqueta((valor) => conSigno(valor)) },
            ...alElegir((posicion) => elegir(conPresupuesto[posicion]), true),
        },
        tabla: {
            columnas: ["Código", "Nombre", "Definitivo", ...series.map(([nombre]) => nombre), "% obligado"],
            filas: filas.map((fila) => [fila.codigo, fila.nombre, pesos(fila.definitivo), ...series.map(([, campo]) => pesos(fila[campo])), fila.definitivo > 0 ? unDecimal(porcentaje(fila.obligado, fila.definitivo)) : "—"]),
        },
    };
}

/** 7. Cada proyecto: a la derecha los grandes, abajo los que menos han ejecutado. */
export function proyectos(lista) {
    const conPresupuesto = lista.filter((proyecto) => proyecto.definitivo > 0);
    // Las potencias de diez que encierran los presupuestos: los cortes del eje.
    const exponente = (redondear, elegir) => redondear(Math.log10(elegir(...conPresupuesto.map((proyecto) => proyecto.definitivo))));
    const desde = conPresupuesto.length ? exponente(Math.floor, Math.min) : 6;
    const hasta = conPresupuesto.length ? Math.max(desde + 1, exponente(Math.ceil, Math.max)) : 7;
    const cortes = Array.from({ length: hasta - desde + 1 }, (_, posicion) => 10 ** (desde + posicion));
    const estados = [
        ["Sin compromisos", COLORES.alerta, "rectRot", (proyecto) => proyecto.compromisos <= 0],
        ["Comprometido, sin obligar", COLORES.obligado, "triangle", (proyecto) => proyecto.compromisos > 0 && proyecto.obligado <= 0],
        ["En ejecución", COLORES.recaudo, "circle", (proyecto) => proyecto.obligado > 0],
    ];
    const grupos = estados.map(([nombre, color, forma, cumple]) => ({ nombre, color, forma, proyectos: conPresupuesto.filter(cumple) }));
    return {
        tipo: "scatter",
        alto: 380,
        datos: {
            datasets: grupos.map((grupo) => ({
                label: grupo.nombre + " (" + grupo.proyectos.length + ")",
                data: grupo.proyectos.map((proyecto) => ({ x: proyecto.definitivo, y: porcentaje(proyecto.obligado, proyecto.definitivo) })),
                backgroundColor: grupo.color + "bf",
                borderColor: "#ffffff",
                pointStyle: grupo.forma,
                pointRadius: 7,
                pointHoverRadius: 9,
                pointHitRadius: 8,
            })),
        },
        opciones: {
            legend: { position: "bottom", labels: { usePointStyle: true } },
            scales: {
                // En logaritmo: unos pocos proyectos grandes aplastarían a los demás contra el eje.
                xAxes: [{ type: "logarithmic", gridLines: { color: COLORES.rejilla }, scaleLabel: { display: true, labelString: "Presupuesto definitivo" }, ticks: { min: cortes[0], max: cortes[cortes.length - 1], callback: millones, maxRotation: 0 }, afterBuildTicks: () => cortes }],
                yAxes: [eje(conSigno, { scaleLabel: { display: true, labelString: "Obligado" }, ticks: { suggestedMax: 100, stepSize: 20, maxTicksLimit: 11 } })],
            },
            tooltips: {
                callbacks: {
                    label: (punto) => {
                        const proyecto = grupos[punto.datasetIndex].proyectos[punto.index];
                        return [recortar(proyecto.nombre || proyecto.codigo, 80, 80), "Definitivo: " + pesos(proyecto.definitivo), "Comprometido: " + pesos(proyecto.compromisos), "Obligado: " + pesos(proyecto.obligado)];
                    },
                },
            },
        },
        tabla: {
            columnas: ["BPIN", "Proyecto", "Definitivo", "Comprometido", "Obligado", "Pagado", "% obligado"],
            filas: lista.map((proyecto) => [proyecto.codigo, proyecto.nombre, pesos(proyecto.definitivo), pesos(proyecto.compromisos), pesos(proyecto.obligado), pesos(proyecto.pagos), proyecto.definitivo > 0 ? unDecimal(porcentaje(proyecto.obligado, proyecto.definitivo)) : "—"]),
        },
    };
}

/** 8. Lo comprometido en cada año por tipo de gasto, en los mismos días. */
export function tiposPorAnio(anios) {
    const usados = TIPOS.filter((tipo) => anios.some((anio) => anio.compromisos[tipo.campo]));
    const total = (anio) => usados.reduce((suma, tipo) => suma + anio.compromisos[tipo.campo], 0);
    return {
        tipo: "bar",
        alto: 320,
        datos: {
            labels: anios.map((anio) => String(anio.anio)),
            datasets: usados.map((tipo) => serie(tipo.nombre, anios.map((anio) => anio.compromisos[tipo.campo]), tipo.color, { barPercentage: 0.6, borderColor: "#ffffff", borderWidth: { top: 2 } })),
        },
        opciones: {
            layout: { padding: { top: 24 } },
            scales: { yAxes: [eje(millones, { stacked: true })], xAxes: [ejeNombres({ stacked: true })] },
            tooltips: emergente((punto, datos) => datos.datasets[punto.datasetIndex].label + ": " + pesos(punto.yLabel) + " · " + unDecimal(porcentaje(punto.yLabel, total(anios[punto.index])))),
            plugins: { datalabels: etiqueta((valor, { dataIndex }) => millones(total(anios[dataIndex])), { display: ({ datasetIndex }) => datasetIndex == usados.length - 1 }) },
        },
        tabla: { columnas: ["Año", ...usados.map((tipo) => tipo.nombre), "Total"], filas: anios.map((anio) => [String(anio.anio), ...usados.map((tipo) => pesos(anio.compromisos[tipo.campo])), pesos(total(anio))]) },
    };
}

/** 9. Lo recaudado frente a lo comprometido y lo pagado; primero, la fuente con menos respaldo. */
export function equilibrio(fuentes, elegir) {
    const series = [["Recaudado", "recaudo"], ["Comprometido", "compromisos"], ["Pagado", "pagos"]];
    const sinRespaldo = (fuente) => fuente.compromisos - fuente.recaudo;
    const todas = fuentes.filter((fuente) => fuente.recaudo || fuente.compromisos || fuente.pagos).sort((una, otra) => sinRespaldo(otra) - sinRespaldo(una));
    const visibles = todas.slice(0, MAXIMO_FUENTES);
    return {
        tipo: "horizontalBar",
        alto: visibles.length * 46 + 90,
        total: todas.length,
        visibles: visibles.length,
        datos: { labels: visibles.map(nombreFuente), datasets: series.map(([nombre, campo]) => serie(nombre, visibles.map((fuente) => fuente[campo]), COLORES[campo], { categoryPercentage: 0.75, barPercentage: 0.85 })) },
        opciones: {
            layout: { padding: { right: 70 } },
            scales: { xAxes: [eje(millones)], yAxes: [ejeNombres()] },
            tooltips: emergente((punto, datos) => datos.datasets[punto.datasetIndex].label + ": " + pesos(punto.xLabel), (puntos) => visibles[puntos[0].index].nombre),
            plugins: { datalabels: etiqueta(millones, { font: { size: 9 } }) },
            ...alElegir((posicion) => elegir(visibles[posicion]), true),
        },
        tabla: {
            columnas: ["Fuente", ...series.map(([nombre]) => nombre), "Recaudo menos compromisos", "Recaudo menos pagos"],
            filas: todas.map((fuente) => [(fuente.codigo + " " + fuente.nombre).trim(), ...series.map(([, campo]) => pesos(fuente[campo])), pesos(-sinRespaldo(fuente)), pesos(fuente.recaudo - fuente.pagos)]),
        },
    };
}

/**
 * 10. Del presupuesto inicial al definitivo: cada barra empieza donde terminó la anterior.
 * Los traslados van en dos pasos porque lo que entra a unos rubros sale de otros: su
 * resta siempre da cero y no se verían. Solo los hay en los gastos.
 */
export function modificaciones(ingresos, gastos) {
    const pasos = ["Inicial", "Adiciones", "Reducciones", "Traslados crédito", "Traslados contracrédito", "Definitivo"];
    const cambios = (valores) => [valores.adicion, -valores.reduccion, valores.credito ?? 0, -(valores.contracredito ?? 0)];
    const barras = (valores) => {
        let nivel = valores.inicial;
        return [[0, valores.inicial], ...cambios(valores).map((cambio) => [nivel, (nivel += cambio)]), [0, valores.definitivo]];
    };
    const valor = ([desde, hasta]) => hasta - desde;
    const series = [["Ingresos", barras(ingresos), COLORES.recaudo], ["Gastos", barras(gastos), COLORES.compromisos]];
    return {
        tipo: "bar",
        alto: 340,
        datos: { labels: pasos, datasets: series.map(([nombre, datos, color]) => serie(nombre, datos, color, { categoryPercentage: 0.7, barPercentage: 0.9 })) },
        opciones: {
            layout: { padding: { top: 24 } },
            scales: { yAxes: [eje(millones)], xAxes: [ejeNombres()] },
            tooltips: emergente((punto) => series[punto.datasetIndex][0] + ": " + pesos(valor(series[punto.datasetIndex][1][punto.index]))),
            plugins: { datalabels: etiqueta((barra) => (valor(barra) ? millones(valor(barra)) : "")) },
        },
        tabla: {
            columnas: ["", "Ingresos", "Gastos", "Diferencia"],
            filas: pasos.map((paso, posicion) => {
                const [ingreso, gasto] = series.map(([, datos]) => valor(datos[posicion]));
                return paso.startsWith("Traslados") ? [paso, "", pesos(gasto), ""] : [paso, pesos(ingreso), pesos(gasto), pesos(ingreso - gasto)];
            }),
        },
    };
}

/** 11 y 12. El saldo de los documentos según los días que llevan expedidos; el rango elegido resalta. */
export function edades(rangos, documento, elegido, elegir) {
    return {
        tipo: "bar",
        alto: 280,
        datos: { labels: rangos.map((rango) => rango.nombre), datasets: [serie("Saldo", rangos.map((rango) => rango.saldo), rangos.map((rango, posicion) => COLORES.recaudo + (elegido === null || elegido === posicion ? "" : "55")), { barPercentage: 0.7 })] },
        opciones: {
            legend: { display: false },
            layout: { padding: { top: 34 } },
            scales: { yAxes: [eje(millones)], xAxes: [ejeNombres()] },
            tooltips: emergente((punto) => [pesos(punto.yLabel), rangos[punto.index].cantidad + " " + documento]),
            plugins: { datalabels: etiqueta((valor, { dataIndex }) => millones(valor) + "\n" + rangos[dataIndex].cantidad + " " + documento, { textAlign: "center" }) },
            ...alElegir(elegir, false),
        },
        tabla: { columnas: ["Días desde la expedición", "Cantidad", "Saldo"], filas: rangos.map((rango) => [rango.nombre, String(rango.cantidad), pesos(rango.saldo)]) },
    };
}

/** 13. Los terceros con más compromisos sin obligar. */
export function terceros(lista, elegido, elegir) {
    const visibles = lista.slice(0, MAXIMO_TERCEROS);
    const total = lista.reduce((suma, tercero) => suma + tercero.saldo, 0);
    return {
        tipo: "horizontalBar",
        alto: visibles.length * 32 + 60,
        total: lista.length,
        visibles: visibles.length,
        datos: { labels: visibles.map((tercero) => recortar(tercero.nombre, 45)), datasets: [serie("Saldo por obligar", visibles.map((tercero) => tercero.saldo), visibles.map((tercero) => COLORES.recaudo + (elegido === null || elegido === tercero.documento ? "" : "55")), { barPercentage: 0.7 })] },
        opciones: {
            legend: { display: false },
            layout: { padding: { right: 110 } },
            scales: { xAxes: [eje(millones)], yAxes: [ejeNombres()] },
            tooltips: emergente((punto) => [pesos(punto.xLabel), visibles[punto.index].cantidad + " RP"], (puntos) => visibles[puntos[0].index].nombre),
            plugins: { datalabels: etiqueta((valor) => millones(valor) + " · " + conSigno(porcentaje(valor, total))) },
            ...alElegir((posicion) => elegir(visibles[posicion].documento), true),
        },
        tabla: { columnas: ["Documento", "Tercero", "RP", "Saldo por obligar", "% del total"], filas: lista.map((tercero) => [tercero.documento, tercero.nombre, String(tercero.cantidad), pesos(tercero.saldo), unDecimal(porcentaje(tercero.saldo, total))]) },
    };
}
