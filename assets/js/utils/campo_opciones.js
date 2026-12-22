/**
 * A text field with a list of suggestions that takes any other text too,
 * instead of <datalist>, whose list the browser draws its own way. Opening it
 * shows every option; typing filters them. The arrows, Enter and Escape work.
 * Its look is .campo-opciones in css/style.css.
 *
 * An option is its text or { valor, detalle, aviso }: valor is what the field
 * takes. With remoto the page searches: it answers @buscar, sent on opening
 * and while typing, by changing opciones; vacio is said when there are none.
 *
 *     <campo-opciones id="tipo" v-model="tipo" :opciones="tipos"></campo-opciones>
 */
const normal = (texto) => String(texto ?? "").normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase().trim();

export const CampoOpciones = {
    props: { modelValue: { type: String, default: "" }, opciones: { type: Array, default: () => [] }, id: { type: String, required: true }, maxlength: { type: [String, Number], default: 200 }, placeholder: { type: String, default: "Elija o escriba" },
        remoto: { type: Boolean, default: false }, vacio: { type: String, default: "" } },
    emits: ["update:modelValue", "buscar"],
    data: () => ({ isAbierto: false, isFiltrando: false, intActiva: -1 }),
    computed: {
        arrOpciones() {
            return this.opciones.map((opcion) => (typeof opcion === "string" ? { valor: opcion } : opcion));
        },
        arrVisibles() {
            return this.isFiltrando && !this.remoto ? this.arrOpciones.filter(({ valor }) => normal(valor).includes(normal(this.modelValue))) : this.arrOpciones;
        },
        strAviso() {
            if (this.remoto) {
                return this.arrVisibles.length ? "" : this.vacio;
            }
            const isOtro = this.modelValue.trim() !== "" && !this.arrOpciones.some(({ valor }) => normal(valor) === normal(this.modelValue));
            return isOtro ? `«${this.modelValue.trim()}» no está en la lista; se guarda como lo escribió.` : "";
        },
    },
    methods: {
        abrir() {
            if (this.isAbierto) {
                return;
            }
            this.isAbierto = true;
            this.isFiltrando = false;
            this.intActiva = this.arrOpciones.findIndex(({ valor }) => valor === this.modelValue);
            this.pedir(this.intActiva >= 0 ? "" : this.modelValue);
            this.mostrar(this.$refs.lista);
        },
        cerrar() {
            this.isAbierto = false;
        },
        escribir(evento) {
            this.$emit("update:modelValue", evento.target.value);
            this.isAbierto = true;
            this.isFiltrando = true;
            this.intActiva = -1;
            this.pedir(evento.target.value);
        },
        /** A short wait, so typing a word is one search. */
        pedir(texto) {
            if (this.remoto) {
                clearTimeout(this.intPausa);
                this.intPausa = setTimeout(() => this.$emit("buscar", texto.trim()), 250);
            }
        },
        elegir({ valor }) {
            clearTimeout(this.intPausa);
            this.$emit("update:modelValue", valor);
            this.cerrar();
        },
        mover(pasos) {
            if (!this.isAbierto) {
                this.abrir();
                return;
            }
            const total = this.arrVisibles.length;
            if (total) {
                this.intActiva = this.intActiva < 0 ? (pasos > 0 ? 0 : total - 1) : (this.intActiva + pasos + total) % total;
                this.$nextTick(() => this.mostrar(this.$refs.lista?.children[this.intActiva]));
            }
        },
        aceptar(evento) {
            if (this.isAbierto) {
                evento.preventDefault();
                if (this.arrVisibles[this.intActiva] !== undefined) {
                    this.elegir(this.arrVisibles[this.intActiva]);
                }
                this.cerrar();
            }
        },
        mostrar(elemento) {
            this.$nextTick(() => (elemento ?? this.$refs.lista)?.scrollIntoView({ block: "nearest" }));
        },
    },
    template: `
        <div class="campo-opciones">
            <input :id="id" type="text" role="combobox" autocomplete="off" aria-autocomplete="list" :aria-expanded="isAbierto" :aria-controls="id + '-lista'" :aria-activedescendant="isAbierto && intActiva >= 0 ? id + '-' + intActiva : undefined"
                :value="modelValue" :maxlength="maxlength" :placeholder="placeholder" @input="escribir" @focus="abrir" @click="abrir" @blur="cerrar"
                @keydown.down.prevent="mover(1)" @keydown.up.prevent="mover(-1)" @keydown.enter="aceptar" @keydown.esc="cerrar">
            <svg class="campo-opciones__flecha" viewBox="0 0 24 24" aria-hidden="true"><path d="M7.41 8.59L12 13.17l4.59-4.58L18 10l-6 6-6-6 1.41-1.41z"/></svg>
            <div v-show="isAbierto && (arrVisibles.length || strAviso)" class="campo-opciones__caja" @mousedown.prevent>
                <ul :id="id + '-lista'" ref="lista" role="listbox">
                    <li v-for="(opcion, index) in arrVisibles" :id="id + '-' + index" :key="opcion.valor" role="option" :aria-selected="opcion.valor === modelValue" :class="{ 'is-activa': index === intActiva }" @mouseenter="intActiva = index" @click="elegir(opcion)">{{ opcion.valor }}<span v-if="opcion.aviso" class="campo-opciones__aviso">{{ opcion.aviso }}</span><span v-if="opcion.detalle" class="campo-opciones__detalle">{{ opcion.detalle }}</span></li>
                </ul>
                <p v-if="strAviso">{{ strAviso }}</p>
            </div>
        </div>`,
};
