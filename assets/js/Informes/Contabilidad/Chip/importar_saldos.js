/** CHIP > Importar saldos del trimestre anterior (docs/es/contabilidad/chip-parametros.md). */
import { montarCarga } from "./comun/carga.js";

montarCarga({
    parte: "importar-saldos",
    nombre: ["saldo", "saldos"],
    nota: "Los saldos finales que se reportaron en un trimestre. Un archivo nuevo reemplaza los de la vigencia y el trimestre escogidos.",
    archivo: "El Excel del reporte: la cuenta en la columna A, el nombre en la B y el saldo final en la F.",
    aceptados: ".xls,.xlsx,.ods,.csv",
    reemplaza: ({ vigencia, trimestre }) => `los saldos del trimestre ${trimestre} de ${vigencia}`,
    conPeriodo: true,
    columnas: [
        { key: "code", label: "Código", nowrap: true, fit: true },
        { key: "name", label: "Nombre de la cuenta" },
        { key: "balance", label: "Saldo final", format: "money", fit: true },
    ],
});
