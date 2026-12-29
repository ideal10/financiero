/**
 * <ventana-linea v-model :linea :centros :diferencia @aplicar="datos => …">:
 * writes a new line (`linea` null) or changes the one given. After adding one
 * it stays open for the next, which keeps the third party, the cost center
 * and the detail and proposes what is missing to balance.
 */
import { PagedLookup, toast } from "../../../stylebook/index.js";
import { api, faltantes, nuevaLinea } from "./linea.js";

const COLUMNAS_CUENTA = [{ key: "code", label: "Número de cuenta", fit: true }, { key: "name", label: "Nombre de cuenta" }, { key: "nature", label: "Naturaleza", align: "center", fit: true }];
const COLUMNAS_TERCERO = [{ key: "code", label: "CC/NIT", fit: true }, { key: "name", label: "Nombre" }];
const ID_CUENTA = "linea-cuenta";
const OTRO = { debito: "credito", credito: "debito" };

export const VentanaLinea = {
    components: { PagedLookup },
    props: {
        modelValue: { type: Boolean, required: true },
        linea: { type: Object, default: null },
        /** The active cost centers, as options. */
        centros: { type: Array, required: true },
        /** The debits less the credits of the voucher. */
        diferencia: { type: Number, required: true },
    },
    emits: ["update:modelValue", "aplicar"],
    data: () => ({ datos: nuevaLinea(), /** The value is the proposed one, not typed. */ isPropuesto: false, isRevisada: false, COLUMNAS_CUENTA, COLUMNAS_TERCERO, ID_CUENTA, api }),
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
                this.proponer();
            }
        },
    },
    methods: {
        leerCuenta: ({ cuenta, nombre, naturaleza, tipo }) => ({ code: cuenta, name: nombre, nature: naturaleza, type: tipo }),
        leerTercero: ({ cedulanit, nombre }) => ({ code: cedulanit, name: nombre }),
        esMayor: ({ type }) => type.toLowerCase() === "mayor",

        cerrar() {
            this.$emit("update:modelValue", false);
        },
        proponer() {
            if (this.isNueva && this.diferencia !== 0) {
                this.isPropuesto = true;
                this.datos[this.diferencia > 0 ? "credito" : "debito"] = Math.abs(this.diferencia);
            }
        },
        /** Typing over a proposed value drops it, on either side. */
        escribir(lado, valor) {
            if (this.isPropuesto) {
                this.isPropuesto = false;
                this.datos[OTRO[lado]] = null;
            }
            this.datos[lado] = valor;
        },
        /** A line has debit or credit, not both. */
        estaCerrado(lado) {
            return !this.isPropuesto && Boolean(this.datos[OTRO[lado]]);
        },
        async aplicar() {
            this.isRevisada = true;
            if (Object.values(this.errores).some(Boolean)) {
                return;
            }
            const { datos } = this;
            const nombreCentro = this.opcionesCentro.find(({ value }) => value === datos.centro)?.label ?? "";
            this.$emit("aplicar", { ...datos, nombreCentro });
            if (!this.isNueva) {
                this.cerrar();
                return;
            }
            toast.success("Línea agregada. Puede agregar otra.");
            this.isRevisada = false;
            this.isPropuesto = false;
            this.datos = nuevaLinea({ tercero: datos.tercero, centro: datos.centro, detalle: datos.detalle });
            await this.$nextTick(); // The difference already counts the line just added.
            this.proponer();
            document.getElementById(ID_CUENTA)?.focus();
        },
    },
    template: `
        <ui-modal :model-value="modelValue" size="lg" :title="isNueva ? 'Agregar línea' : 'Cambiar la línea'" @update:model-value="cerrar">
            <ui-form-grid columns="2">
                <paged-lookup :api="api" :id="ID_CUENTA" v-model="datos.cuenta" class="ui-span-full" route="cuentasContables" :read="leerCuenta" :columns="COLUMNAS_CUENTA" label="Cuenta" required title="Cuentas contables auxiliares"
                    placeholder="Clic para buscar la cuenta" search-placeholder="Número o nombre de la cuenta" :row-disabled="esMayor" :error="errores.cuenta" />
                <paged-lookup :api="api" v-model="datos.tercero" class="ui-span-full" route="terceros" :read="leerTercero" :columns="COLUMNAS_TERCERO" label="Tercero" required title="Buscar terceros"
                    placeholder="Clic para buscar el tercero" search-placeholder="Documento o nombre" :error="errores.tercero" />
                <ui-select v-model="datos.centro" class="ui-span-full" label="Centro de costo" required placeholder="Seleccione" :options="opcionesCentro" :error="errores.centro" />
                <ui-input v-model="datos.detalle" class="ui-span-full" label="Detalle" required autocomplete="off" placeholder="Descripción de la línea" :error="errores.detalle" @keydown.enter.prevent="aplicar" />
                <ui-money-input label="Débito" :model-value="datos.debito" :negative="datos.debito < 0" :disabled="estaCerrado('debito')" :error="errores.valor" @update:model-value="escribir('debito', $event)" @keydown.enter.prevent="aplicar" />
                <ui-money-input label="Crédito" :model-value="datos.credito" :negative="datos.credito < 0" :disabled="estaCerrado('credito')" :error="errores.valor" @update:model-value="escribir('credito', $event)" @keydown.enter.prevent="aplicar" />
            </ui-form-grid>
            <ui-alert v-if="isPropuesto" tone="warning">El valor propuesto es lo que falta para cuadrar el comprobante; puede escribir otro.</ui-alert>
            <template #footer>
                <ui-button label="Cerrar" @click="cerrar" />
                <ui-button variant="primary" :label="isNueva ? 'Agregar' : 'Aplicar a la línea'" @click="aplicar" />
            </template>
        </ui-modal>`,
};
