import assert from "node:assert/strict";
import test from "node:test";

globalThis.window = { Stylebook: {} };
globalThis.Vue = { computed: () => ({}), ref: (value) => ({ value }), reactive: (value) => value };
globalThis.document = { getElementById: () => ({ textContent: JSON.stringify({ url: "http://x", actions: [], screen: {} }) }) };
const { aplanar, enlace, opcionesDeAlertas, parte } = await import("../../assets/js/Contratacion/ReporteContratos/comun.js");

test("las listas viajan con índice y una vacía no viaja", () => {
    assert.deepEqual(aplanar({ texto: "a", tipo: ["1", "4"], alerta: [] }), { texto: "a", "tipo[0]": "1", "tipo[1]": "4" });
});

test("una alerta elegida que quedó sin contratos sigue en la lista, para poder quitarla", () => {
    const opciones = opcionesDeAlertas([{ nombre: "Sin supervisor", cantidad: 3, explicacion: "x" }], ["Sin supervisor", "Número repetido"]);
    assert.deepEqual(opciones.map(({ label }) => label), ["Sin supervisor (3)", "Número repetido (0)"]);
});

test("la parte de un total, y nada si no hay total", () => {
    assert.equal(parte(1, 3), 33.3);
    assert.equal(parte(5, 0), null);
});

test("el enlace lleva la vigencia solo si la tiene", () => {
    assert.equal(enlace("cdp/ver", 5, "2026"), "http://x/cdp/ver/5?vigencia=2026");
    assert.equal(enlace("egresos/ver", 7), "http://x/egresos/ver/7");
});
