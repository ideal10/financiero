/** Sends an entry to be saved; one the year already has is saved only when the user confirms it. */
import { alert, confirm } from "../../../stylebook/index.js";
import { api, paraServidor } from "./paa.js";

/**
 * @param {object} form
 * @param {object} datos  what goes with it: `vigencia` of a new one; `id` and `edit_reason` of one that exists
 * @returns {Promise<object|null>}  the answer, or null if it was not saved
 */
export async function guardarPaa(form, datos, aceptaRepetido = false) {
    const respuesta = await api.post("guardar", { ...paraServidor(form, aceptaRepetido), ...datos });
    if (respuesta.status) {
        await alert({ title: "PAA guardado", message: respuesta.msg, tone: "success" });
        return respuesta;
    }
    if (!respuesta.repetido) {
        await alert({ title: "No se guardó", message: respuesta.msg, tone: "danger" });
        return null;
    }
    return await confirm({ title: "Este PAA ya existe", message: `${respuesta.msg} Tiene la misma descripción y el mismo valor.`, tone: "warning", confirmText: "Guardar de todas formas" })
        ? guardarPaa(form, datos, true)
        : null;
}
