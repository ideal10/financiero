/** CHIP > Código único de entidades recíprocas (docs/es/contabilidad/chip-parametros.md). */
import { montarCarga } from "./comun/carga.js";

montarCarga({
    parte: "entidades-reciprocas",
    nombre: ["entidad", "entidades"],
    nota: "Los códigos que la CGN da a las entidades. Un archivo nuevo reemplaza toda la lista.",
    archivo: "Un CSV separado por punto y coma.",
    aceptados: ".csv,.txt",
    reemplaza: () => "los códigos de las entidades",
    buscables: ["code", "nit", "name"],
    ejemplo: "Código, NIT o nombre",
    columnas: [
        { key: "code", label: "Entidad", nowrap: true, fit: true },
        { key: "nit", label: "NIT", nowrap: true, fit: true },
        { key: "check", label: "CV", align: "center", fit: true },
        { key: "name", label: "Nombre" },
        { key: "department", label: "Depto.", align: "center", fit: true },
        { key: "town", label: "Municipio", align: "center", fit: true },
        { key: "number", label: "Consecutivo", align: "center", fit: true },
    ],
});
