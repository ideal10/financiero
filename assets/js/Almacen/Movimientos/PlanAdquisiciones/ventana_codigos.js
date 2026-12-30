/** <ventana-codigos v-model :codigos :api>: finds UNSPSC codes by their code or name; it stays open, to add several. */
import { alert } from "../../../stylebook/index.js";

const PAUSA = 300;
const COLUMNAS = [
    { key: "code", label: "Código", align: "center", fit: true },
    { key: "name", label: "Nombre" },
    { key: "agregado", label: "", fit: true },
];

export const VentanaCodigos = {
    props: {
        modelValue: { type: Boolean, required: true },
        codigos: { type: Array, required: true },
        api: { type: Object, required: true },
    },
    emits: ["update:modelValue"],
    data: () => ({ COLUMNAS, texto: "", encontrados: [], isBuscando: false, turno: 0, pausa: null }),
    watch: {
        modelValue(isAbierta) {
            if (isAbierta) {
                this.texto = "";
                this.buscar();
            }
        },
        texto() {
            clearTimeout(this.pausa);
            this.pausa = setTimeout(this.buscar, PAUSA);
        },
    },
    beforeUnmount() {
        clearTimeout(this.pausa);
    },
    methods: {
        /** Only the last search counts, whatever order the answers come in. */
        async buscar() {
            clearTimeout(this.pausa);
            const mio = ++this.turno;
            this.isBuscando = true;
            const respuesta = await this.api.post("productos", { buscar: this.texto }, { quiet: true });
            if (mio !== this.turno) {
                return;
            }
            this.isBuscando = false;
            if (!respuesta.status) {
                alert({ title: respuesta.msg, tone: "danger" });
                return;
            }
            this.encontrados = respuesta.data;
        },
        tiene({ code }) {
            return this.codigos.some((codigo) => codigo.code === code);
        },
        agregar(producto) {
            if (!this.tiene(producto)) {
                this.codigos.push(producto);
            }
        },
    },
    template: `
        <ui-modal title="Agregar códigos UNSPSC" description="Clic en una fila para agregarla. Se muestran hasta 50 resultados." size="lg" :model-value="modelValue" @update:model-value="$emit('update:modelValue', $event)">
            <ui-input v-model="texto" label="Buscar" type="search" icon="search" autofocus autocomplete="off" placeholder="Código o nombre" />
            <ui-table :columns="COLUMNAS" :rows="encontrados" row-key="code" :loading="isBuscando" clickable :row-disabled="tiene" empty="Ningún código coincide." max-height="50vh" @row-click="agregar">
                <template #cell-agregado="{ row }"><ui-status v-if="tiene(row)" tone="success" label="Agregado" /></template>
            </ui-table>
            <template #footer="{ close }"><ui-button variant="primary" label="Terminar" @click="close" /></template>
        </ui-modal>`,
};
