/**
 * <ventana-linea v-model :linea :tipo :flujo :bodegas @aplicar="linea => …">:
 * agrega un artículo al documento (`linea` null) o cambia el que se le da.
 * Pide lo que necesita el tipo: el costo si se digita, el destino si es un
 * traslado, o de qué documento es si es una devolución.
 */
import { PagedLookup, formatMoney, page, round2, server, toast } from "../../../stylebook/index.js";
import { cantidadDe } from "./comun.js";

const api = server(page.screen.base);
const ARTICULOS = {
    api, route: "articulos",
    read: ({ id, codigo, nombre, sigla, decimales }) => ({ id, code: codigo, name: nombre, sigla, decimales }),
    columns: [{ key: "code", label: "Código", fit: true }, { key: "name", label: "Nombre" }, { key: "sigla", label: "Unidad", fit: true }],
    title: "Buscar artículos", searchPlaceholder: "Código o nombre",
};
const DEVOLVIBLES = {
    api, route: "devolvibles",
    read: (fila) => ({ ...fila, code: fila.documento, name: `${fila.codigo} ${fila.articulo}` }),
    columns: [
        { key: "code", label: "Documento", nowrap: true, fit: true }, { key: "fecha", label: "Fecha", format: "date", fit: true }, { key: "name", label: "Artículo" }, { key: "bodega", label: "Bodega" },
        { key: "pendiente", label: "Por devolver", align: "right", fit: true, format: cantidadDe }, { key: "unitario", label: "Costo", format: "money", fit: true },
    ],
    title: "Buscar lo que se devuelve", searchPlaceholder: "Documento, tercero o artículo",
};
const VACIA = { articulo: null, origen: null, cantidad: null, unitario: null, impuesto: null, suma_impuesto: false };

