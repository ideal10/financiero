/** Parametrización > Nómina > Variables de pago: Buscar (docs/es/gestion-humana/variables-pago.md). */
import { mountScreen } from "../../../stylebook/index.js";
import { PantallaBuscar } from "../comun/busqueda.js";
import { APORTES, PAGO } from "./pago.js";

const siNo = (marca) => (marca ? "Sí" : "No");

const COLUMNAS = [
    { key: "codigo", label: "Código", align: "center", fit: true },
    { key: "nombre", label: "Nombre" },
    ...Object.entries({ ...APORTES, provisiona: "Provisiona" }).map(([key, label]) => ({ key, label, align: "center", format: siNo })),
];

mountScreen({
    components: { PantallaBuscar },
    data: () => ({ PAGO, COLUMNAS }),
    template: '<app-frame><pantalla-buscar :parametro="PAGO" :columnas="COLUMNAS" /></app-frame>',
});
