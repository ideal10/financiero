/**
 * A request about an entry of the plan (PAA): a certificate of its value or a
 * modification. Both menu options, Solicitudes and Aprobar solicitudes, use
 * these screens, each with its own routes. The rules are the server's
 * (docs/es/almacen/solicitudes-paa.md).
 */
import { alert, confirm, page, server } from "../../../stylebook/index.js";
import { avisoFaltantes, catalogosDesdeServidor, catalogosVacios, faltantesDe, formularioDesdeServidor, formularioVacio, paraServidor, soloFaltantes } from "../PlanAdquisiciones/paa.js";

const { computed, reactive, ref } = Vue;

export const api = server(page.screen.ruta);
export const urlDe = (id) => api.urlOf(`ver/${id}`);

/** TipoSolicitudPaa::Certificate. */
export const CERTIFICADO = "C";

/** The statuses of EstadoSolicitudPaa. */
export const ESTADOS = {
    P: { label: "Pendientes", tone: "warning" },
    D: { label: "Devueltas", tone: "danger" },
    A: { label: "Aprobadas", tone: "success" },
    N: { label: "Anuladas", tone: "danger" },
};
export const estadoDe = ({ status, status_name: label }) => ({ label, tone: ESTADOS[status].tone });

/** An employee for the search window; one who holds two positions is listed once for each. */
export const empleadoDesdeServidor = (empleado) => ({ ...empleado, key: `${empleado.document}-${empleado.position}`, title: `${empleado.name} · ${empleado.position_name}` });

/** Shows what the server answered to an action; whether it was done. */
export async function mostrarRespuesta(respuesta, titulo) {
    await alert(respuesta.status ? { title: titulo, message: respuesta.msg, tone: "success" } : { title: "No se pudo completar", message: respuesta.msg, tone: "danger" });
    return respuesta.status;
}

/** What Crear and Ver fill in, what is missing and how it is sent. */
export function useSolicitud() {
    const datos = reactive({
        tipo: CERTIFICADO, empleado: null, paa: null, saldo: { current_year: 0, certified: 0, pending: 0, available: 0, minimum: 0 },
        certificado: { date: "", value: null, complement: "" }, certificar: [], motivo: "", form: formularioVacio(),
    });
    const empleados = ref([]);
    const catalogos = ref(catalogosVacios());
    const isRevisado = ref(false);
    const isCertificado = computed(() => datos.tipo === CERTIFICADO);

    const faltantes = computed(() => {
        const deQuien = soloFaltantes({ empleado: ["el empleado que solicita", !datos.empleado], paa: ["el PAA", !datos.paa] });
        if (!datos.paa) {
            return deQuien;
        }
        return isCertificado.value
            ? { ...deQuien, ...soloFaltantes({
                date: ["la fecha del certificado", !datos.certificado.date],
                value: ["el valor a certificar", !datos.certificado.value],
                certificar: ["un código UNSPSC", !datos.certificar.length],
            }) }
            : { ...deQuien, ...soloFaltantes({ motivo: ["el motivo de la modificación", !datos.motivo.trim()] }), ...faltantesDe(datos.form) };
    });

    /** One that repeats another entry is saved only when the user confirms it. */
    async function enviar(id, aceptaRepetido = false) {
        const propio = isCertificado.value
            ? { ...datos.certificado, value: datos.certificado.value ?? 0, codes: datos.certificar.join(" ") }
            : { ...paraServidor(datos.form, aceptaRepetido), reason: datos.motivo };
        const respuesta = await api.post("guardar", { ...propio, type: datos.tipo, employee_document: datos.empleado.document, employee_position: datos.empleado.position, plan_id: datos.paa.id, id });
        if (respuesta.repetido) {
            return await confirm({ title: "Ya existe un PAA igual", message: respuesta.msg, tone: "warning", confirmText: "Guardar de todas formas" }) ? enviar(id, true) : null;
        }
        return await mostrarRespuesta(respuesta, "Solicitud guardada") ? respuesta : null;
    }

    return {
        datos, empleados, catalogos, isCertificado, enviar,
        senalados: computed(() => (isRevisado.value ? faltantes.value : {})),
        /** For useUnsavedChanges(). */
        contenido: () => [datos.paa?.id ?? 0, datos.empleado?.key ?? "", ...(isCertificado.value ? [datos.certificado, [...datos.certificar].sort()] : [datos.motivo, datos.form])],
        cargarOpciones(respuesta) {
            catalogos.value = catalogosDesdeServidor(respuesta);
            empleados.value = respuesta.empleados.map(empleadoDesdeServidor);
        },
        /** The entry it is about; its form starts with what the entry has. */
        elegirPaa({ paa, saldo }) {
            // With a single code there is nothing to choose.
            Object.assign(datos, { paa, saldo, certificar: paa.codes.length === 1 ? [paa.codes[0].code] : [], form: formularioDesdeServidor(paa) });
            isRevisado.value = false;
        },
        /** Whether it is complete; if not, it says what is missing. */
        estaCompleta() {
            isRevisado.value = true;
            const isCompleta = Object.keys(faltantes.value).length === 0;
            if (!isCompleta) {
                alert({ title: "No se puede guardar todavía", message: avisoFaltantes(faltantes.value), tone: "warning" });
            }
            return isCompleta;
        },
    };
}
