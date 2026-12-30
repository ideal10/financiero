/**
 * <ventana-linea v-model :linea :documento :tipo :centros @aplicar="linea => …">:
 * agrega un artículo al documento (`linea` null) o cambia el que se le da.
 * Después de agregar uno queda abierta para el siguiente.
 */
import { PagedLookup, formatMoney, round2, toast } from "../../stylebook/index.js";
import { api, cantidad } from "./comun.js";

const ARTICULOS = {
    api,
    route: "articulos",
    read: ({ codigo, nombre, ...articulo }) => ({ ...articulo, code: codigo, name: nombre }),
    columns: [
        { key: "code", label: "Código", fit: true },
        { key: "name", label: "Nombre" },
        { key: "unidad", label: "Unidad", fit: true },
        { key: "existencia", label: "Existencia", align: "right", fit: true, format: cantidad },
    ],
    title: "Artículos",
    searchPlaceholder: "Código o nombre",
};

const CUENTAS = {
    api,
    route: "cuentas",
    read: ({ code, name, type }) => ({ code, name, type }),
    columns: [{ key: "code", label: "Cuenta", fit: true }, { key: "name", label: "Nombre" }],
    title: "Cuentas contables auxiliares",
    searchPlaceholder: "Número o nombre de la cuenta",
    rowDisabled: ({ type }) => type.toLowerCase() !== "auxiliar",
};

/** El centro y la cuenta suelen repetirse de una línea a otra. */
const vacia = ({ centro = "", cuenta = null } = {}) => ({ articulo: null, cantidad: null, costo: null, referencia: "", capa: "", centro, cuenta });

