/**
 * Los formatos, los conceptos y las columnas calculadas: tres listas con las mismas pantallas. El
 * servidor dice cuál es (page.screen.catalogo) y revisa las reglas (CatalogoForm::fromInput()).
 */
import { page } from "../../../../stylebook/index.js";
import { faltantes } from "../../../../Parametrizacion/Nomina/comun/guardar.js";
import { apiDe, apiDeFormulario } from "../comun/api.js";

const { catalogo } = page.screen;

/** El concepto es de un formato y lleva su propio código; la columna no lleva ninguno. */
export const isConcepto = catalogo === "conceptos";
export const isColumna = catalogo === "columnas";

const TEXTOS = {
    formatos: { el: "el formato", icono: "document", nota: "Los formatos de la DIAN que reporta la entidad. Uno inactivo no se ofrece al configurar." },
    conceptos: { el: "el concepto", icono: "list", nota: "Los conceptos de cada formato. Después de crearlos, escoja sus cuentas en Configurar conceptos." },
    columnas: { el: "la columna", icono: "grid", femenino: true, nota: "Las columnas que suman cuentas contables. Las 13 fijas, con los datos del tercero, solo se cambian con la carga de información base." },
};

/** Para montarBuscar(). */
export const LISTA = { api: apiDe(catalogo), ...TEXTOS[catalogo] };

/** Para montarCrear() y montarVer(). */
export const CATALOGO = {
    ...LISTA,
    api: apiDeFormulario(LISTA.api),
    vacio: () => ({ formato: "", codigo: "", nombre: "" }),
    desdeServidor: ({ format, concept, name }) => ({ formato: format, codigo: concept, nombre: name }),
    paraServidor: (form) => ({ ...form }),
    faltantesDe: ({ formato, codigo, nombre }) => faltantes([
        ["formato", isConcepto ? "Escoja el formato" : "Escriba el código", !isColumna && formato.trim() === ""],
        ["codigo", "Escriba el código", isConcepto && codigo.trim() === ""],
        ["nombre", "Escriba el nombre", nombre.trim() === ""],
    ]),
};
