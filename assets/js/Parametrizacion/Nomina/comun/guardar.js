/** Lo que revisa y guarda un formulario de Nómina. El servidor revisa otra vez las reglas. */
import { alert } from "../../../stylebook/index.js";

/** Los mensajes de lo que falta, de una lista de [campo, mensaje, si falta]. */
export const faltantes = (reglas) => Object.fromEntries(reglas.filter(([, , falta]) => falta).map(([campo, mensaje]) => [campo, mensaje]));

/**
 * Los errores a la vista: lo que falta, después del primer intento de guardar, y el campo que el
 * servidor no aceptó, hasta que cambie.
 *
 * @param {object} form  reactivo; sus campos se llaman como los que nombra el servidor en `campo`
 * @param {{api: object, faltantesDe: (form) => object, paraServidor: (form) => object}} parametro
 */
export function useGuardar(form, { api, faltantesDe, paraServidor }) {
    const isRevisado = Vue.ref(false);
    const isGuardando = Vue.ref(false);
    const rechazado = Vue.ref(null);
    const errores = Vue.computed(() => ({
        ...(isRevisado.value ? faltantesDe(form) : {}),
        ...(rechazado.value && JSON.stringify(form[rechazado.value.campo]) === rechazado.value.valor ? { [rechazado.value.campo]: rechazado.value.msg } : {}),
    }));

    return {
        errores,
        /** @returns {Promise<{msg: string, id: number}|null>}  null si no se guardó, ya con su aviso */
        async guardar(id) {
            if (isGuardando.value) {
                return null;
            }
            isRevisado.value = true;
            if (Object.keys(faltantesDe(form)).length) {
                alert({ title: "No se puede guardar todavía", message: "Complete los campos señalados.", tone: "warning" });
                return null;
            }
            isGuardando.value = true;
            const respuesta = await api.post("guardar", { ...paraServidor(form), id });
            isGuardando.value = false;
            if (respuesta.status) {
                return respuesta;
            }
            rechazado.value = respuesta.campo ? { campo: respuesta.campo, valor: JSON.stringify(form[respuesta.campo]), msg: respuesta.msg } : null;
            alert({ title: "No se guardó", message: respuesta.msg, tone: "danger" });
            return null;
        },
    };
}
