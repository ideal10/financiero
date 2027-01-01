/** Kardex > Unidades de medida (docs/es/almacen/kardex.md). */
import { mountScreen } from "../../../stylebook/index.js";
import { CatalogoKardex } from "./catalogo.js";

mountScreen({
    components: { CatalogoKardex },
    data: () => ({
        COLUMNAS: [{ key: "nombre", label: "Nombre" }, { key: "sigla", label: "Sigla", align: "center" }, { key: "decimales", label: "Decimales", align: "center", format: (admite) => (admite ? "Sí" : "No") }],
        nuevo: () => ({ nombre: "", sigla: "", decimales: false }),
    }),
    template: `
        <catalogo-kardex titulo="Unidades de medida del kardex" icono="calculator" uno="la unidad" muchos="unidades" nota="Dicen si la cantidad de un artículo puede llevar decimales." :columnas="COLUMNAS" :nuevo="nuevo">
            <template #default="{ datos, isSoloLectura }">
                <ui-input v-model="datos.nombre" label="Nombre" required maxlength="50" autocomplete="off" :disabled="isSoloLectura" />
                <ui-input v-model="datos.sigla" label="Sigla" required maxlength="10" autocomplete="off" :disabled="isSoloLectura" />
                <ui-switch v-model="datos.decimales" class="ui-span-full" label="Admite decimales, como 1.5" :disabled="isSoloLectura" />
            </template>
        </catalogo-kardex>`,
});
