import assert from "node:assert/strict";
import { test } from "node:test";
import { COLORES, NEUTRO, colorDeUnion, coloresDeContratos } from "../../assets/js/Contratacion/comun/colores_cadena.js";

const nodo = (id, columna) => ({ id, columna });
const NODOS = [nodo("p", "Proyecto"), nodo("c1", "Contrato"), nodo("c2", "Contrato"), nodo("rp1", "RP"), nodo("rp2", "RP"), nodo("o1", "Obligación"), nodo("o2", "Obligación"), nodo("e2", "Egreso")];
const UNIONES = [["p", "c1"], ["p", "c2"], ["c1", "rp1"], ["c2", "rp2"], ["rp1", "o1"], ["rp2", "o2"], ["o2", "e2"]];
const colorear = (nodos, uniones) => uniones.map((union) => colorDeUnion(union, uniones, coloresDeContratos(nodos)));

test("cada contrato lleva su color del proyecto al egreso", () => {
    const [uno, dos] = COLORES;

    assert.deepEqual(colorear(NODOS, UNIONES), [uno, dos, uno, dos, uno, dos, dos]);
});

test("con un solo contrato las líneas siguen grises", () => {
    const uniones = [["p", "c1"], ["c1", "rp1"], ["rp1", "o1"]];

    assert.deepEqual(colorear(NODOS.filter(({ id }) => id !== "c2"), uniones), [NEUTRO, NEUTRO, NEUTRO]);
});

test("lo que comparten dos contratos no lleva el color de ninguno", () => {
    const uniones = [["c1", "rp1"], ["c2", "rp1"], ["rp1", "o1"]];

    assert.deepEqual(colorear(NODOS, uniones), [COLORES[0], COLORES[1], NEUTRO]);
});
