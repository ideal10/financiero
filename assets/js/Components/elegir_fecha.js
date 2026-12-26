/**
 * La fecha de un documento, igual en todas las pantallas: el campo, los
 * botones Ayer y Hoy, y la fecha en palabras. Son tres casillas: va directo en
 * .panel-formulario__rejilla.
 *
 * Donde el servidor revisa el periodo cerrado del usuario (Tesorería), abierto
 * es lo que respondió `previsualizar` y revisada, la fecha a la que
 * corresponde; con otra fecha no se afirma nada:
 *
 *     <elegir-fecha v-model="strFecha" :abierto="isPeriodoAbierto" :revisada="strFechaRevisada" :revisando="isRevisando"></elegir-fecha>
 *
 * Presupuesto no revisa el periodo: sin abierto no se habla de él. minima y
 * maxima (Y-m-d, pueden ir vacías) son los límites que la pantalla conoce; el
 * servidor puede tener otros, así que estar dentro no se anuncia como permitido:
 *
 *     <elegir-fecha v-model="strFecha" campo="cdp-fecha" etiqueta="Fecha del CDP" :minima="strFechaMinima" @change="cambiarFecha()"></elegir-fecha>
 *
 * minimaVigencia es la fecha del último documento de una vigencia: solo limita
 * las fechas de ese año, y la pantalla la vuelve a pedir si la fecha cambia de año.
 *
 * @change avisa como el de un input: al terminar de escribir, o al oprimir un
 * botón que cambie la fecha.
 */
const ymd = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");

const dmy = (fecha) => fecha.split("-").reverse().join("/");

/** "2026-12-25" => "viernes, 25 de diciembre de 2026". */
const enPalabras = (fecha) => new Date(fecha + "T00:00:00").toLocaleDateString("es-CO", { weekday: "long", day: "numeric", month: "long", year: "numeric" });

export const ElegirFecha = {
    props: {
        modelValue: { type: String, default: "" },
        /** El id del input: distinto si hay dos fechas en la pantalla. */
        campo: { type: String, default: "fecha" },
        etiqueta: { type: String, default: "Fecha" },
        minima: { type: String, default: "" },
        minimaVigencia: { type: String, default: "" },
        maxima: { type: String, default: "" },
        /** null: la pantalla no revisa el periodo. */
        abierto: { type: Boolean, default: null },
        revisada: { type: String, default: "" },
        revisando: { type: Boolean, default: false },
    },
    emits: ["update:modelValue", "change"],
    computed: {
        rapidas() {
            const hoy = new Date();
            return [
                { nombre: "Ayer", fecha: ymd(new Date(hoy.getFullYear(), hoy.getMonth(), hoy.getDate() - 1)) },
                { nombre: "Hoy", fecha: ymd(hoy) },
            ].map((opcion) => ({ ...opcion, isFuera: this.isFuera(opcion.fecha) }));
        },
        /** La primera fecha del año escogido: la mayor de las dos mínimas. */
        desde() {
            const deLaVigencia = this.minimaVigencia.slice(0, 4) === this.modelValue.slice(0, 4) ? this.minimaVigencia : "";
            return deLaVigencia > this.minima ? deLaVigencia : this.minima;
        },
        limites() {
            if (this.maxima && this.desde > this.maxima) {
                return "Ninguna fecha cabe: el documento anterior es del " + dmy(this.desde) + " y el siguiente, del " + dmy(this.maxima);
            }
            const limites = [this.desde && "desde el " + dmy(this.desde), this.maxima && "hasta el " + dmy(this.maxima)].filter(Boolean).join(" ");
            return limites && "Se admite fecha " + limites;
        },
        /** La etiqueta de la tercera casilla; sin clase no hay nada que avisar. */
        aviso() {
            if (this.modelValue === "") {
                return { clase: "badge-warning", texto: "Sin fecha" };
            }
            if (this.isFuera(this.modelValue)) {
                return { clase: "badge-danger", texto: "Fuera de las fechas permitidas" };
            }
            if (this.abierto === null) {
                return { clase: "", texto: "" };
            }
            if (this.revisada !== this.modelValue) {
                return { clase: "badge-warning", texto: this.revisando ? "Revisando…" : "Sin revisar" };
            }
            return this.abierto ? { clase: "badge-success", texto: "Abierto" } : { clase: "badge-danger", texto: "Cerrado para usted" };
        },
        detalle() {
            return this.modelValue === "" ? "Elija la fecha" : enPalabras(this.modelValue);
        },
    },
    methods: {
        isFuera(fecha) {
            return fecha < this.minima || (fecha.slice(0, 4) === this.minimaVigencia.slice(0, 4) && fecha < this.minimaVigencia) || (this.maxima !== "" && fecha > this.maxima);
        },
        elegir(fecha) {
            if (fecha === this.modelValue) {
                return;
            }
            this.$emit("update:modelValue", fecha);
            this.$emit("change");
        },
    },
    template: `
        <label class="selector-catalogo" :class="{ 'selector-catalogo--elegido': modelValue }" :for="campo" @click="$refs.fecha.showPicker?.()">
            <span class="selector-catalogo__etiqueta">{{ etiqueta }}<span class="text-danger">*</span></span>
            <input type="date" :id="campo" ref="fecha" class="selector-catalogo__campo" :min="minima || null" :max="maxima || null" :value="modelValue" @input="$emit('update:modelValue', $event.target.value)" @change="$emit('change')">
        </label>
        <div class="form-control">
            <span class="form-label" :id="campo + 'Rapida'">Elegir rápido</span>
            <div class="segmentado" role="group" :aria-labelledby="campo + 'Rapida'">
                <button v-for="opcion in rapidas" :key="opcion.nombre" type="button" :disabled="opcion.isFuera" :title="opcion.isFuera ? 'Fuera de las fechas permitidas' : null" :class="{ 'segmentado--activo': modelValue === opcion.fecha }" :aria-pressed="modelValue === opcion.fecha" @click="elegir(opcion.fecha)">{{ opcion.nombre }}</button>
            </div>
        </div>
        <dl class="datos-rubro" aria-live="polite">
            <div class="datos-rubro__completo"><dt>{{ abierto === null ? 'Fecha elegida' : 'Periodo' }}</dt><dd><span v-if="aviso.clase" class="badge" :class="aviso.clase">{{ aviso.texto }}</span><div class="celda-secundaria">{{ detalle }}</div><div v-if="limites" class="celda-secundaria">{{ limites }}</div></dd></div>
        </dl>`,
};
