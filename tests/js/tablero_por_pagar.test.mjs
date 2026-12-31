import assert from "node:assert/strict";
import { test } from "node:test";
import { porPagar } from "../../assets/js/Presupuesto/Reportes/Graficos/tablas.js";

test("cada obligación de la cuenta por pagar va con su enlace, y su saldo si son varias", () => {
    const columna = porPagar(() => "", (fila, { numero }) => (fila.entidad ? "" : "/ver/" + numero)).find(({ nombre }) => nombre === "Obligaciones");
    const varias = { entidad: "", obligaciones: [{ numero: "10", saldo: 300, nomina: false }, { numero: "4", saldo: null, nomina: true }] };

    assert.equal(columna.valor(varias), "10, Nómina 4");
    assert.deepEqual(columna.lista(varias), [{ texto: "10", enlace: "/ver/10", detalle: "$300" }, { texto: "Nómina 4", enlace: "/ver/4", detalle: "" }]);
    assert.deepEqual(columna.lista({ entidad: "Concejo", obligaciones: [{ numero: "7", saldo: 50, nomina: false }] }), [{ texto: "7", enlace: "", detalle: "" }]);
});
