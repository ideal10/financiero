/**
 * Las gráficas de documentos expedidos por mes de los reportes de compromisos
 * y de disponibilidades, sobre `meses` de su respuesta (ver ExpedidosPorMes en
 * modules/Presupuesto/ConsolidadoRp), para el componente Grafica.
 */
const numero = new Intl.NumberFormat("es-CO", { maximumFractionDigits: 0 });
const enMillones = (valor) => "$" + numero.format(valor / 1000000) + " M";

/** Una línea por mes, con el valor de cada punto encima. */
const lineaPorMes = (meses, campo, etiqueta, corto, completo) => ({
    tipo: "line",
    datos: {
        labels: meses.map((mes) => mes.mes),
        datasets: [{ label: etiqueta, data: meses.map((mes) => mes[campo]), borderColor: "#004aad", backgroundColor: "#004aad", lineTension: 0, fill: false }],
    },
    opciones: {
        legend: { display: false },
        layout: { padding: { top: 20, right: 24 } },
        scales: { yAxes: [{ ticks: { beginAtZero: true, callback: corto } }] },
        tooltips: { callbacks: { label: (punto) => etiqueta + ": " + completo(punto.yLabel) } },
        plugins: { datalabels: { display: true, anchor: "end", align: "top", color: "#1e293b", font: { size: 10 }, formatter: corto } },
    },
});

/** Cuántos documentos ("RP" o "CDP") se expidieron cada mes y por cuánto. */
export const graficasPorMes = (meses, documento) => ({
    cantidad: lineaPorMes(meses, "cantidad", documento + " expedidos", (valor) => (Number.isInteger(valor) ? numero.format(valor) : ""), (valor) => numero.format(valor)),
    valor: lineaPorMes(meses, "valor", "Valor expedido", enMillones, (valor) => "$" + numero.format(valor)),
});

export const totalExpedido = (meses) => {
    const suma = (campo) => meses.reduce((total, mes) => total + mes[campo], 0);
    return { cantidad: suma("cantidad"), valor: suma("valor") };
};

const cargarScript = (ruta) => new Promise((resolver) => {
    const script = document.createElement("script");
    script.src = base_url + "/" + ruta;
    script.onload = resolver;
    script.onerror = resolver;
    document.head.appendChild(script);
});

/** Chart.js 2 y su plugin de etiquetas, globales: Vue no ejecuta los <script> de la vista. */
export async function cargarChart() {
    await cargarScript("node_modules/chart.js/dist/Chart.min.js");
    await cargarScript("node_modules/chartjs-plugin-datalabels/dist/chartjs-plugin-datalabels.min.js");
}
