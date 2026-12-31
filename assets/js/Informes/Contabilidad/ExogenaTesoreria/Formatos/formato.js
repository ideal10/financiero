/**
 * Los formatos 1001, 1001 parafiscales, 1009 y 2276, que se generan de Tesorería y se guardan. El
 * servidor dice cuál es (page.screen.formato), lo vuelve a generar al guardar y compara la huella
 * (DocumentoRecorder).
 */
import { openDocument, page } from "../../../../stylebook/index.js";
import { faltantes } from "../../../../Parametrizacion/Nomina/comun/guardar.js";
import { apiDeFormulario } from "../../Exogena/comun/api.js";
import { apiDe } from "../comun/api.js";

const { formato, hoy = "" } = page.screen;

/** Solo el 2276 guarda el tipo de pago de cada línea. */
export const conTipo = formato === "formato-2276";

/** Para montarBuscar(). */
export const LISTA = { api: apiDe(formato), el: "el documento", icono: "document", nota: "Los documentos guardados de este formato." };

const ESTADOS = { S: { label: "Activo", tone: "success" }, N: { label: "Anulado", tone: "danger" }, P: { label: "Pagado", tone: "success" } };

export const estadoDe = ({ estado }) => ESTADOS[estado] ?? { label: estado, tone: "warning" };

/** Un archivo del servidor, en otra pestaña. */
export const abrirArchivo = (ruta, datos) => openDocument(LISTA.api.urlOf(ruta), datos);

/** Si las líneas del formulario son las de la vigencia escogida. */
export const isGenerado = ({ generada, vigencia }) => generada !== "" && generada === vigencia;

/**
 * Para montarCrear() y montarVer(). `conceptos` lleva el código de cada línea, en su orden; `generada`,
 * la vigencia de las líneas.
 */
export const DOCUMENTO = {
    ...LISTA,
    api: apiDeFormulario(LISTA.api, { registroDe: ({ documento, filas, huella }) => ({ ...documento, filas, huella }) }),
    vacio: () => ({ fecha: hoy, vigencia: "", descripcion: "", conceptos: [], huella: "", generada: "" }),
    desdeServidor: ({ fecha, vigencia, descripcion, filas, huella }) => ({ fecha, vigencia, descripcion, conceptos: filas.map(({ concepto }) => concepto), huella, generada: vigencia }),
    paraServidor: ({ fecha, vigencia, descripcion, conceptos, huella }) => ({ fecha, vigencia, descripcion, huella, conceptos: JSON.stringify(conceptos.map((concepto) => concepto.trim())) }),
    faltantesDe: (form) => faltantes([
        ["fecha", "Escoja la fecha", !form.fecha],
        ["descripcion", "Escriba el concepto", form.descripcion.trim() === ""],
        ["vigencia", "Escoja la vigencia", form.vigencia === ""],
        ["lineas", "Genere las líneas de la vigencia.", form.vigencia !== "" && !isGenerado(form)],
    ]),
};
