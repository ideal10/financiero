/** Los niveles salariales: sus datos y lo que hace falta para guardar. Reglas: docs/es/gestion-humana/nivel-salarial.md; las revisa NivelSalarial::fromInput(). */
import { server } from "../../../stylebook/index.js";
import { nuevaFila, sinId } from "../comun/filas.js";
import { faltantes } from "../comun/guardar.js";

export const anioActual = () => String(new Date().getFullYear());

export const isAnio = (texto) => /^20\d{2}$/.test(texto);

/** El que sigue al último registrado. */
export function siguienteAnio(valores) {
    const ultimo = Math.max(0, ...valores.map(({ vigencia }) => Number(vigencia) || 0));
    return nuevaFila({ vigencia: ultimo > 0 ? String(ultimo + 1) : anioActual(), valor: null });
}

export const NIVEL = {
    api: server("parametrizacion/nomina/nivel-salarial"),
    el: "el nivel salarial", plural: "niveles salariales", icono: "chart",
    vacio: () => ({ nombre: "", valores: [nuevaFila({ vigencia: anioActual(), valor: null })] }),
    desdeServidor: ({ nombre, valores }) => ({ nombre, valores: valores.map(({ vigencia, valor }) => nuevaFila({ vigencia: String(vigencia), valor })) }),
    paraServidor: ({ nombre, valores }) => ({ nombre, valores: JSON.stringify(valores.map(sinId)) }),
    faltantesDe: (form) => faltantes([
        ["nombre", "Escriba el nombre", form.nombre.trim() === ""],
        ["valores", "Escriba el año y el salario de cada fila.", !form.valores.length || form.valores.some(({ vigencia, valor }) => !isAnio(vigencia) || !(valor > 0))],
    ]),
};
