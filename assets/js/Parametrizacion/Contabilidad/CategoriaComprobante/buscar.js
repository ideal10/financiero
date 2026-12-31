/** Parametrización > Contabilidad > Categoria Comprobantes: Buscar (docs/es/contabilidad/parametros-categorias-comprobantes.md). */
import { mountScreen } from "../../../stylebook/index.js";
import { PantallaBuscar } from "../../Nomina/comun/busqueda.js";
import { CATEGORIA } from "./categoria.js";

const COLUMNAS = [
    { key: "codigo", label: "Código", align: "center", fit: true },
    { key: "nombre", label: "Nombre" },
    { key: "tipos", label: "Tipos de comprobante", format: "number", fit: true },
];

mountScreen({
    components: { PantallaBuscar },
    data: () => ({ CATEGORIA, COLUMNAS }),
    template: '<app-frame><pantalla-buscar :parametro="CATEGORIA" :columnas="COLUMNAS" /></app-frame>',
});
