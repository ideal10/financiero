/**
 * Las configuraciones de Chart.js 2 de la ejecución por dependencia, una
 * función por gráfica de la pantalla legacy, sobre lo que devuelve
 * gastos/graficas (ver GraficasEjecucion y Predicciones\* en
 * modules/Presupuesto/EjecucionGastosDependencia). Cada una devuelve
 * { tipo, datos, opciones } para el componente de grafica.js.
 */
export const COLORES = {
    definitivo: "#004aad",
    disponibilidad: "#99ddff",
    compromisos: "#00bc7d",
    obligaciones: "#f8ba00",
    pagos: "#dc3545",
    restante: "#cccccc",
    adicion: "#198754",
    reduccion: "#dc3545",
    proyectado: "#94a3b8",
};

const dinero = new Intl.NumberFormat("es-CO", { maximumFractionDigits: 0 });
const compacto = new Intl.NumberFormat("es-CO", { notation: "compact", maximumFractionDigits: 1 });

/** Los ejes de valores en pesos abreviados y las etiquetas emergentes en pesos. */
export const ejeDinero = (horizontal = false) => {
    const eje = [{ ticks: { beginAtZero: true, callback: (valor) => "$" + compacto.format(valor) } }];
    return {
        scales: horizontal ? { xAxes: eje } : { yAxes: eje },
        tooltips: {
            callbacks: {
                label: (item, data) => (data.datasets[item.datasetIndex].label ? data.datasets[item.datasetIndex].label + ": " : "") + "$" + dinero.format(horizontal ? item.xLabel : item.yLabel),
            },
        },
    };
};

/** Las dona con el porcentaje de cada parte en la etiqueta. */
export const dona = (etiquetas, valores, colores) => ({
    tipo: "doughnut",
    datos: { labels: etiquetas, datasets: [{ data: valores.map((valor) => Math.max(0, valor)), backgroundColor: colores }] },
    opciones: {
        cutoutPercentage: 60,
        tooltips: { callbacks: { label: (item, data) => data.labels[item.index] + ": $" + dinero.format(data.datasets[0].data[item.index]) } },
        plugins: {
            datalabels: {
                display: true,
                color: "#1e293b",
                formatter: (valor, contexto) => {
                    const total = contexto.dataset.data.reduce((suma, dato) => suma + dato, 0);
                    return total ? Math.round((valor / total) * 100) + " %" : "";
                },
            },
        },
    },
});

export const acumular = (valores) => {
    let suma = 0;
    return valores.map((valor) => (suma += valor));
};

/** Definitivo, compromisos, obligaciones y pagos del rango (barras horizontales). */
export function resumenEjecucion(gastos) {
    return {
        tipo: "horizontalBar",
        datos: {
            labels: ["Definitivo", "Compromisos", "Obligaciones", "Pagos"],
            datasets: [{ label: "", data: [gastos.definitivo, gastos.compromisos_actual, gastos.obligacion, gastos.pagos], backgroundColor: [COLORES.definitivo, COLORES.compromisos, COLORES.obligaciones, COLORES.pagos] }],
        },
        opciones: { legend: { display: false }, ...ejeDinero(true) },
    };
}

/** Compromisos netos, obligaciones y pagos de cada mes. */
export function ejecucionMensual(mensual) {
    return {
        tipo: "bar",
        datos: {
            labels: mensual.map((mes) => mes.nombre),
            datasets: [
                { label: "Compromisos", data: mensual.map((mes) => mes.gastos.compromisos_actual), backgroundColor: COLORES.compromisos },
                { label: "Obligaciones", data: mensual.map((mes) => mes.gastos.obligacion), backgroundColor: COLORES.obligaciones },
                { label: "Pagos", data: mensual.map((mes) => mes.gastos.pagos), backgroundColor: COLORES.pagos },
            ],
        },
        opciones: ejeDinero(),
    };
}

export function comprometidoRestante(gastos) {
    return dona(["Comprometido", "Por comprometer"], [gastos.compromisos_actual, gastos.saldo_por_comprometer], [COLORES.compromisos, COLORES.restante]);
}

export function obligadoRestante(gastos) {
    return dona(["Obligado", "Por obligar"], [gastos.obligacion, gastos.definitivo - gastos.obligacion], [COLORES.obligaciones, COLORES.restante]);
}

