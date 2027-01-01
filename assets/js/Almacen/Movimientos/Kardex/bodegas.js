/** Kardex > Bodegas (docs/es/almacen/kardex.md). */
import { mountScreen, page } from "../../../stylebook/index.js";
import { CatalogoKardex } from "./catalogo.js";

mountScreen({
    components: { CatalogoKardex },
    data: () => ({
        COLUMNAS: [{ key: "codigo", label: "Código", align: "center", fit: true }, { key: "nombre", label: "Nombre" }, { key: "metodo_nombre", label: "Método de valuación" }],
        nuevo: () => ({ codigo: "", nombre: "", metodo: null }),
    }),
    methods: {
        /** Los habilitados y, si es otro, el que ya tiene. */
        metodos: ({ metodo, metodo_nombre: label }) => (!metodo || !label || page.screen.metodos.some(({ value }) => value === metodo) ? page.screen.metodos : [...page.screen.metodos, { value: metodo, label }]),
    },
    template: `
        <catalogo-kardex titulo="Bodegas del kardex" icono="store" uno="la bodega" muchos="bodegas" nota="Cada bodega calcula el costo de lo que sale con su método. El método no cambia después del primer movimiento." :columnas="COLUMNAS" :nuevo="nuevo">
            <template #default="{ datos, isSoloLectura }">
                <ui-input v-model="datos.codigo" label="Código" required maxlength="10" autocomplete="off" :disabled="isSoloLectura" />
                <ui-input v-model="datos.nombre" label="Nombre" required maxlength="100" autocomplete="off" :disabled="isSoloLectura" />
                <ui-option-cards v-model="datos.metodo" class="ui-span-full" label="Método de valuación" required :options="metodos(datos)" :disabled="isSoloLectura" />
            </template>
        </catalogo-kardex>`,
});
