/** Las normas de nómina, que solo se consultan. Reglas: docs/es/gestion-humana/normas.md. */
import { server } from "../../../stylebook/index.js";

export const NORMA = { api: server("parametrizacion/nomina/normas"), el: "la norma", plural: "normas de nómina", icono: "book", femenino: true, vacio: () => ({}), desdeServidor: () => ({}) };