/** Los compromisos por ejecutar (comprometido sin obligar) contra el resto del definitivo. */
export function reserva(gastos) {
    return dona(["Compromisos por ejecutar", "Resto del definitivo"], [gastos.saldo_por_obligar, gastos.definitivo - gastos.saldo_por_obligar], [COLORES.obligaciones, COLORES.restante]);
}

/** Compromisos, obligaciones y pagos acumulados mes a mes contra el definitivo acumulado. */
export function tendenciaAcumulada(mensual) {
    return {
        tipo: "line",
        datos: {
            labels: mensual.map((mes) => mes.nombre),
            datasets: [
                { label: "Definitivo", data: mensual.map((mes) => mes.gastos.definitivo), borderColor: COLORES.definitivo, fill: false, borderDash: [6, 4] },
                { label: "Compromisos", data: acumular(mensual.map((mes) => mes.gastos.compromisos_actual)), borderColor: COLORES.compromisos, fill: false },
                { label: "Obligaciones", data: acumular(mensual.map((mes) => mes.gastos.obligacion)), borderColor: COLORES.obligaciones, fill: false },
                { label: "Pagos", data: acumular(mensual.map((mes) => mes.gastos.pagos)), borderColor: COLORES.pagos, fill: false },
            ],
        },
        opciones: ejeDinero(),
    };
}

/** Una sola serie mensual (compromisos, obligaciones o pagos), como las tendencias simples de la legacy. */
export function tendenciaSimple(mensual, clave, etiqueta, color) {
    return {
        tipo: "line",
        datos: { labels: mensual.map((mes) => mes.nombre), datasets: [{ label: etiqueta, data: mensual.map((mes) => mes.gastos[clave]), borderColor: color, backgroundColor: color + "33", fill: true }] },
        opciones: ejeDinero(),
    };
}

/** El ritmo de pago: pagos acumulados contra el definitivo. */
export function ritmoPagos(mensual) {
    return {
        tipo: "line",
        datos: {
            labels: mensual.map((mes) => mes.nombre),
            datasets: [
                { label: "Definitivo", data: mensual.map((mes) => mes.gastos.definitivo), borderColor: COLORES.definitivo, fill: false, borderDash: [6, 4] },
                { label: "Pagos acumulados", data: acumular(mensual.map((mes) => mes.gastos.pagos)), borderColor: COLORES.pagos, backgroundColor: COLORES.pagos + "33", fill: true },
            ],
        },
        opciones: ejeDinero(),
    };
}

/** Adiciones y reducciones de cada mes. */
export function modificaciones(mensual) {
    return {
        tipo: "bar",
        datos: {
            labels: mensual.map((mes) => mes.nombre),
            datasets: [
                { label: "Adiciones", data: mensual.map((mes) => mes.gastos.adicion), backgroundColor: COLORES.adicion },
                { label: "Reducciones", data: mensual.map((mes) => mes.gastos.reduccion), backgroundColor: COLORES.reduccion },
            ],
        },
        opciones: ejeDinero(),
    };
}

/** Definitivo, compromisos, obligaciones y pagos de los sectores de inversión. */
export function sectores(lista, tipo = "bar") {
    const serie = (etiqueta, clave, color) => ({ label: etiqueta, data: lista.map((sector) => sector[clave]), backgroundColor: tipo == "bar" ? color : color + "33", borderColor: color, fill: false });
    return {
        tipo,
        datos: {
            labels: lista.map((sector) => sector.codigo + " " + sector.nombre),
            datasets: [
                serie("Definitivo", "definitivo", COLORES.definitivo),
                serie("Compromisos", "compromisos", COLORES.compromisos),
                serie("Obligaciones", "obligacion", COLORES.obligaciones),
                serie("Pagos", "pagos", COLORES.pagos),
            ],
        },
        opciones: { ...ejeDinero(), scales: { xAxes: [{ ticks: { callback: (etiqueta) => (etiqueta.length > 22 ? etiqueta.slice(0, 22) + "…" : etiqueta) } }], ...ejeDinero().scales } },
    };
}

