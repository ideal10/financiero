/**
 * <linea-nueva v-model:pendiente :centros :diferencia @aplicar="datos => …">:
 * the fields where Crear writes its lines one after another, always in view.
 * Enter in the detail or in a value adds the line. `pendiente` says that there
 * is something written that is not in the voucher yet.
 */
import { CampoCodigo } from "./campo_codigo.js";
import { captura } from "./captura.js";
import { CUENTAS, TERCEROS } from "./catalogos.js";
import { faltantes } from "./linea.js";

/** The field to go to for what is missing. */
const CAMPOS = { cuenta: "nueva-cuenta", tercero: "nueva-tercero", centro: "nueva-centro", detalle: "nueva-detalle", valor: "nueva-debito" };
const irA = (campo) => document.getElementById(CAMPOS[campo])?.focus();

export const LineaNueva = {
    components: { CampoCodigo },
    mixins: [captura],
    props: { pendiente: { type: Boolean, default: false } },
    emits: ["update:pendiente"],
    data: () => ({ isAgregando: false, CUENTAS, TERCEROS }),
    computed: {
        errores() {
            return this.isRevisada ? faltantes(this.datos) : {};
        },
        /** What is kept from the line before and the proposed value do not count. */
        hayPendiente() {
            const { cuenta, debito, credito } = this.datos;
            return cuenta !== null || (!this.isPropuesto && Boolean(debito || credito));
        },
    },
    watch: {
        hayPendiente(hay) {
            this.$emit("update:pendiente", hay);
        },
        /** The proposal follows the lines, which also change in the table. */
        diferencia() {
            if (this.isPropuesto || !(this.datos.debito || this.datos.credito)) {
                this.isPropuesto = false;
                Object.assign(this.datos, { debito: null, credito: null });
                this.proponer();
            }
        },
    },
    methods: {
        avisoDe(lado) {
            return this.isPropuesto && this.datos[lado] ? "Propuesto para cuadrar" : "";
        },
        async enviar() {
            if (this.isAgregando) {
                return;
            }
            this.isAgregando = true;
            await Promise.all([this.$refs.cuenta.leer(), this.$refs.tercero.leer()]); // A code may still be waiting for its name.
            const isAgregada = await this.agregar();
            this.isAgregando = false;
            irA(isAgregada ? "cuenta" : Object.keys(CAMPOS).find((campo) => this.errores[campo]));
        },
    },
    template: `
        <ui-panel title="Nueva línea">
            <template #actions><ui-button size="sm" variant="primary" icon="add" label="Agregar (Enter)" @click="enviar" /></template>
            <ui-form-grid columns="12">
                <campo-codigo id="nueva-cuenta" ref="cuenta" :key="datos.id" v-model="datos.cuenta" class="ui-span-2" :catalogo="CUENTAS" label="Cuenta" required placeholder="Número" :error="errores.cuenta" />
                <campo-codigo id="nueva-tercero" ref="tercero" v-model="datos.tercero" class="ui-span-2" :catalogo="TERCEROS" label="Tercero" required placeholder="CC/NIT" :error="errores.tercero" />
                <ui-select id="nueva-centro" v-model="datos.centro" class="ui-span-2" label="Centro de costo" required placeholder="Seleccione" :options="centros" :error="errores.centro" />
                <ui-input id="nueva-detalle" v-model="datos.detalle" class="ui-span-2" label="Detalle" required autocomplete="off" placeholder="Descripción de la línea" :error="errores.detalle" @keydown.enter.prevent="enviar" />
                <ui-money-input id="nueva-debito" class="ui-span-2" label="Débito" :model-value="datos.debito" :disabled="estaCerrado('debito')" :hint="avisoDe('debito')" :error="errores.valor" @focus="$event.target.select()" @update:model-value="escribir('debito', $event)" @keydown.enter.prevent="enviar" />
                <ui-money-input id="nueva-credito" class="ui-span-2" label="Crédito" :model-value="datos.credito" :disabled="estaCerrado('credito')" :hint="avisoDe('credito')" :error="errores.valor" @focus="$event.target.select()" @update:model-value="escribir('credito', $event)" @keydown.enter.prevent="enviar" />
            </ui-form-grid>
        </ui-panel>`,
};
