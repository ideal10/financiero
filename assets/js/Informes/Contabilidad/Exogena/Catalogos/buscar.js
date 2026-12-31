/** Información Exógena > Formatos, Conceptos y Columnas calculadas: Buscar (docs/es/contabilidad/informacion-exogena.md). */
import { montarBuscar } from "../comun/buscar.js";
import { LISTA, isColumna, isConcepto } from "./catalogo.js";

const codigo = (key, label) => ({ key, label, align: "center", nowrap: true, fit: true });

montarBuscar({
    ...LISTA,
    ejemplo: isColumna ? "Nombre" : "Código o nombre",
    columnas: [
        isColumna ? codigo("id", "Id") : codigo("format", "Formato"),
        ...(isConcepto ? [codigo("concept", "Concepto")] : []),
        { key: "name", label: "Nombre" },
        { key: "used", label: "Uso", align: "center", nowrap: true, fit: true, format: (isUsado) => (isUsado ? "En uso" : "Sin usar") },
    ],
});
