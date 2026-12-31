/** What Buscar and the form of Firmas pdf share. */
import { server } from "../../../stylebook/index.js";

export const api = server("administracion/recursos/firmas");

export const ESTADOS = [{ value: "1", label: "Activo" }, { value: "2", label: "Inactivo" }];

export const estadoDe = (isActivo) => (isActivo ? { label: "Activo", tone: "success" } : { label: "Inactivo", tone: "danger" });
