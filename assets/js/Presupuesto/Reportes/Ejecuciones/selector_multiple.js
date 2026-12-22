/**
 * Una lista de varias opciones ({ codigo, nombre }) con buscador, como
 * componente de Vue 3: ninguna elegida es "todas". Se cierra al hacer clic por
 * fuera. La usan la ejecución de gastos por dependencia y los reportes de
 * compromisos, de disponibilidades y PAC. Estilos: `.selector-multiple` de
 * css/style.css.
 */
export const SelectorMultiple = {
    props: {
        modelValue: { type: Array, required: true },
        opciones: { type: Array, required: true },
        vacio: { type: String, default: "Todos" },
        mostrarNombre: { type: Boolean, default: true },
    },
    emits: ["update:modelValue"],
    data() {
        return { strBuscar: "" };
    },
    computed: {
        visibles() {
            const texto = this.strBuscar.trim().toLowerCase();
            return texto ? this.opciones.filter((opcion) => (opcion.codigo + " " + opcion.nombre).toLowerCase().includes(texto)) : this.opciones;
        },
        elegidas: {
            get() {
                return this.modelValue;
            },
            set(valor) {
                this.$emit("update:modelValue", valor);
            },
        },
    },
    mounted() {
        document.addEventListener("click", this.cerrarPorFuera);
    },
    beforeUnmount() {
        document.removeEventListener("click", this.cerrarPorFuera);
    },
    methods: {
        cerrarPorFuera(evento) {
            // composedPath: al quitar una ficha, su botón ya no está en la página.
            if (!evento.composedPath().includes(this.$el)) {
                this.$el.open = false;
            }
        },
        nombre(codigo) {
            return this.opciones.find((opcion) => opcion.codigo == codigo)?.nombre ?? "";
        },
        quitar(codigo) {
            this.elegidas = this.modelValue.filter((elegida) => elegida != codigo);
        },
    },
    template: `
        <details class="ejecucion-gastos__fuentes selector-multiple">
            <summary>
                <span v-if="!modelValue.length" class="selector-multiple__vacio">{{ vacio }}</span>
                <span v-else class="ejecucion-gastos__elegidas">
                    <span v-for="codigo in modelValue" :key="codigo" class="ejecucion-gastos__ficha" :title="nombre(codigo)">
                        {{ codigo }}
                        <button type="button" aria-label="Quitar" @click.prevent.stop="quitar(codigo)">×</button>
                    </span>
                </span>
                <svg class="selector-multiple__flecha" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </summary>
            <div class="ejecucion-gastos__lista">
                <input v-if="opciones.length > 8" type="search" v-model="strBuscar" placeholder="Buscar por código o nombre">
                <label v-for="opcion in visibles" :key="opcion.codigo" :class="{ 'selector-multiple__opcion--elegida': modelValue.includes(opcion.codigo) }">
                    <input type="checkbox" :value="opcion.codigo" v-model="elegidas">
                    <strong>{{ opcion.codigo }}</strong> <template v-if="mostrarNombre && opcion.nombre != opcion.codigo">{{ opcion.nombre }}</template>
                </label>
                <span v-if="!visibles.length" class="celda-secundaria">Ninguna opción coincide.</span>
            </div>
        </details>`,
};
