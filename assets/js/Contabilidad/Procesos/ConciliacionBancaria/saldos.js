/** The arithmetic of the switches, apart from the screen. */
import { round2 } from "../../../utils/numeros.js";

/** A difference from 0 up to this many pesos counts as none; a negative one does not (ConciliacionCalculator). */
const TOLERANCIA = 1;

const sumar = (filas, campo) => round2(filas.reduce((suma, fila) => suma + fila[campo], 0));

/**
 * The balances with the switches as they are on screen.
 *
 * @param {object[]} filas  the vouchers (ConciliacionEntry)
 * @param {number} saldoFinal  the closing balance of the books
 * @param {number} saldoExtracto  the balance of the bank statement
 */
export function calcularSaldos(filas, saldoFinal, saldoExtracto) {
    const conciliadas = filas.filter(({ is_checked: isMarcada }) => isMarcada);
    const pendientes = filas.filter(({ is_checked: isMarcada }) => !isMarcada);
    const debitoPendiente = sumar(pendientes, "debit");
    const creditoPendiente = sumar(pendientes, "credit");
    const calculado = round2(saldoFinal - debitoPendiente + creditoPendiente);
    const diferencia = round2(saldoExtracto - calculado);
    const isSinDiferencia = diferencia >= 0 && diferencia <= TOLERANCIA;

    return {
        debitoPendiente, creditoPendiente,
        debitoConciliado: sumar(conciliadas, "debit"),
        creditoConciliado: sumar(conciliadas, "credit"),
        calculado, isSinDiferencia,
        diferencia: isSinDiferencia ? 0 : diferencia,
    };
}
