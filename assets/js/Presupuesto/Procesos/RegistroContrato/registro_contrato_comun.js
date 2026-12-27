/**
 * What the contract registration screens share: the routes of
 * app/Http/Controllers/Presupuesto/Procesos/RegistroContrato/RegistroContratoController.php,
 * posting to them, number and date formats, the states and the pager.
 */

export const urlBase = base_url + "/presupuesto/procesos/registro-contrato/";

/** Two decimals and comma thousands. */
export const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** d/m/Y of a Y-m-d date. */
export const fechaDmy = (fecha) => (fecha ? String(fecha).split("-").reverse().join("/") : "");

/** Un valor en pesos como se ve en un campo: con comas de miles y hasta dos decimales. */
export const enTexto = (valor) => (String(valor ?? "") === "" ? "" : Number(valor).toLocaleString("en-US", { maximumFractionDigits: 2 }));

/** Los estados de `ccp_registro_contrato.estado`: dicen qué paso sigue (RegistroContratoSearch::STATUS_NAMES). */
export const estados = {
    S: { nombre: "Pendiente de RP", clase: "badge-warning" },
    A: { nombre: "Con RP", clase: "badge-success" },
    N: { nombre: "Anulado", clase: "badge-danger" },
};

/** How many page buttons the pagers show. */
const BOTONES_PAGINA = 8;

/** The page buttons around the current one. */
export function botones(pagina, paginas) {
    let inicio = Math.max(1, pagina - Math.floor(BOTONES_PAGINA / 2));
    inicio = Math.max(1, Math.min(inicio, paginas - BOTONES_PAGINA + 1));
    const fin = Math.min(paginas, inicio + BOTONES_PAGINA - 1);
    return Array.from({ length: fin - inicio + 1 }, (_, i) => inicio + i);
}

/**
 * Posts $datos (and the files in FormData values) to a route and answers its JSON.
 *
 * @param {string} ruta
 * @param {Object<string, *>|FormData} datos
 */
export async function post(ruta, datos = {}) {
    const formData = datos instanceof FormData ? datos : new FormData();
    if (!(datos instanceof FormData)) {
        Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor ?? ""));
    }
    try {
        const response = await fetch(urlBase + ruta, { method: "POST", body: formData });
        return await response.json();
    } catch (error) {
        return { status: false, msg: "No se pudo comunicar con el servidor." };
    }
}

/** Posts a form to a route in a new tab (PDF) or as a download (Excel). */
export function enviarFormulario(ruta, campos) {
    const form = document.createElement("form");
    form.method = "post";
    form.target = "_blank";
    form.action = urlBase + ruta;
    Object.entries(campos).forEach(([nombre, valor]) => {
        const input = document.createElement("input");
        input.type = "hidden";
        input.name = nombre;
        input.value = valor ?? "";
        form.appendChild(input);
    });
    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
}

export function alerta(texto, icono = "error") {
    return Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "", text: texto, confirmButtonText: "Continuar" });
}