/** Un sector: sus cuatro valores en barras. */
export function sector(dato) {
    return {
        tipo: "bar",
        datos: {
            labels: ["Definitivo", "Compromisos", "Obligaciones", "Pagos"],
            datasets: [{ label: dato.nombre, data: [dato.definitivo, dato.compromisos, dato.obligacion, dato.pagos], backgroundColor: [COLORES.definitivo, COLORES.compromisos, COLORES.obligaciones, COLORES.pagos] }],
        },
        opciones: { legend: { display: false }, ...ejeDinero() },
    };
}

/** Los doce meses del año: los completos y los proyectados (línea punteada). */
export function mesesCriticos(meses) {
    const serie = (etiqueta, clave, color) => [
        { label: etiqueta, data: meses.map((mes) => (mes.tipo == "Historico" ? mes[clave] : null)), borderColor: color, fill: false, spanGaps: false },
        { label: etiqueta + " proyectado", data: meses.map((mes, i) => (mes.tipo == "Proyectado" || meses[i + 1]?.tipo == "Proyectado" ? mes[clave] : null)), borderColor: color, borderDash: [6, 4], fill: false },
    ];
    return {
        tipo: "line",
        datos: {
            labels: meses.map((mes) => mes.nombre_mes),
            datasets: [...serie("Compromisos", "compromisos", COLORES.compromisos), ...serie("Obligaciones", "obligaciones", COLORES.obligaciones), ...serie("Pagos", "pagos", COLORES.pagos)],
        },
        opciones: ejeDinero(),
    };
}

/** La brecha entre recaudo y compromisos estimados al cierre por fuente. */
export function desequilibrio(filas) {
    return {
        tipo: "horizontalBar",
        datos: {
            labels: filas.map((fila) => fila.codigo),
            datasets: [{ label: "Brecha", data: filas.map((fila) => fila.brecha), backgroundColor: filas.map((fila) => (fila.brecha < 0 ? COLORES.pagos : COLORES.compromisos)) }],
        },
        opciones: { legend: { display: false }, ...ejeDinero(true) },
    };
}

/** El balance de cada fuente si el recaudo cambia 5, 10 o 15 %. */
export function escenarios(filas, prefijo) {
    const etiquetas = prefijo == "reduccion" ? ["Actual", "-5 %", "-10 %", "-15 %"] : ["Actual", "+5 %", "+10 %", "+15 %"];
    const paleta = ["#004aad", "#00bc7d", "#f8ba00", "#dc3545", "#7c3aed", "#0891b2", "#ea580c", "#64748b"];
    return {
        tipo: "line",
        datos: {
            labels: etiquetas,
            datasets: filas.map((fila, i) => ({
                label: fila.codigo,
                data: [fila.balance_actual, fila[prefijo + "_5"], fila[prefijo + "_10"], fila[prefijo + "_15"]],
                borderColor: paleta[i % paleta.length],
                fill: false,
            })),
        },
        opciones: ejeDinero(),
    };
}

/** El puntaje z de cada anomalía (fuente, tipo y mes). */
export function anomalias(filas) {
    return {
        tipo: "horizontalBar",
        datos: {
            labels: filas.map((fila) => fila.codigo + " · " + fila.tipo + " · " + fila.nombre_mes),
            datasets: [{ label: "Puntaje z", data: filas.map((fila) => fila.z_score), backgroundColor: filas.map((fila) => (Math.abs(fila.z_score) >= 4 ? COLORES.pagos : Math.abs(fila.z_score) >= 3 ? COLORES.obligaciones : COLORES.disponibilidad)) }],
        },
        opciones: { legend: { display: false } },
    };
}

/** Los meses que le quedan a cada fuente antes de agotar su saldo. */
export function agotamiento(filas) {
    const disponibles = filas.filter((fila) => fila.disponible);
    return {
        tipo: "horizontalBar",
        datos: {
            labels: disponibles.map((fila) => fila.codigo),
            datasets: [{ label: "Meses estimados", data: disponibles.map((fila) => fila.meses_estimados), backgroundColor: disponibles.map((fila) => (fila.meses_estimados <= 3 ? COLORES.pagos : fila.meses_estimados <= 6 ? COLORES.obligaciones : COLORES.compromisos)) }],
        },
        opciones: { legend: { display: false }, tooltips: { callbacks: { label: (item) => disponibles[item.index].fecha_agotamiento + " (" + item.xLabel + " meses)" } } },
    };
}
