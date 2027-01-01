/** Kardex > Categorías (docs/es/almacen/kardex.md). */
import { mountScreen } from "../../../stylebook/index.js";
import { CatalogoKardex } from "./catalogo.js";

mountScreen({
    components: { CatalogoKardex },
    data: () => ({ COLUMNAS: [{ key: "nombre", label: "Nombre" }], nuevo: () => ({ nombre: "" }) }),
    template: `
        <catalogo-kardex titulo="Categorías del kardex" icono="folder" uno="la categoría" muchos="categorías" nota="Agrupan los artículos en los reportes." :columnas="COLUMNAS" :nuevo="nuevo">
            <template #default="{ datos, isSoloLectura }"><ui-input v-model="datos.nombre" class="ui-span-full" label="Nombre" required maxlength="100" autocomplete="off" :disabled="isSoloLectura" /></template>
        </catalogo-kardex>`,
});
