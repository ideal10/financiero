/**
 * <ventana-linea v-model :linea :centros :diferencia @aplicar="datos => …">:
 * writes a new line (`linea` null) or changes the one given. After adding one
 * it stays open for the next.
 */
import { PagedLookup } from "../../../stylebook/index.js";
import { captura } from "./captura.js";
import { CUENTAS, TERCEROS } from "./catalogos.js";
import { faltantes, nuevaLinea } from "./linea.js";

const ID_CUENTA = "linea-cuenta";

export const VentanaLinea = {
    components: { PagedLookup },
    mixins: [captura],
    props: {
        modelValue: { type: Boolean, required: true },
        linea: { type: Object, default: null },
    },
    emits: ["update:modelValue"],
    data: () => ({ CUENTAS, TERCEROS, ID_CUENTA }),
    computed: {
        isNueva() {
            return this.linea === null;
        },
        /** A saved line may have a cost center that is no longer active. */
        opcionesCentro() {
            const { centro, nombreCentro } = this.datos;
            return centro === "" || this.centros.some(({ value }) => value === centro) ? this.centros : [{ value: centro, label: nombreCentro }, ...this.centros];
        },
        errores() {
            return this.isNueva && this.isRevisada ? faltantes(this.datos) : {};
        },
    },
    watch: {
        modelValue(isAbierta) {
            if (isAbierta) {
                this.isRevisada = false;
                this.isPropuesto = false;
                this.datos = this.isNueva ? nuevaLinea() : { ...this.linea };
                if (this.isNueva) {
                    this.proponer();
                }
            }
        },
    },
    methods: {
        cerrar() {
            this.$emit("update:modelValue", false);
        },
        async aplicar() {
            if (!this.isNueva) {
                const nombreCentro = this.opcionesCentro.find(({ value }) => value === this.datos.centro)?.label ?? "";
                this.$emit("aplicar", { ...this.datos, nombreCentro });
                this.cerrar();
            } else if (await this.agregar()) {
                document.getElementById(ID_CUENTA)?.focus();
            }
        },
    },
    template: `
        <ui-modal :model-value="modelValue" size="lg" :title="isNueva ? 'Agregar línea' : 'Cambiar la línea'" @update:model-value="cerrar">
            <ui-form-grid columns="2">
                <paged-lookup v-bind="CUENTAS.buscador" :id="ID_CUENTA" v-model="datos.cuenta" class="ui-span-full" label="Cuenta" required placeholder="Clic para buscar la cuenta" :error="errores.cuenta" />
                <paged-lookup v-bind="TERCEROS.buscador" v-model="datos.tercero" class="ui-span-full" label="Tercero" required placeholder="Clic para buscar el tercero" :error="errores.tercero" />
                <ui-select v-model="datos.centro" class="ui-span-full" label="Centro de costo" required placeholder="Seleccione" :options="opcionesCentro" :error="errores.centro" />
                <ui-input v-model="datos.detalle" class="ui-span-full" label="Detalle" required autocomplete="off" placeholder="Descripción de la línea" :error="errores.detalle" @keydown.enter.prevent="aplicar" />
                <ui-money-input label="Débito" :model-value="datos.debito" :negative="datos.debito < 0" :disabled="estaCerrado('debito')" :error="errores.valor" @update:model-value="escribir('debito', $event)" @keydown.enter.prevent="aplicar" />
                <ui-money-input label="Crédito" :model-value="datos.credito" :negative="datos.credito < 0" :disabled="estaCerrado('credito')" :error="errores.valor" @update:model-value="escribir('credito', $event)" @keydown.enter.prevent="aplicar" />
            </ui-form-grid>
            <ui-alert v-if="isPropuesto" tone="warning" hint>El valor propuesto es lo que falta para cuadrar el comprobante; puede escribir otro.</ui-alert>
            <template #footer>
                <ui-button label="Cerrar" @click="cerrar" />
                <ui-button variant="primary" :label="isNueva ? 'Agregar' : 'Aplicar a la línea'" @click="aplicar" />
            </template>
        </ui-modal>`,
};
