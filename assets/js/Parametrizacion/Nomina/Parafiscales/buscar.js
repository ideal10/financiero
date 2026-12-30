/** Parametrización > Nómina > Parafiscales: Buscar (docs/es/gestion-humana/parafiscales.md). */
import { mountScreen } from "../../../stylebook/index.js";
import { PantallaBuscar } from "../comun/busqueda.js";
import { PARAFISCAL } from "./parafiscal.js";

const COLUMNAS = [
    { key: "codigo", label: "Código", align: "center", fit: true },
    { key: "nombre", label: "Nombre" },
    { key: "tipo", label: "Tipo", align: "center" },
    { key: "porcentaje", label: "Porcentaje", align: "right", format: (porcentaje) => `${porcentaje} %` },
];

mountScreen({
    components: { PantallaBuscar },
    data: () => ({ PARAFISCAL, COLUMNAS }),
    template: '<app-frame><pantalla-buscar :parametro="PARAFISCAL" :columnas="COLUMNAS" /></app-frame>',
});
