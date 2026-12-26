/** Lo que comparten el listado y la radiografía de un proyecto. */
export const URL_REPORTE = base_url + "/planeacion/reportes/radiografia-proyecto/";

/** EstadoCuadre => su color. */
export const CLASES = { E: "badge-danger", D: "badge-warning", C: "badge-success" };

export const alerta = (texto, icono = "warning") => Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });

/** Los pares [campo, valor] de una petición; una lista va como "campo[]". */
export const paresDe = (datos) => Object.entries(datos).flatMap(([campo, valor]) => (Array.isArray(valor) ? valor.map((uno) => [campo + "[]", uno]) : [[campo, valor]]));

export const enviar = async (accion, datos) => {
    const formulario = new FormData();
    paresDe(datos).forEach(([campo, valor]) => formulario.append(campo, valor));
    try {
        return await (await fetch(URL_REPORTE + accion, { method: "POST", body: formulario })).json();
    } catch (error) {
        return { status: false, msg: "No se pudo comunicar con el servidor." };
    }
};
