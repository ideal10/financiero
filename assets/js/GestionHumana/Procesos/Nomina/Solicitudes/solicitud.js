/**
 * La solicitud de CDP de una liquidación en Crear y Ver: los valores los calcula el servidor
 * (docs/es/gestion-humana/solicitud-cdp-nomina.md).
 */
import { server, toDateInput } from "../../../../stylebook/index.js";
import { faltantes } from "../../../../Parametrizacion/Nomina/comun/guardar.js";

const { reactive, ref, watch } = Vue;

export const api = server("gestion-humana/procesos/nomina/solicitud");

export const MAX_DESCRIPCION = 800;

export const ESTADOS = {
    pendiente: { label: "Pendiente de CDP", tone: "warning" },
    cdp: { label: "Con CDP", tone: "success" },
    anulada: { label: "Anulada", tone: "danger" },
};

export const reglas = {
    api,
    faltantesDe: ({ liquidacion, fecha, descripcion }) => faltantes([
        ["liquidacion", "Escoja la liquidación.", !liquidacion],
        ["fecha", "Escriba la fecha.", !fecha],
        ["descripcion", "Escriba el objeto.", !descripcion.trim()],
    ]),
    paraServidor: ({ liquidacion, fecha, descripcion, total }) => ({ liquidacion, fecha, descripcion, total }),
};

export function useSolicitud() {
    const form = reactive({ liquidacion: "", fecha: toDateInput(new Date()), descripcion: "", total: 0, lineas: [] });
    const opciones = ref({ liquidaciones: [], normas: {} });
    /** Lo que Presupuesto no podría certificar, y por qué. */
    const problemas = ref([]);
    const isCalculando = ref(false);
    const rechazo = ref("");
    let consulta = 0;

    async function calcular() {
        const actual = ++consulta;
        Object.assign(form, { total: 0, lineas: [] });
        rechazo.value = "";
        problemas.value = [];
        isCalculando.value = Boolean(form.liquidacion);
        if (!form.liquidacion) {
            return;
        }
        const respuesta = await api.post("calcular", { liquidacion: form.liquidacion }, { quiet: true });
        // Solo cuenta la última consulta.
        if (actual !== consulta) {
            return;
        }
        isCalculando.value = false;
        rechazo.value = respuesta.status ? "" : respuesta.msg;
        if (respuesta.status) {
            Object.assign(form, { total: respuesta.total, lineas: respuesta.lineas });
            problemas.value = respuesta.problemas;
        }
    }

    return reactive({
        form, opciones, problemas, isCalculando, rechazo,
        /** El objeto empieza con la descripción de la liquidación, si no se ha escrito otro. */
        alEscoger() {
            watch(() => form.liquidacion, (nueva, anterior) => {
                const descripcionDe = (id) => opciones.value.liquidaciones.find((una) => una.id === id)?.descripcion ?? "";
                if (!form.descripcion.trim() || form.descripcion === descripcionDe(anterior)) {
                    form.descripcion = descripcionDe(nueva);
                }
                calcular();
            });
        },
        async cargarOpciones() {
            const respuesta = await api.post("opciones");
            if (respuesta.status) {
                opciones.value = respuesta;
            }
            return respuesta;
        },
        escrito: () => [form.liquidacion, form.fecha, form.descripcion],
        abrir({ liquidacion, fecha, descripcion, total, lineas }) {
            Object.assign(form, { liquidacion, fecha, descripcion, total, lineas });
        },
    });
}
