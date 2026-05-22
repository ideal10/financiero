/**
    * Formatea un valor numérico a formato de moneda (USD).
    * @param {string|number} valor - Valor a formatear.
    * @returns {string} Valor formateado con símbolo $ y separadores de miles.
*/
export function viewFormatNumber(valor) {
    return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);  
}

export function parseDecimal(valor,decimales = 2){
    console.log(valor);
    if(valor != 0 && !isNaN(valor)){
        return valor.toFixed(decimales)
    }else{
        return 0.00;
    }
}

export function formatNumber(valor){
    valor = new String(valor);
    const [integerPart, decimalPart] = valor.split(".");

    const formattedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    return decimalPart !== undefined
    ? `$${formattedInteger}.${decimalPart}`
    : `$${formattedInteger}`;
}

export function openWindow(url){
    mypop=window.open(url,'',''); mypop.focus();
}

export function cleanFormatNumber(valor){
    valor = valor.replace(/[^0-9.]/g, "");
    return valor;
}

export function formatCode(codigo, patron, separador = ".") {
    let posicion = 0;
    let resultado = [];

    for (let longitud of patron) {
        resultado.push(codigo.substr(posicion, longitud));
        posicion += longitud;
    }

    return resultado.join(separador);
}