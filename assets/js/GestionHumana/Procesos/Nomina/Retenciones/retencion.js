/**
 * Una retención en Crear y Ver: lo que se escoge y se escribe de cada persona, y la cuenta, que
 * hace el servidor (docs/es/gestion-humana/retencion.md).
 */
import { server, toDateInput } from "../../../../stylebook/index.js";
import { faltantes } from "../../../../Parametrizacion/Nomina/comun/guardar.js";
import { sumar } from "../Preliquidacion/preliquidacion.js";

const { reactive, ref, watch } = Vue;

export const api = server("gestion-humana/procesos/nomina/retenciones");

const enBlanco = (valor) => valor === "" || valor === null || valor === undefined;

/** Las guardadas antes de que existiera el cálculo no tienen calculada. */
export const esOtroValor = ({ calculada, retencion }) => calculada !== null && !enBlanco(retencion) && Number(retencion) !== Number(calculada);

export const totalRetenido = (filas) => sumar(filas, ({ retencion }) => Number(retencion) || 0);

/** Lo que lee el servidor. */
const escritas = (filas) => filas.map(({ documento, nombre, procedimiento, dependientes, vivienda, medicina, calculada, retencion, tipo_pago }) => ({
    documento, nombre, procedimiento, dependientes, vivienda: Number(vivienda) || 0, medicina: Number(medicina) || 0, calculada, retencion, tipo_pago,
}));

export const reglas = {
    api,
    faltantesDe: ({ preliquidacion, fecha, filas }) => faltantes([
        ["preliquidacion", "Escoja la preliquidación.", !preliquidacion],
        ["fecha", "Escriba la fecha.", !fecha],
        ["filas", "Escriba la retención de cada persona. Si no tiene, escriba 0.", filas.some(({ retencion }) => enBlanco(retencion))],
    ]),
    paraServidor: ({ preliquidacion, fecha, filas }) => ({ preliquidacion, fecha, filas: JSON.stringify(escritas(filas)) }),
};

export function useRetencion() {
    const form = reactive({ preliquidacion: null, fecha: toDateInput(new Date()), filas: [] });
    const normas = ref({});
    const preliquidaciones = ref([]);
    const isCalculando = ref(false);
    /** Por qué no se pudo calcular. */
    const rechazo = ref("");

    /** De qué depende la cuenta. */
    const base = () => JSON.stringify([form.preliquidacion, form.filas.map(({ procedimiento, dependientes, vivienda, medicina }) => [procedimiento, dependientes, Number(vivienda) || 0, Number(medicina) || 0])]);
    let calculada = base();
    let escogida = form.preliquidacion;
    let espera = null;
    let consulta = 0;
    let pendiente = Promise.resolve();

    async function calcular(actual) {
        const respuesta = await api.post("calcular", { preliquidacion: form.preliquidacion, filas: JSON.stringify(escritas(form.filas)) }, { quiet: true });
        // Solo cuenta la última consulta.
        if (actual !== consulta) {
            return;
        }
        isCalculando.value = false;
        rechazo.value = respuesta.status ? "" : respuesta.msg;
        if (!respuesta.status) {
            return;
        }
        form.filas = respuesta.filas.map((fila) => ({ propuesta: form.filas.find(({ documento }) => documento === fila.documento)?.propuesta ?? null, ...fila }));
        calculada = base();
    }

    function programar(demora) {
        clearTimeout(espera);
        const actual = ++consulta;
        rechazo.value = "";
        isCalculando.value = true;
        pendiente = new Promise((resolve) => { espera = setTimeout(() => calcular(actual).then(resolve), demora); });
        return pendiente;
    }

    watch(base, () => {
        if (form.preliquidacion !== escogida) {
            escogida = form.preliquidacion;
            form.filas = [];
            if (escogida) {
                programar(0);
            } else {
                consulta += 1;
                isCalculando.value = false;
                rechazo.value = "";
            }
        } else if (base() !== calculada && form.filas.length) {
            programar(400);
        }
    });

    const retencion = reactive({
        form, normas, preliquidaciones, isCalculando, rechazo,
        async cargarOpciones() {
            const respuesta = await api.post("opciones");
            if (respuesta.status) {
                normas.value = respuesta.normas;
                preliquidaciones.value = respuesta.preliquidaciones;
            }
            return respuesta;
        },
        /** Vuelve a leer los pagos: en otra pestaña se pudo cambiar la preliquidación. */
        actualizar: () => (form.filas.length && !isCalculando.value ? programar(0) : pendiente),
        /** Espera la cuenta que esté en curso y dice por qué no se pudo, si no se pudo. */
        async calculado() {
            await Vue.nextTick();
            while (isCalculando.value) {
                await pendiente;
            }
            return rechazo.value;
        },
        escrito: () => [form.preliquidacion, form.fecha, escritas(form.filas)],
        abrir({ preliquidacion, fecha }, filas) {
            escogida = preliquidacion;
            Object.assign(form, { preliquidacion, fecha, filas: filas.map((fila) => ({ ...fila })) });
            rechazo.value = "";
            calculada = base();
        },
    });

    return retencion;
}
