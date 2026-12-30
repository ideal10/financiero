/** Parametrización > Nómina > Periodos: Buscar (docs/es/gestion-humana/periodos.md). */
import { mountScreen } from "../../../stylebook/index.js";
import { PantallaBuscar } from "../comun/busqueda.js";
import { PERIODO } from "./periodo.js";

const COLUMNAS = [
    { key: "id", label: "Código", align: "center", fit: true },
    { key: "nombre", label: "Nombre" },
    { key: "dias", label: "Días", align: "center" },
];

mountScreen({
    components: { PantallaBuscar },
    data: () => ({ PERIODO, COLUMNAS }),
    template: '<app-frame><pantalla-buscar :parametro="PERIODO" :columnas="COLUMNAS" ejemplo="Nombre o días" /></app-frame>',
});
