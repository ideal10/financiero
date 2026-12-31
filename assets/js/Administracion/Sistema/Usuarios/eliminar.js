/** The deletion of a user, the same from Buscar and from the form. */
import { alert, confirm } from "../../../stylebook/index.js";
import { api } from "./usuarios.js";

/**
 * @param {number} id
 * @param {object} datos  the answer of `datos`
 * @returns {Promise<boolean>} whether it was deleted
 */
export async function eliminarUsuario(id, { usuario, administrador, propio, firmas, registros }) {
    if (administrador || propio) {
        alert({ title: "No se puede eliminar", message: propio ? "Es su propio usuario." : "Es el administrador principal.", tone: "warning" });
        return false;
    }
    const vigentes = firmas.filter(({ vigente }) => vigente).length;
    const message = [
        `Usuario ${usuario.usuario}, documento ${usuario.documento}.`,
        "Es una eliminación definitiva: no podrá volver a entrar y no se puede deshacer.",
        vigentes ? `Firma ${vigentes === 1 ? "1 documento vigente" : `${vigentes} documentos vigentes`}: asigne antes a otra persona en Firmas pdf.` : "",
        registros ? `${registros === 1 ? "Su registro de Auditoría se conserva" : `Sus ${registros.toLocaleString("en-US")} registros de Auditoría se conservan`}, con su nombre.` : "",
        "Si solo quiere que no entre, déjelo inactivo.",
    ].filter(Boolean).join(" ");
    if (!await confirm({ title: `¿Eliminar definitivamente a ${usuario.nombre}?`, message, tone: "danger", confirmText: "Eliminar el usuario" })) {
        return false;
    }
    const respuesta = await api.post("eliminar", { id });
    if (!respuesta.status) {
        alert({ title: "No se eliminó", message: respuesta.msg, tone: "danger" });
        return false;
    }
    await alert({ title: respuesta.msg, tone: "success" });
    return true;
}
