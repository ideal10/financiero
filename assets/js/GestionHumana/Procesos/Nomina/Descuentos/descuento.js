/**
 * Los datos de un descuento de nómina en Crear y Ver: lo que se escribe, cómo se reparte en
 * cuotas y cuánto cabe cada mes (docs/es/gestion-humana/descuentos.md). Las reglas las revisa
 * otra vez DescuentoForm.
 */
import { round2, server, sumOf, toDateInput } from "../../../../stylebook/index.js";
import { nuevaFila } from "../../../../Parametrizacion/Nomina/comun/filas.js";
import { faltantes } from "../../../../Parametrizacion/Nomina/comun/guardar.js";

const { computed, reactive, ref, watch } = Vue;

export const api = server("gestion-humana/procesos/nomina/descuentos");

export const ESTADOS = { S: { label: "Activo", tone: "info" }, P: { label: "Pagado", tone: "success" }, N: { label: "Inactivo", tone: "danger" } };
export const MODOS = [{ value: "CSF", label: "Con situación de fondos" }, { value: "SSF", label: "Sin situación de fondos" }];
export const MAX_CUOTAS = 120;

const SUELDO = "01";
const PROPUESTA = "DESCUENTO AUTORIZADO POR CONCEPTO DE ";

const suma = (cuotas) => sumOf(cuotas.map(({ valor }) => ({ value: valor ?? 0 })));

/** "2026-12" → "12/2026". */
export const mesTexto = (mes) => mes.split("-").reverse().join("/");

export function mesSiguiente(mes, cuantos) {
    const [anio, numero] = mes.split("-").map(Number);
    return new Date(Date.UTC(anio, numero - 1 + cuantos, 1)).toISOString().slice(0, 7);
}

