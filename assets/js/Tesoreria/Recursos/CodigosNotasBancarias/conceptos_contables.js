/**
 * <conceptos-contables :codigo :programacion @actualizar>: las cuentas que
 * tiene parametrizadas el concepto contable escogido, y a dónde ir a crearlo o
 * modificarlo. Esas páginas se abren en otra pestaña; al volver, lee todo otra
 * vez y emite `actualizar` para que la pantalla recargue su lista.
 */
import { formatDate, page } from "../../../stylebook/index.js";
import { api } from "./codigo.js";

/** El tipo de los conceptos de las notas bancarias (ConceptoContable::TYPES). */
const TIPO = "GB";
const LADOS = { debit: "Débito", credit: "Crédito" };

export const ConceptosContables = {
    props: { codigo: { type: String, required: true }, programacion: { type: Object, required: true } },
    emits: ["actualizar"],
    data: () => ({ concepto: null, error: "", isLeyendo: false, isAbierto: false, muestraOtras: false, lectura: 0, LADOS }),
    computed: {
        tipo() {
            return this.programacion.tipos[TIPO];
        },
        /** Primero las de débito, como las lee contabilidad. */
        cuentas() {
            return Object.keys(LADOS).flatMap((lado) => this.concepto.current.filter(({ side }) => side === lado)).map((cuenta, i) => ({ ...cuenta, label: LADOS[cuenta.side], key: `cuenta-${i}` }));
        },
    },
    watch: {
        codigo: { immediate: true, handler: "leer" },
    },
    mounted() {
        window.addEventListener("focus", this.alVolver);
    },
    unmounted() {
        window.removeEventListener("focus", this.alVolver);
    },
    methods: {
        formatDate,
        async leer() {
            const mia = ++this.lectura;
            Object.assign(this, { concepto: null, error: "", muestraOtras: false, isLeyendo: this.codigo !== "" });
            if (this.codigo === "") {
                return;
            }
            const respuesta = await api.post("concepto", { tipo: TIPO, codigo: this.codigo }, { quiet: true });
            if (mia === this.lectura) {
                this.isLeyendo = false;
                this.concepto = respuesta.concepto ?? null;
                this.error = respuesta.status ? (respuesta.concepto ? "" : "Este concepto ya no existe. Escoja otro.") : respuesta.msg;
            }
        },
        alVolver() {
            if (this.isAbierto) {
                this.isAbierto = false;
                this.leer();
                this.$emit("actualizar");
            }
        },
        abrir(ruta) {
            this.isAbierto = true;
            window.open(`${page.url}/${ruta}`, "_blank", "noopener");
        },
    },
    template: `
        <ui-panel title="Cuentas de los conceptos" :count="codigo ? 1 : null" aria-live="polite">
            <template v-if="programacion.puede_modificar && concepto" #actions><ui-button size="sm" label="Modificar" title="Abre el concepto en otra pestaña, sin perder lo que lleva aquí" @click="abrir(tipo.edit + encodeURIComponent(codigo))" /></template>
            <ui-empty v-if="!codigo" icon="book" title="Escoja un concepto contable" text="Aquí verá las cuentas que tiene parametrizadas." />
            <template v-else>
                <ui-details :items="[{ label: tipo.name, key: 'concepto', wide: true }]">
                    <template #concepto><strong>{{ codigo }}</strong> {{ concepto?.name }}<span class="ui-secondary">{{ tipo.purpose }}</span></template>
                </ui-details>
                <ui-skeleton v-if="isLeyendo" />
                <ui-alert v-else-if="error" tone="danger" :message="error" />
                <template v-else>
                    <ui-alert v-if="!cuentas.length" tone="warning" message="No tiene cuentas vigentes hoy: lo que lo use no se podrá contabilizar bien." />
                    <ui-details v-else :items="cuentas">
                        <template v-for="cuenta in cuentas" :key="cuenta.key" #[cuenta.key]>
                            <strong>{{ cuenta.account }}</strong>
                            <div v-if="cuenta.exists">{{ cuenta.name }}</div>
                            <div v-else><ui-badge tone="danger" label="No está en el plan de cuentas" /></div>
                            <span class="ui-secondary">Centro de costo {{ cuenta.cost_center }}{{ cuenta.cost_center_name ? ' - ' + cuenta.cost_center_name : '' }}</span>
                            <span class="ui-secondary">Desde el {{ formatDate(cuenta.starts_on) }}</span>
                        </template>
                    </ui-details>
                    <div v-if="concepto.others.length">
                        <ui-button size="sm" variant="ghost" :icon="muestraOtras ? 'chevron-up' : 'chevron-down'" :aria-expanded="muestraOtras ? 'true' : 'false'" :label="'Otras fechas (' + concepto.others.length + ')'" @click="muestraOtras = !muestraOtras" />
                        <template v-if="muestraOtras"><span v-for="(cuenta, i) in concepto.others" :key="i" class="ui-secondary">{{ cuenta.upcoming ? 'Empezará el' : 'Desde el' }} {{ formatDate(cuenta.starts_on) }} · {{ LADOS[cuenta.side] }} · CC {{ cuenta.cost_center }} · <strong>{{ cuenta.account }}</strong> {{ cuenta.name }}</span></template>
                    </div>
                </template>
            </template>
            <ui-alert title="¿No encuentra el concepto o le falta una cuenta?">
                {{ programacion.puede_modificar ? 'Puede crearlo o modificarlo sin perder lo que lleva aquí: se abre en otra pestaña y, al volver, esta lista se actualiza.' : 'Pídale a quien administra la contabilidad que lo cree o lo modifique.' }}
                Está en {{ programacion.menu }}.
            </ui-alert>
            <template v-if="programacion.puede_modificar" #footer><ui-button size="sm" :label="'Crear ' + tipo.name.replace('Concepto', 'concepto')" @click="abrir(tipo.create)" /></template>
        </ui-panel>`,
};