export const VentanaLinea = {
    components: { PagedLookup },
    props: {
        modelValue: { type: Boolean, required: true },
        linea: { type: Object, default: null },
        tipo: { type: Object, required: true },
        flujo: { type: String, required: true },
        bodegas: { type: Array, required: true },
    },
    emits: ["update:modelValue", "aplicar"],
    data: () => ({ datos: { ...VACIA, bodega: null, destino: null }, existencia: null, isRevisado: false, ARTICULOS, DEVOLVIBLES, regla: page.screen.parametros.impuesto }),
    computed: {
        isDevolucion() {
            return this.tipo.costo === "origen";
        },
        isDigitado() {
            return this.tipo.costo === "digitado";
        },
        isTraslado() {
            return this.tipo.naturaleza === "traslado";
        },
        errores() {
            if (!this.isRevisado) {
                return {};
            }
            const { articulo, origen, bodega, destino, cantidad } = this.datos;
            return {
                articulo: articulo || this.isDevolucion ? "" : "Escoja el artículo",
                origen: origen || !this.isDevolucion ? "" : "Escoja qué se devuelve",
                bodega: bodega || this.isDevolucion ? "" : "Escoja la bodega",
                destino: !this.isTraslado ? "" : !destino ? "Escoja la bodega que recibe" : destino === bodega ? "Debe ser otra bodega" : "",
                cantidad: !(cantidad > 0) ? "Escriba la cantidad" : Number.isInteger(cantidad) || articulo?.decimales ? "" : "Esta unidad va sin decimales",
            };
        },
        ayudaCantidad() {
            if (this.isDevolucion) {
                return this.datos.origen ? `Quedan ${cantidadDe(this.datos.origen.pendiente)} por devolver` : "";
            }
            return this.existencia ? `Hay ${cantidadDe(this.existencia.cantidad)} en la bodega` : "";
        },
        ayudaCosto() {
            const total = this.datos.cantidad && this.datos.unitario ? `Total sin impuesto: ${formatMoney(round2(this.datos.cantidad * this.datos.unitario))}. ` : "";
            return `${total}${this.existencia?.ultimo ? `Último costo: ${formatMoney(this.existencia.ultimo)}` : ""}`;
        },
    },
    watch: {
        modelValue(isAbierta) {
            if (isAbierta) {
                this.isRevisado = false;
                this.datos = this.linea ? { ...this.linea } : this.vacia();
            }
        },
        "datos.origen"(origen) {
            if (origen && origen.articulo_id) {
                this.datos.articulo = { id: origen.articulo_id, code: origen.codigo, name: origen.articulo, sigla: origen.sigla, decimales: origen.decimales };
                this.datos.bodega = origen.bodega_id;
            }
        },
    },
    created() {
        this.$watch(() => `${this.datos.articulo?.id}|${this.datos.bodega}|${this.flujo}|${this.modelValue}`, this.verExistencia);
    },
    methods: {
        /** Las bodegas suelen repetirse de un artículo a otro. */
        vacia() {
            return { ...VACIA, bodega: this.datos.bodega ?? (this.bodegas.length === 1 ? this.bodegas[0].value : null), destino: this.datos.destino ?? null };
        },
        async verExistencia(llave) {
            this.existencia = null;
            const { articulo, bodega } = this.datos;
            if (!this.modelValue || !articulo || !bodega || this.isDevolucion) {
                return;
            }
            this.pregunta = llave;
            const respuesta = await api.post("existencia", { articulo: articulo.id, bodega, flujo: this.flujo }, { quiet: true });
            if (respuesta.status && this.pregunta === llave) {
                this.existencia = respuesta;
            }
        },
        cerrar() {
            this.$emit("update:modelValue", false);
        },
        aplicar() {
            this.isRevisado = true;
            if (Object.values(this.errores).some((error) => error !== "")) {
                return;
            }
            this.$emit("aplicar", { ...this.datos });
            if (this.linea) {
                this.cerrar();
                return;
            }
            this.isRevisado = false;
            this.datos = this.vacia();
            toast.success("Artículo agregado. Puede agregar otro.");
        },
    },
    template: `
        <ui-modal :model-value="modelValue" size="lg" :title="linea ? 'Editar el artículo' : 'Agregar artículo'" @update:model-value="cerrar">
            <ui-form-grid :columns="2">
                <paged-lookup v-if="isDevolucion" v-bind="DEVOLVIBLES" v-model="datos.origen" class="ui-span-full" label="Qué se devuelve" required row-key="id" :extra="{ naturaleza: tipo.naturaleza, flujo }" placeholder="Clic para buscar el documento" :hint="datos.origen ? 'Bodega ' + datos.origen.bodega + '. Costo: el de ese documento.' : ''" :error="errores.origen" />
                <template v-else>
                    <paged-lookup v-bind="ARTICULOS" v-model="datos.articulo" class="ui-span-full" label="Artículo" required row-key="id" placeholder="Clic para buscar el artículo" :hint="datos.articulo ? 'Unidad: ' + datos.articulo.sigla : ''" :error="errores.articulo" />
                    <ui-combobox v-model="datos.bodega" :class="{ 'ui-span-full': !isTraslado }" :label="isTraslado ? 'Sale de' : 'Bodega'" required placeholder="Escoja la bodega" :options="bodegas" :error="errores.bodega" />
                    <ui-combobox v-if="isTraslado" v-model="datos.destino" label="Entra a" required placeholder="Escoja la bodega" :options="bodegas" :error="errores.destino" />
                </template>
                <ui-money-input v-model="datos.cantidad" label="Cantidad" required symbol="" :decimals="datos.articulo?.decimales ? 2 : 0" :hint="ayudaCantidad" :error="errores.cantidad" @keydown.enter.prevent="aplicar" />
                <template v-if="isDigitado">
                    <ui-money-input v-model="datos.unitario" label="Costo unitario sin impuesto" required :hint="ayudaCosto" @keydown.enter.prevent="aplicar" />
                    <ui-money-input v-model="datos.impuesto" label="Impuesto (%)" symbol="%" @keydown.enter.prevent="aplicar" />
                    <ui-switch v-if="regla === 'linea'" v-model="datos.suma_impuesto" label="El impuesto hace parte del costo" />
                </template>
                <ui-alert v-else-if="!isDevolucion" class="ui-span-full" tone="info">El costo lo calcula el sistema al confirmar, con el método de la bodega.</ui-alert>
            </ui-form-grid>
            <template #footer>
                <ui-button label="Cerrar" @click="cerrar" />
                <ui-button variant="primary" :label="linea ? 'Aplicar' : 'Agregar'" @click="aplicar" />
            </template>
        </ui-modal>`,
};
