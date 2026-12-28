/** Contabilidad > Recursos > Catálogo de cuentas NICSP: what Buscar and the form share. */
import { page, server } from "../../stylebook/index.js";

/** The endpoints of the screen. */
export const api = server("Contabilidad/Recursos/CatalogoCuentas");

const PAGINAS = `${page.url}/contabilidad/recursos/catalogo-cuentas`;

export const URL_BUSCAR = `${PAGINAS}/buscar`;

export const urlDeCuenta = (codigo) => `${PAGINAS}/ver/${encodeURIComponent(codigo)}`;

/** The database does not tell the case of a status apart. */
export const mismoEstado = (uno, otro) => uno.toUpperCase() === otro.toUpperCase();

/** How a status is written. */
export const estadoDe = (estado) => (estado === "S" ? { label: "Activo", tone: "success" } : { label: "Inactivo", tone: "danger" });
