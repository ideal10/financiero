/** Lo que comparten las pantallas de Contratación (docs/es/contratacion/seguimiento.md). */
import { formatDate, formatMoney, page, server } from "../../stylebook/index.js";

export const api = server("contratacion/contratos");

export const abrirContrato = (id) => { window.open(api.urlOf(`ver/${id}`), "_blank"); };

/** @returns {{label: string, tone: string}} el estado para <ui-status> */
export const situacionDe = (clave) => page.screen.situaciones[clave] ?? { label: clave, tone: "neutral" };

/** 45.5 → "45,5 %"; sin dato, una raya. */
export const porciento = (valor) => (valor === null || valor === undefined ? "—" : `${String(valor).replace(".", ",")} %`);

export const pesos = (valor) => formatMoney(Number(valor) || 0);

/** Para los ejes y las etiquetas de una gráfica: "$ 1.250 M", en millones. */
export const pesosCortos = (valor) => {
    const millones = (Number(valor) || 0) / 1e6;
    return `$ ${millones.toLocaleString("es-CO", { maximumFractionDigits: Math.abs(millones) < 10 ? 1 : 0 })} M`;
};

export const diasTexto = (dias) => {
    if (dias === null || dias === undefined) {
        return "";
    }
    const cuantos = `${Math.abs(dias)} ${Math.abs(dias) === 1 ? "día" : "días"}`;
    return dias === 0 ? "Vence hoy" : dias > 0 ? `Faltan ${cuantos}` : `Hace ${cuantos}`;
};

export const recortar = (texto, largo) => (texto.length > largo ? `${texto.slice(0, largo - 1).trimEnd()}…` : texto);

export const fecha = (texto) => (texto ? formatDate(texto) : "—");

export const opcionesDe = (nombres) => Object.entries(nombres).map(([value, label]) => ({ value, label }));
