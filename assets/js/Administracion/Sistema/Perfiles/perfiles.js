/** What Buscar and the form of Perfiles share. */
import { page, server } from "../../../stylebook/index.js";

export const api = server("administracion/sistema/perfiles");

export const ESTADOS = [{ value: "1", label: "Activo" }, { value: "2", label: "Inactivo" }];

export const estadoDe = (isActivo) => (isActivo ? { label: "Activo", tone: "success" } : { label: "Inactivo", tone: "danger" });

export const urlDeUsuario = (id) => `${page.url}/administracion/sistema/usuarios/ver/${id}`;

/** To create a user that starts with the profile. */
export const urlDeNuevoUsuario = (perfil) => `${page.url}/administracion/sistema/usuarios/crear?perfil=${perfil}`;

export const urlDeUsuarios = (perfil) => `${page.url}/administracion/sistema/usuarios/buscar?perfil=${perfil}`;
