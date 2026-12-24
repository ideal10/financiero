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
 * With cerrada it replaces a <select>: only an option can be chosen. Each one
 * is { codigo, valor }, the field takes the codigo, Enter chooses the first
 * match, and leaving without choosing puts back what was chosen.
 *
 *     <campo-opciones id="tipo" v-model="tipo" :opciones="tipos"></campo-opciones>
 *     <campo-opciones id="tipo" v-model="codigo" :opciones="tipos" cerrada placeholder="Seleccione"></campo-opciones>
 */
const normal = (texto) => String(texto ?? "").normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase().trim();

export const CampoOpciones = {
    props: { modelValue: { type: String, default: "" }, opciones: { type: Array, default: () => [] }, id: { type: String, required: true }, maxlength: { type: [String, Number], default: 200 }, placeholder: { type: String, default: "Elija o escriba" },
        remoto: { type: Boolean, default: false }, vacio: { type: String, default: "" }, cerrada: { type: Boolean, default: false } },
    emits: ["update:modelValue", "buscar"],
    data: () => ({ isAbierto: false, isFiltrando: false, intActiva: -1, strTexto: "" }),
    computed: {
        arrOpciones() {
            return this.opciones.map((opcion) => (typeof opcion === "string" ? { valor: opcion } : opcion));
        },
        /** What the field shows: the text itself or, with cerrada, the one of the chosen option unless it is being searched. */
        strMostrado() {
            if (!this.cerrada) {
                return this.modelValue;
            }
            return this.isFiltrando ? this.strTexto : this.arrOpciones.find(({ codigo }) => codigo === this.modelValue)?.valor ?? "";
        },
        arrVisibles() {
            return this.isFiltrando && !this.remoto ? this.arrOpciones.filter(({ valor }) => normal(valor).includes(normal(this.strMostrado))) : this.arrOpciones;
        },
        strAviso() {
            if (this.remoto) {
                return this.arrVisibles.length ? "" : this.vacio;
            }
            if (this.cerrada) {
                return this.arrVisibles.length ? "" : this.vacio || "Ninguna opción coincide.";
            }
            const isOtro = this.modelValue.trim() !== "" && !this.arrOpciones.some(({ valor }) => normal(valor) === normal(this.modelValue));
            return isOtro ? `«${this.modelValue.trim()}» no está en la lista; se guarda como lo escribió.` : "";
        },
    },
    methods: {
        clave(opcion) {
            return this.cerrada ? opcion.codigo : opcion.valor;
        },
        abrir() {
            if (this.cerrada && !this.isFiltrando) {
                this.$refs.campo.select();
            }
            if (this.isAbierto) {
                return;
            }
            this.isAbierto = true;
            this.isFiltrando = false;
            this.intActiva = this.arrOpciones.findIndex((opcion) => this.clave(opcion) === this.modelValue);
            this.pedir(this.intActiva >= 0 ? "" : this.modelValue);
            this.mostrar(this.$refs.lista);
        },
        cerrar() {
            this.isAbierto = false;
            if (this.cerrada) {
                this.isFiltrando = false;
            }
        },
        escribir(evento) {
            this.strTexto = evento.target.value;
            if (!this.cerrada) {
                this.$emit("update:modelValue", this.strTexto);
            }
            this.isAbierto = true;
            this.isFiltrando = true;
            this.intActiva = this.cerrada && this.strTexto.trim() !== "" ? 0 : -1;
            this.pedir(evento.target.value);
        },
        /** A short wait, so typing a word is one search. */
        pedir(texto) {
            if (this.remoto) {
                clearTimeout(this.intPausa);
                this.intPausa = setTimeout(() => this.$emit("buscar", texto.trim()), 250);
            }
        },
        elegir(opcion) {
            clearTimeout(this.intPausa);
            if (this.clave(opcion) !== this.modelValue) {
                this.$emit("update:modelValue", this.clave(opcion));
            }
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
            <input :id="id" ref="campo" type="text" role="combobox" autocomplete="off" aria-autocomplete="list" :aria-expanded="isAbierto" :aria-controls="id + '-lista'" :aria-activedescendant="isAbierto && intActiva >= 0 ? id + '-' + intActiva : undefined"
                :value="strMostrado" :maxlength="maxlength" :placeholder="placeholder" @input="escribir" @focus="abrir" @click="abrir" @blur="cerrar"
                @keydown.down.prevent="mover(1)" @keydown.up.prevent="mover(-1)" @keydown.enter="aceptar" @keydown.esc="cerrar">
            <svg class="campo-opciones__flecha" viewBox="0 0 24 24" aria-hidden="true"><path d="M7.41 8.59L12 13.17l4.59-4.58L18 10l-6 6-6-6 1.41-1.41z"/></svg>
            <div v-show="isAbierto && (arrVisibles.length || strAviso)" class="campo-opciones__caja" @mousedown.prevent>
                <ul :id="id + '-lista'" ref="lista" role="listbox">
                    <li v-for="(opcion, index) in arrVisibles" :id="id + '-' + index" :key="clave(opcion)" role="option" :aria-selected="clave(opcion) === modelValue" :class="{ 'is-activa': index === intActiva }" @mouseenter="intActiva = index" @click="elegir(opcion)">{{ opcion.valor }}<span v-if="opcion.aviso" class="campo-opciones__aviso">{{ opcion.aviso }}</span><span v-if="opcion.detalle" class="campo-opciones__detalle">{{ opcion.detalle }}</span></li>
                </ul>
                <p v-if="strAviso">{{ strAviso }}</p>
            </div>
        </div>`,
};
