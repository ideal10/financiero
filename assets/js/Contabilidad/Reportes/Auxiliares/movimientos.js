/** The entries of the vouchers, as the auxiliares that list them show them. */
export { COLUMNAS_COMPROBANTE, EnlaceComprobante, abrirComprobante } from "../comun/comprobante.js";

export const COLUMNAS_SALDO = [
    { key: "balance_before", label: "Saldo ant.", format: "money", fit: true },
    { key: "debit", label: "Débito", format: "money", fit: true },
    { key: "credit", label: "Crédito", format: "money", fit: true },
    { key: "balance_after", label: "Nuevo saldo", format: "money", fit: true },
];

/** The totals of the report, under the columns of its entries. */
export const totalesDe = ({ opening_balance, total_debits, total_credits, closing_balance }) => ({
    detail: "Totales", balance_before: opening_balance, debit: total_debits, credit: total_credits, balance_after: closing_balance,
});

/** The totals over the table, which does not show them while it has no rows: the account can have a balance all the same. */
export const saldosSinMovimientos = (reporte) => (reporte !== null && reporte.lineas.length === 0
    ? COLUMNAS_SALDO.map(({ key, label, format }) => ({ label, value: reporte.totales[key], format }))
    : []);
