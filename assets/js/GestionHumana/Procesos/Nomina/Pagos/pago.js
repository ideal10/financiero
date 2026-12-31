/**
 * El pago de una preliquidación en Crear y Ver: lo calcula el servidor y aquí solo se escriben la
 * salud, la pensión y el fondo (docs/es/gestion-humana/liquidacion.md).
 */
import { page, server, toDateInput } from "../../../../stylebook/index.js";
import { faltantes } from "../../../../Parametrizacion/Nomina/comun/guardar.js";
import { sumar } from "../Preliquidacion/preliquidacion.js";

const { computed, reactive, ref, watch } = Vue;

export const api = server("gestion-humana/procesos/nomina/pagos");

export const NOMINA = "nomina";
export const RETROACTIVO = "retroactivo";
export const TIPOS = [{ value: NOMINA, label: "Nómina" }, { value: RETROACTIVO, label: "Retroactivo" }];

/** Los que se pueden escribir. */
export const APORTES = { valor_salud_empleado: "Salud", valor_pension_empleado: "Pensión", valor_fondo: "Fondo de solidaridad" };

export const ESTADOS = {
    solicitar: { label: "Pendiente de solicitud de CDP", tone: "warning" },
    aprobar: { label: "Pendiente de aprobar", tone: "warning" },
    aprobado: { label: "Aprobado", tone: "success" },
    anulado: { label: "Anulado", tone: "danger" },
};

export const descuentosDe = (fila) => Object.keys(APORTES).reduce((total, campo) => total + (Number(fila[campo]) || 0), fila.valor_retencion + fila.valor_descuento);

/** Lo que recibe por un pago. Los días de vacaciones ya se pagaron: solo cotizan. */
export const netoDe = (fila) => (fila.suma ? fila.total - descuentosDe(fila) : 0);

const totales = (filas) => {
    const suma = (campo) => sumar(filas, (fila) => Number(fila[campo]) || 0);
    return {
        total: sumar(filas, ({ total, suma: cuenta }) => (cuenta ? total : 0)),
        valor_ibc: suma("valor_ibc"),
        ...Object.fromEntries(Object.keys(APORTES).map((campo) => [campo, suma(campo)])),
        valor_retencion: suma("valor_retencion"),
        valor_descuento: suma("valor_descuento"),
        descuentos: sumar(filas, descuentosDe),
        neto: sumar(filas, netoDe),
    };
};

/** Lo que revisa AjustesManuales: con qué pago se vio y qué se escribió. */
const escritas = (filas) => filas.map(({ type, documento, tipo_pago, nombre, total, valor_ibc, ...fila }) => ({
    type, documento, tipo_pago, nombre, total, valor_ibc, ...Object.fromEntries(Object.keys(APORTES).map((campo) => [campo, fila[campo] === "" ? 0 : fila[campo]])),
}));

export const reglas = {
    api,
    faltantesDe: ({ preliquidacion, fecha }) => faltantes([
        ["preliquidacion", "Escoja la preliquidación.", !preliquidacion],
        ["fecha", "Escriba la fecha.", !fecha],
    ]),
    paraServidor: ({ preliquidacion, tipo, fecha, filas }) => ({ preliquidacion, tipo, fecha, filas: JSON.stringify(escritas(filas)) }),
};

const VACIO = { filas: [], descuentos: [], aportes: [], avisos: [], sin_descontar: 0 };

export function usePago() {
    const form = reactive({ tipo: page.screen.tipo ?? NOMINA, preliquidacion: null, fecha: toDateInput(new Date()), filas: [] });
    const opciones = ref({ preliquidaciones: {}, normas: {} });
    const calculado = ref(VACIO);
    const isCalculando = ref(false);
    /** Por qué no se pudo calcular. */
    const rechazo = ref("");
    let consulta = 0;

    async function calcular() {
        const actual = ++consulta;
        rechazo.value = "";
        form.filas = [];
        calculado.value = VACIO;
        isCalculando.value = Boolean(form.preliquidacion);
        if (!form.preliquidacion) {
            return;
        }
        const respuesta = await api.post("calcular", { preliquidacion: form.preliquidacion, tipo: form.tipo }, { quiet: true });
        // Solo cuenta la última consulta.
        if (actual !== consulta) {
            return;
        }
        isCalculando.value = false;
        rechazo.value = respuesta.status ? "" : respuesta.msg;
        if (respuesta.status) {
            calculado.value = respuesta;
            form.filas = respuesta.filas;
        }
    }

    /** Una por persona, con sus pagos. */
    const personas = computed(() => {
        const grupos = new Map();
        form.filas.forEach((fila) => {
            grupos.set(fila.documento, [...(grupos.get(fila.documento) ?? []), fila]);
        });
        return [...grupos.entries()].map(([documento, filas]) => ({ id: documento, documento, nombre: filas[0].nombre_tercero, filas, ...totales(filas) }));
    });

    return reactive({
        form, opciones, calculado, isCalculando, rechazo, personas,
        totales: computed(() => totales(form.filas)),
        calcular,
        /** Las preliquidaciones cambian con el tipo de pago; al escogerla se calcula. */
        alEscoger() {
            watch(() => form.tipo, () => { form.preliquidacion = null; });
            watch(() => form.preliquidacion, calcular);
        },
        async cargarOpciones() {
            const respuesta = await api.post("opciones");
            if (respuesta.status) {
                opciones.value = respuesta;
            }
            return respuesta;
        },
        escrito: () => [form.preliquidacion, form.tipo, form.fecha, escritas(form.filas)],
        abrir(pago) {
            calculado.value = { ...VACIO, descuentos: pago.descuentos };
            Object.assign(form, { tipo: pago.retroactivo ? RETROACTIVO : NOMINA, preliquidacion: pago.preliquidacion, fecha: pago.fecha, filas: pago.filas.map((fila) => ({ ...fila })) });
        },
    });
}
