/**
 * <campo-codigo v-model :catalogo>: a code that is typed, with its name under
 * it. The magnifier, the down arrow or a double click open the search window
 * for who does not know it. v-model is {code, name}, or null while the code is
 * not one of the catalog. Everything else goes on to <ui-input>.
 */
import { PagedLookup } from "../../../stylebook/index.js";
import { api } from "./linea.js";

export const CampoCodigo = {
    components: { PagedLookup },
    inheritAttrs: false,
    props: {
        modelValue: { type: Object, default: null },
        /** One of catalogos.js. */
        catalogo: { type: Object, required: true },
        error: { type: String, default: "" },
    },
    emits: ["update:modelValue"],
    data() {
        return { texto: this.modelValue?.code ?? "", /** Why the typed code is not valid. */ aviso: "" };
    },
    created() {
        /** Only the answer to the last code typed counts. */
        this.turno = 0;
        this.consulta = null;
    },
    methods: {
        escribir(texto) {
            this.turno++;
            this.texto = texto;
            this.aviso = "";
            this.$emit("update:modelValue", null);
        },
        elegir(elegido) {
            this.escribir(elegido.code);
            this.$emit("update:modelValue", elegido);
        },
        /** Reads the name of the typed code. */
        leer() {
            const codigo = this.texto.trim();
            if (codigo && !this.modelValue) {
                this.consulta = this.pedir(codigo, ++this.turno);
            }
            return this.consulta;
        },
        async pedir(codigo, mio) {
            const { ruta, campo } = this.catalogo.nombre;
            const respuesta = await api.post(ruta, { [campo]: codigo }, { quiet: true });
            if (mio !== this.turno) {
                return;
            }
            if (respuesta.status) {
                this.elegir({ code: codigo, name: respuesta.nombre });
            } else {
                this.aviso = respuesta.msg;
            }
        },
        buscar() {
            this.$refs.buscador.open();
        },
    },
    template: `
        <ui-input v-bind="$attrs" :model-value="texto" autocomplete="off" title="Escriba el número, o búsquelo con la flecha abajo o doble clic" :hint="modelValue?.name" :error="aviso || error"
            @update:model-value="escribir" @change="leer" @keydown.enter.prevent="leer" @keydown.down.prevent="buscar" @dblclick="buscar">
            <template #after><ui-button icon="search" icon-only tabindex="-1" :label="catalogo.buscador.title" @click="buscar" /></template>
        </ui-input>
        <paged-lookup v-show="false" ref="buscador" v-bind="catalogo.buscador" :model-value="modelValue" @update:model-value="elegir" />`,
};
