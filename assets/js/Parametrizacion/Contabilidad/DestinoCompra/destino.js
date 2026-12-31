/**
 * Los destinos de compra y los de salida de almacén: sus datos y lo que hace falta para guardar.
 * Son dos listas con las mismas pantallas; el servidor dice cuál es (page.screen.ruta).
 * Reglas: docs/es/contabilidad/parametros-destino-compra.md; las revisa Destino::fromInput().
 */
import { page, server } from "../../../stylebook/index.js";
import { nuevaFila, sinId } from "../../Nomina/comun/filas.js";
import { faltantes } from "../../Nomina/comun/guardar.js";
import { escogida } from "../comun/cuentas.js";

/** Las dos listas, para pasar de una a otra en Buscar. */
export const LISTAS = [
    { value: "parametrizacion/contabilidad/destino-compra", label: "Compras" },
    { value: "parametrizacion/contabilidad/destino-salida-almacen", label: "Salidas de almacén" },
];

const { ruta, conFecha } = page.screen;
const [compras] = LISTAS;

export const rangoVacio = () => nuevaFila({ desde: null, hasta: null, fecha: "" });

/** El orden del plan de cuentas es el del texto: 1525 va antes de 152590. */
export const isAlReves = ({ desde, hasta }) => Boolean(desde && hasta) && hasta.code < desde.code;

export const DESTINO = {
    api: server(ruta), ruta, conFecha, conCero: true, icono: "box", el: "el destino",
    plural: ruta === compras.value ? "destinos de compra" : "destinos de salida de almacén",
    vacio: () => ({ nombre: "", rangos: [rangoVacio()] }),
    desdeServidor: ({ nombre, rangos }) => ({ nombre, rangos: rangos.map(({ desde, hasta, fecha }) => nuevaFila({ desde: escogida(desde), hasta: escogida(hasta), fecha })) }),
    paraServidor: ({ nombre, rangos }) => ({ nombre, rangos: JSON.stringify(rangos.map((rango) => ({ ...sinId(rango), desde: rango.desde?.code, hasta: rango.hasta?.code }))) }),
    faltantesDe: ({ nombre, rangos }) => faltantes([
        ["nombre", "Escriba el nombre", nombre.trim() === ""],
        ["rangos", "La última cuenta de una fila va antes de la primera.", rangos.some(isAlReves)],
        ["rangos", "Complete cada fila o quítela.", rangos.some(({ desde, hasta, fecha }) => !desde || !hasta || (conFecha && !fecha))],
    ]),
};
