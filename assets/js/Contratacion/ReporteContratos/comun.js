/** Lo que comparten las partes del reporte de contratos (docs/es/contratacion/reporte-contratos.md). */
import { page } from "../../stylebook/index.js";

/** Los nombres con sus cifras, de ReporteContratos::CIFRAS, como columnas de dinero. */
export const columnasDe = (cifras, claves = Object.keys(cifras)) => claves.map((key) => ({ key, label: cifras[key], format: "money", sortable: true }));

/** Las listas van con índice ("tipo[0]"), como PHP las lee: así viajan igual en una consulta y en un archivo. */
export const aplanar = (filtros) => Object.fromEntries(Object.entries(filtros).flatMap(([clave, valor]) => (Array.isArray(valor) ? valor.map((uno, indice) => [`${clave}[${indice}]`, uno]) : [[clave, valor]])));

/** Las alertas para un <ui-combobox>, con cuántos contratos tiene cada una. Una elegida que quedó en cero sigue en la lista. */
export function opcionesDeAlertas(alertas, elegidas) {
    const faltan = elegidas.filter((nombre) => !alertas.some((alerta) => alerta.nombre === nombre)).map((nombre) => ({ nombre, cantidad: 0, explicacion: "" }));
    return [...alertas, ...faltan].map(({ nombre, cantidad, explicacion }) => ({ value: nombre, label: `${nombre} (${cantidad})`, description: explicacion }));
}

/** 25 de 100 → 25; null si no hay con qué comparar. */
export const parte = (valor, total) => (total ? Math.round((valor / total) * 1000) / 10 : null);

/** El enlace a un documento, que se abre en otra pestaña. */
export const enlace = (ruta, numero, vigencia = "") => `${page.url}/${ruta}/${encodeURIComponent(numero)}${vigencia ? `?vigencia=${encodeURIComponent(vigencia)}` : ""}`;
