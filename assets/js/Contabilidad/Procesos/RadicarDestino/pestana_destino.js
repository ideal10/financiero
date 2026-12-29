/** <pestana-destino :form :destinos :editable :listo :empty>: the purchase destination of each budget line and whether it is posted. */
import { ponerDestino } from "./radicado.js";
import { TablaRubros } from "./tabla_rubros.js";

export const PestanaDestino = {
    components: { TablaRubros },
    props: {
        form: { type: Object, required: true },
        /** The active destinations, as options. */
        destinos: { type: Array, required: true },
        editable: { type: Boolean, default: false },
        listo: { type: Function, default: null },
        empty: { type: String, default: "" },
    },
    data: () => ({ paraTodos: "", COLUMNAS: [{ key: "destino", label: "Destino de compra", width: "14rem" }, { key: "isContabiliza", label: "Contabiliza", align: "center", fit: true }] }),
    methods: {
        ponerDestino,
        nombreDe(codigo) {
            return this.destinos.find(({ value }) => value === codigo)?.label ?? codigo;
        },
        /** A filed line may have a destination that is no longer active. */
        opcionesDe({ destino }) {
            return destino === "" || this.destinos.some(({ value }) => value === destino) ? this.destinos : [{ value: destino, label: destino }, ...this.destinos];
        },
        aplicarATodos(destino) {
            this.paraTodos = destino;
            if (destino) {
                this.form.rubros.forEach((rubro) => ponerDestino(rubro, destino));
            }
        },
    },
    template: `
        <ui-form-grid v-if="editable && form.rubros.length > 1">
            <ui-select label="Aplicar a todos los rubros" placeholder="Seleccione" :model-value="paraTodos" :options="destinos" @update:model-value="aplicarATodos" />
        </ui-form-grid>
        <tabla-rubros :rubros="form.rubros" :columnas="COLUMNAS" :listo="listo" :empty="empty">
            <template #cell-destino="{ row }">
                <ui-select v-if="editable" placeholder="Seleccione" :aria-label="'Destino de compra del rubro ' + row.cuenta" :model-value="row.destino" :options="opcionesDe(row)" @update:model-value="ponerDestino(row, $event)" />
                <template v-else>{{ nombreDe(row.destino) || '—' }}</template>
            </template>
            <template #cell-isContabiliza="{ row }">
                <ui-switch v-if="editable" v-model="row.isContabiliza" :aria-label="'Contabiliza el rubro ' + row.cuenta">{{ row.isContabiliza ? 'Sí' : 'No' }}</ui-switch>
                <template v-else>{{ row.isContabiliza ? 'Sí' : 'No' }}</template>
            </template>
        </tabla-rubros>`,
};
