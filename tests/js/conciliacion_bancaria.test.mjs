import assert from "node:assert/strict";
import { test } from "node:test";
import { calcularSaldos } from "../../assets/js/Contabilidad/Procesos/ConciliacionBancaria/saldos.js";

const filas = [
    { is_checked: true, debit: 100.1, credit: 0 },
    { is_checked: false, debit: 50.2, credit: 0 },
    { is_checked: false, debit: 0, credit: 30 },
];

test("el extracto calculado quita los débitos y suma los créditos sin conciliar", () => {
    assert.deepEqual(calcularSaldos(filas, 1000, 1179.8), {
        debitoPendiente: 50.2, creditoPendiente: 30, debitoConciliado: 100.1, creditoConciliado: 0,
        calculado: 979.8, isSinDiferencia: false, diferencia: 200,
    });
});

test("una diferencia de 0 a 1 cuenta como ninguna, y una negativa no", () => {
    const de = (extracto) => { const { diferencia, isSinDiferencia } = calcularSaldos([], 100, extracto); return [diferencia, isSinDiferencia]; };

    assert.deepEqual(de(101), [0, true]);
    assert.deepEqual(de(101.01), [1.01, false]);
    assert.deepEqual(de(99.5), [-0.5, false]);
});
