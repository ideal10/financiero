/**
 * Los datos de Variables generales: sus campos, lo que hace falta para guardar y cómo se guardan.
 * Reglas: docs/es/gestion-humana/variables-generales.md; las revisa otra vez
 * VariablesGenerales::fromInput().
 */
import { alert, server } from "../../../stylebook/index.js";

export const api = server("parametrizacion/nomina/generales");

/** Cada campo con el concepto de su norma, si no se llama igual. Los tres de la bonificación salen de una: va en el primero. */
export const GRUPOS = [
    { titulo: "Valores del año", campos: [
        { campo: "uvt", nombre: "UVT", requerido: true },
        { campo: "salario", nombre: "Salario mínimo", requerido: true },
        { campo: "base_fondo", nombre: "Base del fondo de solidaridad" },
        { campo: "horas_mensuales", nombre: "Horas mensuales", tipo: "entero", requerido: true },
    ] },
    { titulo: "Auxilios", campos: [
        { campo: "transporte", nombre: "Auxilio de transporte" },
        { campo: "base_transporte", nombre: "Tope para auxilio de transporte" },
        { campo: "alimentacion", nombre: "Subsidio de alimentación" },
        { campo: "base_alimentacion", nombre: "Tope para subsidio de alimentación" },
    ] },
    { titulo: "Bonificación por servicios", campos: [
        { campo: "tope_bonificacion", nombre: "Tope mensual", norma: "bonificacion_servicios", ancho: true },
        { campo: "bonificacion_menor", nombre: "Porcentaje hasta el tope", tipo: "porcentaje", norma: null },
        { campo: "bonificacion_mayor", nombre: "Porcentaje si pasa del tope", tipo: "porcentaje", norma: null },
    ] },
    { titulo: "Vacaciones", campos: [
        { campo: "dias_recreacion", nombre: "Días de bonificación de recreación", tipo: "entero", norma: "bonificacion_recreacion" },
    ] },
].map((grupo) => ({ ...grupo, campos: grupo.campos.map((dato) => ({ tipo: "pesos", requerido: false, norma: dato.campo, ...dato })) }));

const VALORES = GRUPOS.flatMap(({ campos }) => campos);

export const TERCEROS = { arl: "ARL", ccf: "Caja de compensación", icbf: "ICBF", sena: "SENA", esap: "ESAP", inst: "Institutos técnicos" };

const porCampo = (campos, valor) => Object.fromEntries(campos.map((campo) => [campo, valor(campo)]));

export const formularioVacio = () => ({
    vigencia: String(new Date().getFullYear() + 1),
    ...porCampo(VALORES.map(({ campo }) => campo), () => null),
    ...porCampo(Object.keys(TERCEROS), () => null),
});

export const formularioDesdeServidor = (registro) => ({
    vigencia: String(registro.vigencia),
    ...porCampo(VALORES.map(({ campo }) => campo), (campo) => registro[campo]),
    ...porCampo(Object.keys(TERCEROS), (campo) => (registro[campo].code ? registro[campo] : null)),
});

const paraServidor = (form) => ({ ...form, ...porCampo(Object.keys(TERCEROS), (campo) => form[campo]?.code) });

/** El mensaje de cada campo que falta. */
export const faltantesDe = (form) => Object.fromEntries([
    ["vigencia", "Escriba la vigencia con cuatro cifras", !/^20\d{2}$/.test(form.vigencia)],
    ...VALORES.filter(({ requerido }) => requerido).map(({ campo }) => [campo, "Debe ser mayor que cero", !(Number(form[campo]) > 0)]),
    ...Object.keys(TERCEROS).map((campo) => [campo, "Escoja el tercero", !form[campo]]),
].filter(([, , falta]) => falta));

/**
 * Los errores a la vista: lo que falta, después del primer intento de guardar, y el campo que el
 * servidor no aceptó, hasta que cambie.
 */
export function useGuardar(form) {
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