export const VentanaLinea = {
    components: { PagedLookup },
    props: {
        modelValue: { type: Boolean, required: true },
        linea: { type: Object, default: null },
        documento: { type: Object, required: true },
        /** El tipo de documento, como lo da el servidor. */
        tipo: { type: Object, required: true },
        lado: { type: String, required: true },
        centros: { type: Array, required: true },
    },
    emits: ["update:modelValue", "aplicar"],
    data: () => ({ datos: vacia(), capas: [], error: "", turno: 0, ARTICULOS, CUENTAS }),
    computed: {
        isEntrada() {
            return this.lado === "entrada";
        },
        isContable() {
            return this.tipo.comprobante && this.documento.control === "contable";
        },
        extra() {
            return { bodega: this.documento.bodega, control: this.documento.control };
        },
        pideCapa() {
            return !this.isEntrada && Boolean(this.datos.articulo?.pide_referencia);
        },
        opcionesCapa() {
            return this.capas.map((capa) => ({ value: capa.id, label: `${capa.referencia || "Sin serie ni lote"} (hay ${cantidad(capa.cantidad)})` }));
        },
        /** Dos conceptos pueden dar la misma cuenta. */
        contrapartidas() {
            return [...new Map(this.tipo.contrapartidas.map(({ cuenta, nombre }) => [cuenta, { value: cuenta, label: `${cuenta} - ${nombre}` }])).values()];
        },
        unidad() {
            const { articulo } = this.datos;
            return articulo ? `Hay ${cantidad(articulo.existencia)} (${articulo.unidad}) en la bodega.` : "";
        },
        unitario() {
            const { cantidad: cuantos, costo } = this.datos;
            return cuantos > 0 && costo !== null ? `Cada uno a ${formatMoney(round2(costo / cuantos))}.` : "El de todas las unidades, con los impuestos que no se descuentan.";
        },
    },
    watch: {
        modelValue(isAbierta) {
            if (isAbierta) {
                this.error = "";
                this.datos = this.linea ? { ...this.linea } : vacia(this.datos);
                this.leerCapas();
            }
        },
        tipo() {
            this.datos = vacia({ centro: this.datos.centro });
        },
    },
    methods: {
        cerrar() {
            this.$emit("update:modelValue", false);
        },
        elegirArticulo(articulo) {
            Object.assign(this.datos, { articulo, referencia: "", capa: "" });
            this.leerCapas();
        },
        elegirContrapartida(cuenta) {
            this.datos.cuenta = cuenta ? { code: cuenta, name: this.tipo.contrapartidas.find((contrapartida) => contrapartida.cuenta === cuenta).nombre } : null;
        },
        async leerCapas() {
            const turno = ++this.turno;
            this.capas = [];
            if (!this.pideCapa) {
                return;
            }
            const respuesta = await api.post("capas", { ...this.extra, articulo: this.datos.articulo.id }, { quiet: true });
            if (turno === this.turno) {
                this.capas = respuesta.data ?? [];
                this.error = respuesta.status ? "" : respuesta.msg;
            }
        },
        /** Por qué no se puede agregar, con las reglas del servidor; "" si se puede. */
        problema() {
            const { articulo, cantidad: cuantos, costo, referencia, capa, centro, cuenta } = this.datos;
            const reglas = [
                [!articulo, "Escoja el artículo."],
                [!(cuantos > 0), "Escriba la cantidad."],
                [!this.isEntrada && articulo && cuantos > articulo.existencia, `Solo hay ${cantidad(articulo?.existencia)} en la bodega.`],
                [this.isEntrada && costo === null, "Escriba el valor total."],
                [this.isEntrada && articulo?.pide_referencia && referencia.trim() === "", "Escriba la serie o el lote: el grupo se valora por identificación específica."],
                [this.pideCapa && !capa, "Escoja la serie o el lote que sale."],
                [this.isContable && centro === "", "Escoja el centro de costo."],
                [this.isContable && !cuenta, "Escoja la cuenta de contrapartida."],
            ];
            return reglas.find(([falla]) => falla)?.[1] ?? "";
        },
        aplicar() {
            this.error = this.problema();
            if (this.error) {
                return;
            }
            const referencia = this.pideCapa ? this.capas.find(({ id }) => id === Number(this.datos.capa))?.referencia ?? "" : this.datos.referencia;
            this.$emit("aplicar", { ...this.datos, referencia });
            if (this.linea) {
                this.cerrar();
                return;
            }
            this.datos = vacia(this.datos);
            toast.success("Artículo agregado. Puede agregar otro.");
        },
    },
    template: `
        <ui-modal :model-value="modelValue" size="lg" :title="linea ? 'Cambiar la línea' : 'Agregar artículo'" @update:model-value="cerrar">
            <ui-form-grid columns="2">
                <paged-lookup v-bind="ARTICULOS" :key="extra.bodega + extra.control" class="ui-span-full" label="Artículo" required row-key="id" placeholder="Clic para buscar el artículo" :hint="unidad" :extra="extra" :model-value="datos.articulo" @update:model-value="elegirArticulo" />
                <ui-money-input v-model="datos.cantidad" label="Cantidad" required symbol="" :decimals="4" @keydown.enter.prevent="aplicar" />
                <ui-money-input v-if="isEntrada" v-model="datos.costo" label="Valor total" required :hint="unitario" @keydown.enter.prevent="aplicar" />
                <ui-input v-if="isEntrada" v-model="datos.referencia" class="ui-span-full" label="Serie o lote" maxlength="100" autocomplete="off" :required="Boolean(datos.articulo?.pide_referencia)" />
                <ui-select v-if="pideCapa" v-model="datos.capa" label="Serie o lote" required placeholder="Seleccione" :options="opcionesCapa" />
                <template v-if="isContable">
                    <ui-combobox class="ui-span-full" label="Centro de costo" required placeholder="Seleccione" :options="centros" :model-value="datos.centro" @update:model-value="datos.centro = $event ?? ''" />
                    <ui-combobox v-if="contrapartidas.length" class="ui-span-full" label="Cuenta de contrapartida" required placeholder="Seleccione" hint="Las de los conceptos contables de Almacén." :options="contrapartidas" :model-value="datos.cuenta?.code ?? null" @update:model-value="elegirContrapartida" />
                    <paged-lookup v-else v-bind="CUENTAS" v-model="datos.cuenta" class="ui-span-full" label="Cuenta de contrapartida" required placeholder="Clic para buscar la cuenta" />
                </template>
            </ui-form-grid>
            <ui-alert v-if="error" tone="danger">{{ error }}</ui-alert>
            <template #footer>
                <ui-button label="Cerrar" @click="cerrar" />
                <ui-button variant="primary" :label="linea ? 'Aplicar a la línea' : 'Agregar'" @click="aplicar" />
            </template>
        </ui-modal>`,
};
