/**
 * Lo que comparten las ventanas de Cambiar de cargo, Renovar y Retirar: revisan, guardan y
 * señalan el campo que el servidor no aceptó. Las reglas están en NovedadContratoRecorder.
 */
import { alert, page } from "../../../../../stylebook/index.js";
import { faltantes } from "../../../../../Parametrizacion/Nomina/comun/guardar.js";
import { api } from "../contrato.js";

const { computed, ref } = Vue;

export const propsVentana = {
    modelValue: { type: Boolean, required: true },
    /** ContratoReader::leer(), con su `historial`. */
    guardado: { type: Object, required: true },
};

/** El día siguiente (Y-m-d). */
export function siguienteDia(fecha) {
    const [anio, mes, dia] = fecha.split("-").map(Number);
    return new Date(Date.UTC(anio, mes - 1, dia + 1)).toISOString().slice(0, 10);
}

/**
 * @param {string} accion  la ruta que la guarda
 * @param {{reglas: () => Array, datos: () => object}} parametro  reglas, como las de faltantes()
 */
export function useNovedad(accion, { reglas, datos }) {
    const isRevisado = ref(false);
    const isGuardando = ref(false);
    const rechazado = ref({});

    return {
        isGuardando,
        errores: computed(() => ({ ...(isRevisado.value ? faltantes(reglas()) : {}), ...rechazado.value })),
        reiniciar() {
            isRevisado.value = false;
            rechazado.value = {};
        },
        /** @returns {Promise<string>}  el mensaje, o vacío si no se guardó */
        async guardar() {
            isRevisado.value = true;
            rechazado.value = {};
            if (isGuardando.value || Object.keys(faltantes(reglas())).length) {
                return "";
            }
            isGuardando.value = true;
            const respuesta = await api.post(accion, { id: page.screen.id, datos: JSON.stringify(datos()) });
            isGuardando.value = false;
            if (respuesta.status) {
                return respuesta.msg;
            }
            if (respuesta.campo) {
                rechazado.value = { [respuesta.campo]: respuesta.msg };
            } else {
                await alert({ title: "No se guardó", message: respuesta.msg, tone: "danger" });
            }
            return "";
        },
    };
}
