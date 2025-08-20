/**
    * Formatea un valor numérico a formato de moneda (USD).
    * @param {string|number} valor - Valor a formatear.
    * @returns {string} Valor formateado con símbolo $ y separadores de miles.
*/
export function viewFormatNumber(valor) {
    return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);  
}