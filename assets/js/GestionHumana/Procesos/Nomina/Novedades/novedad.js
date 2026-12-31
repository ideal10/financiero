/**
 * Los datos de unas vacaciones o una incapacidad en Crear y Ver: lo que se escribe y los días que
 * quita cada mes, que calcula el servidor (docs/es/gestion-humana/{vacaciones,incapacidades}.md).
 * Las dos se registran igual: `page.screen.clase` dice cuál es.
 */
import { page, server } from "../../../../stylebook/index.js";
import { nuevaFila } from "../../../../Parametrizacion/Nomina/comun/filas.js";
import { faltantes } from "../../../../Parametrizacion/Nomina/comun/guardar.js";

const { reactive, ref, watch } = Vue;

const { clase, tipos, textos } = page.screen;

/** En qué se diferencian. */
export const CLASE = {
    vacaciones: {
        esVacacion: true, icono: "calendar", titulo: "Vacaciones", las: "las vacaciones", etiquetaTipo: "Modalidad", tipo: "disfrutadas",
        nota: "Escoja el contrato y las fechas. El sistema calcula los días de sueldo que se descuentan cada mes; puede cambiarlos.",
    },
    incapacidades: {
        esVacacion: false, icono: "shield", titulo: "Incapacidades y licencias", las: "la incapacidad", etiquetaTipo: "Tipo", tipo: "",
        nota: "Escoja el contrato, el tipo y las fechas. El sistema calcula los días y el valor de cada mes; puede cambiarlos.",
    },
}[clase];

export const api = server(`gestion-humana/procesos/nomina/${clase}`);
export const TIPOS = Object.entries(tipos).map(([value, label]) => ({ value, label }));
export const TEXTOS = Object.entries(textos).map(([campo, label]) => ({ campo, label }));
export const ESTADOS = { S: { label: CLASE.esVacacion ? "Activas" : "Activa", tone: "success" }, N: { label: CLASE.esVacacion ? "Inactivas" : "Inactiva", tone: "danger" } };
export const APORTES = [
    { campo: "salud", label: "Salud y pensión (EPS y AFP)" },
    { campo: "riesgos", label: "Riesgos laborales (ARL)" },
    { campo: "parafiscales", label: "Parafiscales" },
];

const MESES = ["Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"];

/** "2026-12" → "Diciembre de 2026". */
export const mesTexto = (periodo) => `${MESES[Number(periodo.slice(5)) - 1]} de ${periodo.slice(0, 4)}`;

/** Los días de un mes, que puede tener varias líneas. */
export const diasEn = (lineas, periodo) => lineas.reduce((suma, linea) => suma + (linea.periodo === periodo ? Number(linea.dias) : 0), 0);

const lineasDe = (lineas) => lineas.map((linea) => nuevaFila({ ...linea }));

/** Como lo espera NovedadForm. */
const datosDe = ({ contrato, lineas, ...datos }) => JSON.stringify({
    ...datos, contrato: contrato?.code ?? "", lineas: lineas.map(({ periodo, porcentaje, dias, valor_dia }) => ({ periodo, porcentaje, dias: Number(dias), valor_dia: valor_dia ?? 0 })),
});

