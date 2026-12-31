/** Una columna del 2276: un código interno y las variables de pago de nómina que reúne. Las reglas las revisa ColumnaNominaForm::fromInput(). */
import { alert, confirm } from "../../../../stylebook/index.js";
import { faltantes } from "../../../../Parametrizacion/Nomina/comun/guardar.js";
import { apiDeFormulario } from "../../Exogena/comun/api.js";
import { apiDe } from "../comun/api.js";

/** Para montarBuscar(). */
export const LISTA = {
    api: apiDe("columnas-2276"), el: "la columna", icono: "grid", femenino: true,
    nota: "Cada columna es un código interno que reúne variables de pago de nómina para el formato 2276.",
};

/** Para montarCrear() y montarVer(). */
export const COLUMNA = {
    ...LISTA,
    api: apiDeFormulario(LISTA.api, { registroDe: ({ columna }) => ({ ...columna, estado: columna.activa ? "S" : "N" }) }),
    vacio: () => ({ codigo: "", nombre: "", variables: [] }),
    desdeServidor: ({ codigo, nombre, variables }) => ({ codigo, nombre, variables: [...variables] }),
    paraServidor: ({ codigo, nombre, variables }) => ({ codigo: codigo.trim(), nombre, variables: JSON.stringify(variables.map((variable) => variable.codigo)) }),
    faltantesDe: ({ codigo, nombre }) => faltantes([
        ["codigo", "Escriba el código: hasta 5 dígitos", !/^\d{1,5}$/.test(codigo.trim())],
        ["nombre", "Escriba el nombre", nombre.trim() === ""],
    ]),
};

export async function eliminar({ id, cambios }) {
    if (!await confirm({ title: "¿Eliminar la columna?", message: "Se quita con sus variables de pago. Esta acción no se puede deshacer.", tone: "danger", confirmText: "Eliminar la columna" })) {
        return;
    }
    const respuesta = await LISTA.api.post("eliminar", { id });
    if (!respuesta.status) {
        alert({ title: "No se eliminó", message: respuesta.msg, tone: "danger" });
        return;
    }
    await alert({ title: respuesta.msg, tone: "success" });
    cambios.leaveTo(LISTA.api.urlOf("buscar"));
}
