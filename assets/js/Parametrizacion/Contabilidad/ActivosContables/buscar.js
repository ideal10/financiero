/** Programación contable > Activos fijos: Buscar, en la creación, la depreciación y el deterioro (docs/es/contabilidad/programacion-contable.md). */
import { mountScreen } from "../../../stylebook/index.js";
import { PantallaBuscar } from "../../Nomina/comun/busqueda.js";
import { ACTIVO } from "./activo.js";

const COLUMNAS = [
    { key: "id", label: "Registro", align: "center", fit: true },
    { key: "codigo", label: "Código del activo", fit: true },
    { key: "nombre", label: "Tipo de activo", secondary: "grupo" },
    { key: "cuentas", label: "Filas de cuentas", align: "right", fit: true },
];

mountScreen({
    components: { PantallaBuscar },
    data: () => ({ ACTIVO, COLUMNAS }),
    template: "<app-frame><pantalla-buscar :parametro=\"ACTIVO\" :columnas=\"COLUMNAS\" /></app-frame>",
});
