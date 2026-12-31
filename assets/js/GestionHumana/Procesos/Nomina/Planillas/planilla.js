/**
 * La planilla de aportes en Crear y Ver: la calcula el servidor y aquí solo se escriben los aportes
 * de la entidad (docs/es/gestion-humana/planilla.md).
 */
import { server, toDateInput } from "../../../../stylebook/index.js";
import { faltantes } from "../../../../Parametrizacion/Nomina/comun/guardar.js";
import { sumar } from "../Preliquidacion/preliquidacion.js";

const { computed, reactive, ref, watch } = Vue;

export const api = server("gestion-humana/procesos/nomina/planilla");

/** Los que se pueden escribir, con su nombre: los de cada pestaña. */
export const SEGURIDAD = { valor_arl: "Riesgos laborales", valor_salud_empresa: "Salud de la entidad", valor_pension_empresa: "Pensión de la entidad" };
export const PARAFISCALES = { valor_aporte_ccf: "Caja de compensación", valor_aporte_sena: "SENA", valor_aporte_icbf: "ICBF", valor_aporte_inst: "Institutos técnicos", valor_aporte_esap: "ESAP" };
const APORTES = Object.keys({ ...SEGURIDAD, ...PARAFISCALES });

/** Lo demás que se suma: viene del pago o de las bases. */
const FIJOS = ["base_seguridad", "base_parafiscales", "valor_salud_empleado", "valor_pension_empleado", "valor_fondo", "valor_empleado"];

export const ESTADOS = {
    solicitar: { label: "Pendiente de solicitud de CDP", tone: "warning" },
    aprobar: { label: "Pendiente de aprobar", tone: "warning" },
    aprobado: { label: "Aprobada", tone: "success" },
    anulado: { label: "Anulada", tone: "danger" },
};

const suma = (fila, campos) => campos.reduce((total, campo) => total + (Number(fila[campo]) || 0), 0);

/**
 * Una planilla vieja se ve con sus totales guardados: solo se les suma lo que se escriba. Lo que no
 * cotiza, como el auxilio de transporte, trae su valor en la base; aquí no se muestra.
 */
const conAntes = (fila) => ({
    ...fila,
    base_seguridad: suma(fila, [...Object.keys(SEGURIDAD), "valor_salud_empleado", "valor_pension_empleado"]) > 0 ? fila.valor_ibc : 0,
    base_parafiscales: suma(fila, Object.keys(PARAFISCALES)) > 0 ? fila.valor_ibc_para : 0,
    antes: Object.fromEntries(APORTES.map((campo) => [campo, fila[campo]])),
});

export const entidadDe = (fila) => fila.valor_neto + suma(fila, APORTES) - suma(fila.antes, APORTES);
export const totalDe = (fila) => entidadDe(fila) + fila.resultado - fila.valor_neto;
export const parafiscalesDe = (fila) => suma(fila, Object.keys(PARAFISCALES));

const totales = (filas) => ({
    ...Object.fromEntries([...APORTES, ...FIJOS].map((campo) => [campo, sumar(filas, (fila) => Number(fila[campo]) || 0)])),
    parafiscales: sumar(filas, parafiscalesDe),
    entidad: sumar(filas, entidadDe),
    resultado: sumar(filas, totalDe),
});

/** Lo que revisa AjustesManuales: con qué pago se vio y qué se escribió. */
const escritas = (filas) => filas.map(({ type, documento, tipo_pago, nombre, total, valor_ibc, ...fila }) => ({
    type, documento, tipo_pago, nombre, total, valor_ibc, ...Object.fromEntries(APORTES.map((campo) => [campo, fila[campo] === "" ? 0 : fila[campo]])),
}));

export const reglas = {
    api,
    faltantesDe: ({ pagos, fecha }) => faltantes([
        ["pagos", "Escoja al menos un pago.", !pagos.length],
        ["fecha", "Escriba la fecha.", !fecha],
    ]),
    paraServidor: ({ pagos, fecha, filas }) => ({ pagos: JSON.stringify(pagos), fecha, filas: JSON.stringify(escritas(filas)) }),
};

export function usePlanilla() {
    const form = reactive({ pagos: [], fecha: toDateInput(new Date()), filas: [] });
    const opciones = ref({ pagos: [], normas: {} });
    const avisos = ref([]);
    const isCalculando = ref(false);
    /** Por qué no se pudo calcular. */
    const rechazo = ref("");
    let consulta = 0;

    async function calcular() {
        const actual = ++consulta;
        Object.assign(form, { filas: [] });
        rechazo.value = "";
        avisos.value = [];
        isCalculando.value = form.pagos.length > 0;
        if (!form.pagos.length) {
            return;
        }
        const respuesta = await api.post("calcular", { pagos: JSON.stringify(form.pagos) }, { quiet: true });
        // Solo cuenta la última consulta.
        if (actual !== consulta) {
            return;
        }
        isCalculando.value = false;
        rechazo.value = respuesta.status ? "" : respuesta.msg;
        if (respuesta.status) {
            form.filas = respuesta.filas.map(conAntes);
            avisos.value = respuesta.avisos;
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
        form, opciones, avisos, isCalculando, rechazo, personas,
        totales: computed(() => totales(form.filas)),
        alEscoger() {
            watch(() => form.pagos, calcular);
        },
        async cargarOpciones() {
            const respuesta = await api.post("opciones");
            if (respuesta.status) {
                opciones.value = respuesta;
            }
            return respuesta;
        },
        escrito: () => [form.pagos, form.fecha, escritas(form.filas)],
        abrir(planilla) {
            Object.assign(form, { pagos: planilla.pagos.map(({ id }) => id), fecha: planilla.fecha, filas: planilla.filas.map(conAntes) });
        },
    });
}
