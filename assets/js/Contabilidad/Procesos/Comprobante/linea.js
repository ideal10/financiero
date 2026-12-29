/** A line of the voucher: how the server writes it, what it lacks and what the lines add up to. */
import { formatMoney, round2, server, sumOf } from "../../../stylebook/index.js";

/** The endpoints of the screen. */
export const api = server("Contabilidad/Procesos/Comprobante");

let ultimoId = 0;

/** `id` only tells the rows of the table apart. */
export const nuevaLinea = (datos = {}) => ({ id: ++ultimoId, cuenta: null, tercero: null, centro: "", nombreCentro: "", detalle: "", debito: null, credito: null, ...datos });

/** A type or a cost center to choose from. */
export const opcionDe = (code, name) => ({ value: code, label: `${code} - ${name}` });

/** The server writes "code - name". */
const conCodigo = (code, texto) => ({ code, name: texto.slice(code.length + 3) });

/** ComprobanteScreenResponse::line() */
export const desdeServidor = (item) => nuevaLinea({
    cuenta: conCodigo(item.numero_cuenta, item.cuenta),
    tercero: conCodigo(item.documento, item.tercero),
    centro: item.centro_costo,
    nombreCentro: item.nombre_centro_costo,
    detalle: item.detalle,
    debito: Number(item.valor_debito),
    credito: Number(item.valor_credito),
});

/** ComprobanteScreenRequest::lines() */
export const paraServidor = ({ cuenta, tercero, centro, detalle, debito, credito }) => ({
    numero_cuenta: cuenta?.code ?? "", documento: tercero?.code ?? "", centro_costo: centro, detalle, valor_debito: String(debito ?? 0), valor_credito: String(credito ?? 0),
});

const suma = (lineas, lado) => sumOf(lineas.map((linea) => ({ value: linea[lado] })));

/** Above 0 it lacks credit; under 0, debit. */
export function totalesDe(lineas) {
    const debito = suma(lineas, "debito");
    const credito = suma(lineas, "credito");
    return { debito, credito, diferencia: round2(debito - credito) };
}

export function cuadreDe(diferencia) {
    return diferencia === 0
        ? { tone: "success", label: "Cuadrado" }
        : { tone: "warning", label: `${diferencia > 0 ? "Falta crédito" : "Falta débito"} ${formatMoney(Math.abs(diferencia))}` };
}

/** What a new line lacks. Only the screen checks it: the server and the template take a line without it. */
export const faltantes = ({ cuenta, tercero, centro, detalle, debito, credito }) => ({
    cuenta: cuenta ? "" : "Escoja la cuenta",
    tercero: tercero ? "" : "Escoja el tercero",
    centro: centro ? "" : "Escoja el centro de costo",
    detalle: detalle.trim() ? "" : "Escriba el detalle",
    valor: debito || credito ? "" : "Escriba el débito o el crédito",
});
