/**
 * <ventana-correccion v-model :accion :documento :enviar>: pide la fecha y el
 * motivo para revertir (`revertir`, con cuánto de cada artículo), anular un
 * documento confirmado (`anular`) o descartar un borrador (`descartar`).
 */
import { page } from "../../../stylebook/index.js";
import { cantidadDe } from "./comun.js";

const TEXTOS = {
    revertir: { titulo: "Revertir", boton: "Revertir", nota: "Deshace una parte, o todo, con un movimiento contrario al mismo costo. El documento sigue confirmado." },
    anular: { titulo: "Anular", boton: "Anular el documento", nota: "Deshace todo lo que falte por revertir y deja el documento anulado. Lo que ya se informó con la fecha anterior no cambia." },
    descartar: { titulo: "Anular", boton: "Anular el borrador", nota: "El borrador no ha movido el kardex. Su número no se vuelve a usar." },
};
const COLUMNAS = [
    { key: "articulo", label: "Artículo", secondary: "bodega" },
    { key: "movido", label: "Movido", align: "right", fit: true, format: cantidadDe },
    { key: "pendiente", label: "Por revertir", align: "right", fit: true, format: cantidadDe },
    { key: "revertir", label: "Revertir ahora", width: "11rem" },
];

export const VentanaCorreccion = {
    props: {
        modelValue: { type: Boolean, required: true },
        accion: { type: String, required: true },
        documento: { type: Object, required: true },
        /** (ruta, datos) => envía y dice si se hizo */
        enviar: { type: Function, required: true },
    },
    emits: ["update:modelValue"],
    data() {
        const filas = this.documento.movimientos.filter(({ clase, pendiente }) => clase === "normal" && pendiente > 0).map((fila) => ({ ...fila, movido: Math.abs(fila.cantidad), revertir: null }));
        return { COLUMNAS, hoy: page.screen.hoy, fecha: page.screen.hoy, motivo: "", isAutorizado: false, isRevisado: false, isOcupado: false, filas };
    },
    computed: {
        textos() {
            return TEXTOS[this.accion];
        },
        canAutorizar() {
            return this.accion !== "descartar" && page.screen.parametros.entrada_usada === "autorizar" && this.documento.movimientos.some(({ metodo, cantidad }) => metodo === "promedio" && cantidad > 0);
        },
        errorMotivo() {
            return this.isRevisado && !this.motivo.trim() ? "Escriba el motivo" : "";
        },
    },
    methods: {
        cerrar() {
            this.$emit("update:modelValue", false);
        },
        todo() {
            this.filas.forEach((fila) => { fila.revertir = fila.pendiente; });
        },
        async aplicar() {
            this.isRevisado = true;
            if (this.errorMotivo || this.isOcupado) {
                return;
            }
            this.isOcupado = true;
            await this.enviar(this.accion, {
                id: this.documento.id, fecha: this.fecha, motivo: this.motivo, llave: page.screen.llave, autorizado: Number(this.isAutorizado),
                cantidades: JSON.stringify(this.filas.filter(({ revertir }) => revertir > 0).map(({ id: movimiento, revertir: cantidad }) => ({ movimiento, cantidad }))),
            });
            this.isOcupado = false;
        },
    },
    template: `
        <ui-modal :model-value="modelValue" :size="accion === 'revertir' ? 'xl' : 'md'" persistent :title="textos.titulo + ' ' + documento.nombre" @update:model-value="cerrar">
            <ui-form-grid :columns="2">
                <ui-alert class="ui-span-full" tone="warning">{{ textos.nota }}</ui-alert>
                <ui-table v-if="accion === 'revertir'" class="ui-span-full" bare caption="Artículos por revertir" :columns="COLUMNAS" :rows="filas" empty="Ya se revirtió todo.">
                    <template #cell-revertir="{ row }"><ui-money-input v-model="row.revertir" symbol="" :decimals="row.decimales ? 2 : 0" :aria-label="'Revertir de ' + row.articulo" /></template>
                </ui-table>
                <ui-button v-if="accion === 'revertir' && filas.length" class="ui-span-full" size="sm" icon="check" label="Revertir todo lo pendiente" @click="todo" />
                <ui-date-input v-if="accion !== 'descartar'" v-model="fecha" class="ui-span-full" label="Fecha" required :max="hoy" hint="En un periodo abierto y no antes del último movimiento de esos artículos." />
                <ui-textarea v-model="motivo" class="ui-span-full" label="Motivo" required rows="2" :max="500" maxlength="500" :error="errorMotivo" />
                <ui-switch v-if="canAutorizar" v-model="isAutorizado" class="ui-span-full" label="Autorizo hacerlo aunque haya salidas posteriores" />
            </ui-form-grid>
            <template #footer>
                <ui-button label="Cerrar" @click="cerrar" />
                <ui-button variant="danger" :label="textos.boton" :loading="isOcupado" @click="aplicar" />
            </template>
        </ui-modal>`,
};
