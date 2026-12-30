/** The two catalogs a line chooses from: `buscador` is what <paged-lookup> takes, `nombre` the route that reads the name of a typed code. */
import { api } from "./linea.js";

export const CUENTAS = {
    buscador: {
        api,
        route: "cuentasContables",
        read: ({ cuenta, nombre, naturaleza, tipo }) => ({ code: cuenta, name: nombre, nature: naturaleza, type: tipo }),
        columns: [{ key: "code", label: "Número de cuenta", fit: true }, { key: "name", label: "Nombre de cuenta" }, { key: "nature", label: "Naturaleza", align: "center", fit: true }],
        title: "Cuentas contables auxiliares",
        searchPlaceholder: "Número o nombre de la cuenta",
        rowDisabled: ({ type }) => type.toLowerCase() === "mayor",
    },
    nombre: { ruta: "nombreCuentaContable", campo: "cuenta" },
};

export const TERCEROS = {
    buscador: {
        api,
        route: "terceros",
        read: ({ cedulanit, nombre }) => ({ code: cedulanit, name: nombre }),
        columns: [{ key: "code", label: "CC/NIT", fit: true }, { key: "name", label: "Nombre" }],
        title: "Buscar terceros",
        searchPlaceholder: "Documento o nombre",
    },
    nombre: { ruta: "nombreTercero", campo: "documento" },
};
