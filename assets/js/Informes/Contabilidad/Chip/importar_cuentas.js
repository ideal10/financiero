/** CHIP > Importar cuentas CGN (docs/es/contabilidad/chip-parametros.md). */
import { montarCarga } from "./comun/carga.js";

montarCarga({
    parte: "importar-cuentas",
    nombre: ["cuenta", "cuentas"],
    nota: "El catálogo de cuentas de la CGN. Un archivo nuevo reemplaza todo el catálogo.",
    archivo: "Un CSV con el código (hasta seis dígitos) y el nombre.",
    aceptados: ".csv,.txt",
    reemplaza: () => "el catálogo de cuentas CGN",
    columnas: [
        { key: "code", label: "Código", nowrap: true, fit: true },
        { key: "name", label: "Nombre de la cuenta" },
    ],
});
