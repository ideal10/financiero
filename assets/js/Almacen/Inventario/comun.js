/** Lo que comparten las pantallas del inventario (docs/es/almacen/inventario.md). */
import { formatNumber, page, server } from "../../stylebook/index.js";

/** Los endpoints de la pantalla abierta. */
export const api = server(page.screen.base);

export const urlDe = (ruta) => api.urlOf(ruta);

/** Una cantidad, con los decimales que tenga y cuatro como mucho. */
export function cantidad(valor) {
    if (valor === null || valor === undefined || valor === "") {
        return "";
    }
    const decimales = String(Number(Number(valor).toFixed(4))).split(".")[1]?.length ?? 0;
    return formatNumber(valor, decimales);
}

export const CONTROLES = [{ value: "contable", label: "Contable" }, { value: "administrativo", label: "Control administrativo" }];

export const ESTADOS = {
    registrado: { label: "Registrado", tone: "success" },
    reversado: { label: "Reversado", tone: "danger" },
    reversion: { label: "Reversión", tone: "neutral" },
};

/** Bodegas, grupos, centros…: el valor es su id, o su código si no tiene. */
export const opcion = ({ id, codigo, nombre }) => ({ value: id ?? codigo, label: `${codigo} - ${nombre}` });

/** El documento de un movimiento: `lado` es el de Modules\Almacen\Inventario\Lado. */
export const urlDocumento = (lado, id) => `${page.url}/almacen/inventario/${lado}s/ver/${id}`;
