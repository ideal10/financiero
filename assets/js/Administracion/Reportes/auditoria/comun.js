/**
 * Lo que comparten las partes de la pantalla de Auditoría: sus endpoints, los
 * avisos y cómo se escriben los datos.
 */
import { alert, formatMoney, formatNumber, page, server } from "../../../stylebook/index.js";

export const api = server("administracion/reportes/auditoria");

/** El detalle y el historial son GET, y server() solo envía POST. */
export async function leer(ruta) {
    try {
        const respuesta = await fetch(api.urlOf(ruta));
        return await respuesta.json();
    } catch {
        return { status: false, msg: "No se pudo comunicar con el servidor." };
    }
}

export const avisar = (mensaje) => alert({ title: "¡Atención!", message: mensaje, tone: "warning", confirmText: "Continuar" });

/** Chart.js, que se descarga una sola vez, busca la dirección de la aplicación en `base_url`. */
window.base_url = page.url;

/** Un entero con los separadores que eligió el usuario. */
export const numero = (cantidad) => formatNumber(cantidad, 0);

export const cuantos = (cantidad, uno, varios) => `${numero(cantidad)} ${cantidad === 1 ? uno : varios}`;

const OPERACIONES = { Crear: "Creación", Editar: "Edición", Anular: "Anulación", Eliminar: "Eliminación", Reversar: "Reversión", Reflejar: "Reflejo contable", Cerrar: "Cierre", Reabrir: "Reapertura", Exportar: "Exportación", "Sin clasificar": "Operación sin clasificar" };

/** "Editar" => "Edición" */
export const operacion = (accion) => OPERACIONES[accion] ?? accion;

/** "29/12/2026 09:27AM" => "29/12/2026 a las 09:27 a. m." */
export const momento = (fecha, separador = " a las ") => fecha.replace(/ (\d+:\d+)([AP])M$/, (_, hora, mitad) => `${separador}${hora} ${mitad.toLowerCase()}. m.`);

/** Un valor o un total que se guardó como número pelado ("8119000"), en pesos. */
export const valor = (nombre, texto) => (/^(valor|total)/i.test(nombre) && /^-?\d+(\.\d+)?$/.test(texto) ? formatMoney(Number(texto)) : texto);

/** Desde cuántos caracteres un dato no cabe al lado de otro y va en su propia fila. */
const TEXTO_LARGO = 45;
export const esLargo = (texto) => texto.length > TEXTO_LARGO;

/** Las columnas de <ui-table> para filas que son listas de celdas. Una fila puede traer más celdas que columnas ("|" escrito por el usuario): también se ven. */
export function columnasDe(nombres, filas, escribir = valor) {
    const cuantas = Math.max(nombres.length, ...filas.map((fila) => fila.length));
    return Array.from({ length: cuantas }, (_, i) => ({ key: String(i), label: nombres[i] ?? "", format: (celda) => escribir(nombres[i] ?? "", celda ?? "") }));
}
