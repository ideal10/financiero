/** Tesorería > Recursos > Notas Bancarias: lo que comparten Buscar, el formulario y Ver (docs/es/tesoreria/codigos-notas-bancarias.md). */
import { alert, confirm, server, toast } from "../../../stylebook/index.js";

export const GASTO = "G";
export const INGRESO = "I";

export const api = server("tesoreria/recursos/notas-bancarias");

export const conNombre = ({ code, name }) => (code && name ? `${code} - ${name}` : code);

/** El estado para la ficha del código. */
export const estadoDe = ({ active }) => (active ? { label: "Activo", tone: "success" } : { label: "Inactivo", tone: "danger" });

/** Activa o desactiva, después de preguntar. @returns {Promise<boolean>} si cambió */
export async function cambiarEstado(codigo) {
    const isActivar = !codigo.active;
    const efecto = isActivar ? "Se podrá usar otra vez en las notas nuevas." : "Deja de ofrecerse en las notas nuevas; las guardadas no cambian. Puede volver a activarlo.";
    const isConfirmado = await confirm({
        title: isActivar ? "¿Activar este código?" : "¿Desactivar este código?", message: `${codigo.code} - ${codigo.name}. ${efecto}`,
        tone: isActivar ? "info" : "warning", confirmText: isActivar ? "Activar" : "Desactivar",
    });
    if (!isConfirmado) {
        return false;
    }
    const respuesta = await api.post("estado", { codigo: codigo.code, estado: isActivar ? "S" : "N" });
    if (!respuesta.status) {
        alert({ title: "No se cambió el estado", message: respuesta.msg, tone: "danger" });
        return false;
    }
    codigo.active = isActivar;
    toast.success(isActivar ? "Código activado" : "Código desactivado");
    return true;
}

/**
 * La ficha con las flechas. Los códigos son textos ("01") y la ficha lleva
 * números, así que el código completo va con el nombre.
 */
export function fichaDe(codigo, vecinos) {
    const numero = (code) => (/^\d+$/.test(code ?? "") ? Number(code) : null);
    return {
        label: "Código", number: numero(codigo.code), previous: numero(vecinos.previous), next: numero(vecinos.next), status: estadoDe(codigo),
        data: [
            { label: "Nombre", value: conNombre(codigo) },
            { label: "Tipo", value: codigo.type_label },
            { label: "Rige desde", value: codigo.settings?.year ?? "Sin configurar" },
        ],
    };
}

/** El código al que lleva la ficha: el vecino o el número escrito, si existe; si no, avisa y da null. */
export async function codigoDeFicha(numero, vecinos) {
    const vecino = [vecinos.previous, vecinos.next].find((code) => code !== null && Number(code) === numero);
    if (vecino) {
        return vecino;
    }
    const codigo = String(numero).padStart(2, "0");
    const respuesta = await api.post("datos", { codigo });
    if (!respuesta.status) {
        alert({ title: `Código ${codigo}`, message: respuesta.msg, tone: "warning" });
        return null;
    }
    return codigo;
}

/** Lo que está mal en lo guardado (CodigoNotaParametrizacion). Va en Ver y Editar, sobre los paneles. */
export const AdvertenciasCodigo = {
    props: { advertencias: { type: Object, required: true } },
    template: `
        <ui-alert v-if="advertencias.errores.length" tone="danger"><strong>Por corregir:</strong> {{ advertencias.errores.join(' ') }}</ui-alert>
        <ui-alert v-if="advertencias.avisos.length" tone="warning"><strong>Revise:</strong> {{ advertencias.avisos.join(' ') }}</ui-alert>`,
};
