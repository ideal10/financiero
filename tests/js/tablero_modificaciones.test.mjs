import assert from "node:assert/strict";
import { test } from "node:test";
import { modificaciones } from "../../assets/js/Presupuesto/Reportes/Graficos/configuraciones.js";

test("los traslados se ven aunque el crédito y el contracrédito sean iguales", () => {
    const { datos, tabla } = modificaciones(
        { inicial: 1000, adicion: 200, reduccion: 50, definitivo: 1150 },
        { inicial: 1000, adicion: 200, reduccion: 50, credito: 300, contracredito: 300, definitivo: 1150 },
    );
    const [ingresos, gastos] = datos.datasets.map(({ data }) => data);

    assert.deepEqual(gastos, [[0, 1000], [1000, 1200], [1200, 1150], [1150, 1450], [1450, 1150], [0, 1150]]);
    assert.deepEqual(ingresos.slice(3, 5), [[1150, 1150], [1150, 1150]]);
    assert.deepEqual(tabla.filas.slice(3), [["Traslados crédito", "", "$300", ""], ["Traslados contracrédito", "", "-$300", ""], ["Definitivo", "$1.150", "$1.150", "$0"]]);
});