export function useNovedad() {
    const form = reactive({ contrato: null, tipo: CLASE.tipo, desde: "", hasta: "", ...Object.fromEntries(TEXTOS.map(({ campo }) => [campo, ""])), salud: true, riesgos: false, parafiscales: false, lineas: [] });
    const contratos = ref([]);
    const normas = ref({});
    /** Por mes, la nómina que lo descontó y los días de otras novedades de la persona (`otros`). */
    const nominas = ref({});
    const salario = ref(null);
    const avisos = ref([]);
    const pago = ref("");
    /** Por qué no se pudo calcular: {campo, msg}. */
    const rechazo = ref(null);
    const isCalculando = ref(false);

    const base = () => JSON.stringify([form.contrato?.code, form.tipo, form.desde, form.hasta]);
    let calculada = base();
    let espera = null;
    let consulta = 0;
    let pendiente = Promise.resolve();

    async function calcular(actual) {
        const respuesta = await api.post("calcular", { id: novedad.numero, datos: datosDe({ ...form, lineas: [] }) }, { quiet: true });
        // Solo cuenta la última consulta.
        if (actual !== consulta) {
            return;
        }
        isCalculando.value = false;
        const { salario: nuevo = null, lineas = [], avisos: nuevos = [], pago: texto = "" } = respuesta.calculo ?? {};
        rechazo.value = respuesta.status ? null : { campo: respuesta.campo, msg: respuesta.msg };
        salario.value = nuevo;
        avisos.value = nuevos;
        pago.value = texto;
        form.lineas = lineasDe(lineas);
    }

    watch(base, (ahora) => {
        clearTimeout(espera);
        const actual = ++consulta;
        if (ahora === calculada) {
            return;
        }
        calculada = ahora;
        rechazo.value = null;
        if (!form.contrato || !form.tipo || !form.desde || !form.hasta) {
            isCalculando.value = false;
            Object.assign(form, { lineas: [] });
            avisos.value = [];
            pago.value = "";
            return;
        }
        isCalculando.value = true;
        pendiente = new Promise((resolve) => { espera = setTimeout(() => calcular(actual).then(resolve), 300); });
    });

    const novedad = reactive({
        form, contratos, normas, nominas, salario, avisos, pago, rechazo, isCalculando,
        /** 0 al crear. */
        numero: 0,
        /** Si uno de sus meses ya está en una nómina: no cambian el tipo ni los aportes. */
        isFijo: false,
        isInactiva: false,
        /** Si el número de contrato que guardó hoy es de otra persona. */
        isAjeno: false,
        async cargarOpciones() {
            const respuesta = await api.post("opciones");
            if (respuesta.status) {
                contratos.value = respuesta.contratos;
                normas.value = respuesta.normas;
            }
            return respuesta;
        },
        /** Espera el cálculo que esté en curso. */
        calculado: async () => {
            await Vue.nextTick();
            if (isCalculando.value) {
                await pendiente;
            }
            return rechazo.value;
        },
        abrir(guardada) {
            novedad.numero = guardada.id;
            novedad.isFijo = guardada.fijo;
            novedad.isInactiva = guardada.estado !== "S";
            novedad.isAjeno = guardada.contratoAjeno;
            nominas.value = Object.fromEntries(Object.entries(guardada.nominas).map(([periodo, nomina]) => [periodo, { ...nomina, otros: nomina.registrados - (novedad.isInactiva ? 0 : diasEn(guardada.lineas, periodo)) }]));
            salario.value = guardada.salario;
            pago.value = guardada.pago;
            avisos.value = [];
            rechazo.value = null;
            Object.assign(form, Object.fromEntries(Object.keys(form).filter((campo) => campo !== "lineas").map((campo) => [campo, guardada[campo]])), { lineas: lineasDe(guardada.lineas) });
            calculada = base();
        },
    });

    return novedad;
}

/** Lo que espera useGuardar(). */
export const reglas = {
    api,
    faltantesDe: ({ contrato, tipo, desde, hasta, lineas }) => faltantes([
        ["contrato", "Escoja el contrato.", !contrato],
        ["tipo", "Escoja el tipo.", !tipo],
        ["desde", "Escriba la fecha inicial.", !desde],
        ["hasta", "Escriba la fecha final.", !hasta],
        ["hasta", "La fecha final no puede ser anterior a la inicial.", Boolean(desde && hasta && hasta < desde)],
        ["lineas", "Escriba los días y el valor del día de cada mes.", lineas.some(({ dias, valor_dia }) => dias === "" || dias === null || !(Number(dias) >= 0) || !(valor_dia >= 0))],
    ]),
    paraServidor: (form) => ({ datos: datosDe(form) }),
};
