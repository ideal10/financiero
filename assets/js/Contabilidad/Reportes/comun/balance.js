/** What the trial balance and the one by third party share. */

export const COLUMNAS_BALANCE = [
    { key: "code", label: "Código", nowrap: true, fit: true },
    { key: "name", label: "Cuenta" },
    { key: "opening_balance", label: "Saldo anterior", format: "money", fit: true },
    { key: "debits", label: "Débito", format: "money", fit: true },
    { key: "credits", label: "Crédito", format: "money", fit: true },
    { key: "closing_balance", label: "Saldo final", format: "money", fit: true },
];

export const NIVEL_INICIAL = "1";

/** The codes of a filter that takes several, as the address and the server have them. */
export const codigos = (texto) => texto.split(",").filter((codigo) => codigo !== "");

export const unirCodigos = (lista) => [...lista].sort().join(",");

/** Only the auxiliary accounts have a ledger to open. */
export const hayAuxiliares = (lineas) => lineas.some(({ auxiliary }) => auxiliary);

export const notaAuxiliares = ({ lineas }) => (hayAuxiliares(lineas)
    ? "Doble clic en una cuenta auxiliar para abrir su auxiliar con el mismo periodo."
    : "Para abrir el auxiliar de una cuenta, genere el balance en un nivel que muestre las cuentas auxiliares.");
