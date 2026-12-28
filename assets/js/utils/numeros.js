/** The numbers and dates of the screens: how money is written, typed and rounded. */
/** Two decimals and comma thousands. */
export const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** A number typed with thousands commas. */
export const parseNumber = (texto) => {
    const valor = Number(String(texto ?? "").replace(/,/g, "").trim());
    return Number.isFinite(valor) ? valor : 0;
};

/** Two-decimal rounding, as the server compares values. */
export const round2 = (valor) => Math.round(Number(valor || 0) * 100) / 100;

/**
 * @input handler of a money field: keeps digits and up to 2 decimals, puts
 * the thousands commas while the user types and keeps the caret after the
 * same digit. Returns the formatted text, for the field's model.
 *
 * @param {InputEvent} evento
 * @returns {string}
 */
export function enMiles(evento) {
    const input = evento.target;
    const caret = input.selectionStart ?? input.value.length;
    const antes = input.value.slice(0, caret).replace(/[^\d.]/g, "").length;
    let limpio = input.value.replace(/[^\d.]/g, "");
    const punto = limpio.indexOf(".");
    if (punto >= 0) {
        limpio = limpio.slice(0, punto + 1) + limpio.slice(punto + 1).replace(/\./g, "").slice(0, 2);
    }
    const [entero, decimales] = limpio.split(".");
    let texto = entero.replace(/^0+(?=\d)/, "").replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    if (decimales !== undefined) {
        texto += "." + decimales;
    }
    input.value = texto;
    let posicion = 0;
    for (let contados = 0; posicion < texto.length && contados < antes; posicion++) {
        if (texto[posicion] !== ",") {
            contados++;
        }
    }
    if (document.activeElement === input) {
        input.setSelectionRange(posicion, posicion);
    }
    return texto;
}

/** d/m/Y of a Y-m-d date. */
export const dmy = (fecha) => (fecha ? fecha.split("-").reverse().join("/") : "");