export function useDescuento() {
    const hoy = toDateInput(new Date());
    const form = reactive({ fecha: hoy, contrato: null, modo: "CSF", variable: "", descripcion: "", valor: null, numero: 1, primera: hoy.slice(0, 7), cuotas: [] });
    const opciones = ref({ contratos: [], variables: { CSF: [], SSF: [] }, pagos: [], normas: {} });
    const cupos = ref([]);
    const clase = ref("");

    const pendientes = () => form.cuotas.filter(({ estado }) => estado === "pendiente");
    const fijas = () => suma(form.cuotas.filter(({ estado }) => estado !== "pendiente"));

    /** Lo que falta, en partes iguales entre las cuotas pendientes; la última lleva lo que sobra del redondeo. */
    function repartir() {
        const cuotas = pendientes();
        const falta = round2((form.valor ?? 0) - fijas());
        const igual = Math.round(falta / cuotas.length);
        cuotas.forEach((cuota, indice) => { cuota.valor = indice === cuotas.length - 1 ? round2(falta - igual * indice) : igual; });
    }

    /** Solo al crear: hace las cuotas otra vez, desde el mes de la primera. */
    function generar() {
        const cuantas = Math.min(Math.max(Math.trunc(form.numero) || 0, 0), MAX_CUOTAS);
        form.cuotas = !form.valor || !form.primera ? [] : Array.from({ length: cuantas }, (_, indice) => nuevaFila({
            guardada: 0, cuota: indice + 1, mes: mesSiguiente(form.primera, indice), valor: 0, tipo_pago: form.cuotas[indice]?.tipo_pago ?? SUELDO, estado: "pendiente",
        }));
        repartir();
    }

    /** La última pendiente lleva lo que falte para completar el valor. */
    function cuadrar() {
        const ultima = pendientes().at(-1);
        ultima.valor = round2((form.valor ?? 0) - suma(form.cuotas.filter((cuota) => cuota !== ultima)));
    }

    // Lo que cambia el cupo. Solo cuenta la última consulta.
    let espera = null;
    let consulta = 0;
    watch(() => JSON.stringify([form.contrato?.code, form.modo, form.variable, form.cuotas.map(({ mes, valor, tipo_pago }) => [mes, valor, tipo_pago])]), () => {
        clearTimeout(espera);
        espera = setTimeout(async () => {
            const actual = ++consulta;
            if (!form.contrato || !form.variable || !form.cuotas.length) {
                cupos.value = [];
                clase.value = "";
                return;
            }
            const respuesta = await api.post("cupo", {
                id: descuento.numero, contrato: form.contrato.code, modo: form.modo, variable: form.variable,
                cuotas: JSON.stringify(form.cuotas.map(({ mes, valor, tipo_pago, estado }) => ({ mes, valor: valor ?? 0, tipo_pago, estado: estado === "pagada" ? "P" : "S" }))),
            }, { quiet: true });
            if (respuesta.status && actual === consulta) {
                cupos.value = respuesta.meses;
                clase.value = respuesta.clase;
            }
        }, 300);
    });

    const variables = computed(() => opciones.value.variables[form.modo]);

    const descuento = reactive({
        form, opciones, cupos, clase, variables, generar, repartir, cuadrar,
        /** 0 al crear. */
        numero: 0,
        nombreVariable: computed(() => variables.value.find(({ codigo }) => codigo === form.variable)?.nombre ?? form.variable),
        async cargarOpciones() {
            const respuesta = await api.post("opciones");
            if (respuesta.status) {
                opciones.value = respuesta.opciones;
            }
            return respuesta;
        },
        escogerModo(modo) {
            Object.assign(form, { modo, variable: "" });
        },
        /** Propone la descripción, si no se había escrito otra. */
        escogerVariable(codigo) {
            form.variable = codigo;
            if (!form.descripcion || form.descripcion.startsWith(PROPUESTA)) {
                form.descripcion = codigo ? PROPUESTA + descuento.nombreVariable : "";
            }
        },
        cupoDe: (cuota) => (cuota.estado !== "pagada" && cuota.tipo_pago === SUELDO ? cupos.value.find(({ mes }) => mes === cuota.mes) : undefined),
        /** Solo las libranzas tienen límite. */
        noCabe(cuota) {
            const cupo = descuento.cupoDe(cuota);
            return clase.value === "L" && cuota.estado === "pendiente" && cupo !== undefined && cupo.valor > cupo.disponible;
        },
        abrir(guardado) {
            descuento.numero = guardado.id;
            const { contrato, fecha, modo, variable, descripcion, valor } = guardado;
            Object.assign(form, { contrato, fecha, modo, variable, descripcion, valor, numero: guardado.cuotas.length, cuotas: guardado.cuotas.map(({ id, ...cuota }) => nuevaFila({ guardada: id, ...cuota })) });
        },
    });

    return descuento;
}

/** Lo que espera useGuardar(). */
export const reglas = {
    api,
    faltantesDe: (form) => faltantes([
        ["contrato", "Escoja el contrato.", !form.contrato],
        ["fecha", "Escriba la fecha.", !form.fecha],
        ["variable", "Escoja la variable de descuento.", !form.variable],
        ["valor", "Escriba el valor.", !(form.valor > 0)],
        ["numero", `Escriba entre 1 y ${MAX_CUOTAS} cuotas.`, !form.cuotas.length && !(form.numero >= 1 && form.numero <= MAX_CUOTAS)],
        ["descripcion", "Escriba la descripción.", !form.descripcion.trim()],
        ["cuotas", "Cada cuota debe tener su mes y un valor mayor que cero.", form.cuotas.some(({ mes, valor }) => !mes || !(valor > 0))],
    ]),
    paraServidor: ({ contrato, cuotas, fecha, modo, variable, descripcion }) => ({
        datos: JSON.stringify({
            contrato: contrato.code, fecha, modo, variable, descripcion, valor: suma(cuotas),
            cuotas: cuotas.map(({ guardada, mes, valor, tipo_pago }) => ({ id: guardada, mes, valor, tipo_pago })),
        }),
    }),
};
