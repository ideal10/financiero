/** <ventana-cuentas v-model :catalogo :agregadas @agregar>: busca cuentas por su código o nombre; queda abierta, para agregar varias. */
import { matchesWords } from "../../../../stylebook/index.js";

/** Cuántas cuentas dibuja a la vez. */
const MAXIMO = 200;
const COLUMNAS = [
    { key: "code", label: "Cuenta", nowrap: true, fit: true },
    { key: "name", label: "Nombre" },
    { key: "agregada", label: "", fit: true },
];

export const VentanaCuentas = {
    props: {
        modelValue: { type: Boolean, required: true },
        /** [{code, name}] */
        catalogo: { type: Array, default: () => [] },
        /** Los códigos que ya tiene el concepto. */
        agregadas: { type: Array, required: true },
    },
    emits: ["update:modelValue", "agregar"],
    data: () => ({ COLUMNAS, texto: "" }),
    computed: {
        encontradas() {
            const texto = this.texto.trim();
            return this.catalogo.filter(({ code, name }) => code.startsWith(texto) || matchesWords(name, texto));
        },
        visibles() {
            return this.encontradas.slice(0, MAXIMO);
        },
        descripcion() {
            const faltan = this.encontradas.length > this.visibles.length ? ` Se muestran ${this.visibles.length} de ${this.encontradas.length}: escriba más para encontrar la suya.` : "";
            return `Clic en una fila para agregarla.${faltan}`;
        },
    },
    watch: {
        modelValue(isAbierta) {
            if (isAbierta) {
                this.texto = "";
            }
        },
    },
    methods: {
        tiene({ code }) {
            return this.agregadas.includes(code);
        },
    },
    template: `
        <ui-modal title="Agregar cuentas contables" :description="descripcion" size="lg" :model-value="modelValue" @update:model-value="$emit('update:modelValue', $event)">
            <ui-input v-model="texto" label="Buscar" type="search" icon="search" autofocus autocomplete="off" placeholder="Código o nombre" />
            <ui-table caption="Cuentas contables" :columns="COLUMNAS" :rows="visibles" row-key="code" clickable :row-disabled="tiene" empty="No se encontraron cuentas." max-height="50vh" @row-click="$emit('agregar', $event)">
                <template #cell-agregada="{ row }"><ui-status v-if="tiene(row)" tone="success" label="Agregada" /></template>
            </ui-table>
            <template #footer="{ close }"><ui-button variant="primary" label="Terminar" @click="close" /></template>
        </ui-modal>`,
};
