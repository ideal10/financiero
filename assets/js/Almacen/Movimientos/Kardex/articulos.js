/** Kardex > Artículos (docs/es/almacen/kardex.md). */
import { mountScreen, page } from "../../../stylebook/index.js";
import { CatalogoKardex } from "./catalogo.js";
import { deCatalogo } from "./comun.js";

/** Las activas y la que ya tiene. */
const opciones = (lista, actual) => lista.filter(({ id, activo }) => activo || id === actual).map(deCatalogo);

mountScreen({
    components: { CatalogoKardex },
    data: () => ({
        COLUMNAS: [
            { key: "codigo", label: "Código", align: "center", fit: true }, { key: "nombre", label: "Nombre" }, { key: "categoria", label: "Categoría" }, { key: "unidad", label: "Unidad", nowrap: true, fit: true },
            { key: "servicio", label: "Clase", nowrap: true, fit: true, format: (isServicio) => (isServicio ? "Servicio" : "Bien") },
        ],
        nuevo: () => ({ codigo: "", nombre: "", categoria_id: null, unidad_id: null, servicio: false }),
    }),
    methods: {
        categorias: (actual) => opciones(page.screen.categorias, actual),
        unidades: (actual) => opciones(page.screen.unidades, actual),
    },
    template: `
        <catalogo-kardex titulo="Artículos del kardex" icono="grid" uno="el artículo" muchos="artículos" nota="Solo los bienes activos entran al kardex. La unidad no cambia después del primer movimiento." :columnas="COLUMNAS" :nuevo="nuevo">
            <template #default="{ datos, isSoloLectura }">
                <ui-input v-model="datos.codigo" label="Código" required maxlength="20" autocomplete="off" :disabled="isSoloLectura" />
                <ui-input v-model="datos.nombre" label="Nombre" required maxlength="255" autocomplete="off" :disabled="isSoloLectura" />
                <ui-combobox v-model="datos.categoria_id" label="Categoría" required placeholder="Escoja la categoría" :options="categorias(datos.categoria_id)" :disabled="isSoloLectura" />
                <ui-combobox v-model="datos.unidad_id" label="Unidad de medida" required placeholder="Escoja la unidad" :options="unidades(datos.unidad_id)" :disabled="isSoloLectura" />
                <ui-switch v-model="datos.servicio" class="ui-span-full" label="Es un servicio: no entra al kardex" :disabled="isSoloLectura" />
            </template>
        </catalogo-kardex>`,
});
