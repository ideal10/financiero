/** Parametrización > Almacén > Bodegas del inventario (docs/es/almacen/inventario.md). */
import { mountScreen } from "../../stylebook/index.js";
import { CatalogoInventario } from "./catalogo.js";

mountScreen({
    components: { CatalogoInventario },
    data: () => ({
        COLUMNAS: [
            { key: "codigo", label: "Código", align: "center", fit: true },
            { key: "nombre", label: "Nombre" },
            { key: "activo", label: "Estado", align: "center", fit: true },
        ],
        nueva: () => ({ codigo: "", nombre: "" }),
        leer: ({ codigo, nombre, activo }) => ({ codigo, nombre, activo }),
    }),
    template: `
        <catalogo-inventario titulo="Buscar Bodegas del Inventario" uno="la bodega" muchos="bodegas" nota="Son los sitios donde se guardan los artículos. Una bodega con existencias no se puede desactivar." :columnas="COLUMNAS" :nuevo="nueva" :leer="leer">
            <template #default="{ datos, isNuevo }">
                <ui-input v-model="datos.codigo" label="Código" required maxlength="10" autocomplete="off" :disabled="!isNuevo" />
                <ui-input v-model="datos.nombre" label="Nombre" required maxlength="100" autocomplete="off" />
            </template>
        </catalogo-inventario>`,
});
