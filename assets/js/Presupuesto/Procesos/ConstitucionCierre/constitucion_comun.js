/**
 * Lo común de las pantallas de Constitución cierre presupuestal (cuentas por
 * pagar y reservas de apropiación): app/Http/Controllers/Presupuesto/Procesos/
 * ConstitucionCierre/ConstitucionCierreController.php.
 */
export const alerta = (texto, icono = "warning") => Swal.fire({ icon: icono, title: icono == "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });

export async function post(ruta, datos) {
    const formData = new FormData();
    Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor ?? ""));
    try {
        const response = await fetch(base_url + "/" + ruta, { method: "POST", body: formData });
        return await response.json();
    } catch (error) {
        return { status: false, msg: "No se pudo comunicar con el servidor." };
    }
}

export const formato = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** aaaa-mm-dd como dd/mm/aaaa. */
export const fecha = (ymd) => String(ymd || "").split("-").reverse().join("/");

export const urlRp = (rp, vigencia) => base_url + "/presupuesto/procesos/registro-presupuestal/ver/" + rp + "?vigencia=" + vigencia;
