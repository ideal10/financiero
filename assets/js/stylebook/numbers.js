/** Sums of money, with the rounding of the server. */
import { round2 } from "../utils/numeros.js";

export { round2 };

/** @param {{value: number}[]} rows */
export const sumOf = (rows) => round2(rows.reduce((sum, row) => sum + Number(row.value), 0));
