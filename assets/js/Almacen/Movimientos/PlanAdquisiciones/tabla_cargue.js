/**
 * <tabla-cargue :lineas :catalogos @revisar @equivalente @excluir>: the lines
 * of the plan file. What is wrong is explained and corrected in its cell; a
 * double click opens the rest of the row.
 */
import { formatMoney } from "../../../stylebook/index.js";
import { MESES, duracionDe, estadoDeLinea } from "./linea_cargue.js";

const COLUMNAS = [
    { key: "excluded", label: "Cargar", align: "center", fit: true },
    { key: "row", label: "Fila", align: "center", fit: true },
    { key: "estado", label: "Estado", align: "center", width: "9rem" },
    { key: "codes", label: "Códigos UNSPSC", width: "11rem" },
    { key: "description", label: "Descripción", width: "22rem" },
    { key: "month", label: "Inicio", width: "9rem" },
    { key: "duration", label: "Duración", width: "8rem" },
    { key: "method", label: "Modalidad", width: "14rem" },
    { key: "source", label: "Fuente", width: "14rem" },
    { key: "total", label: "Valor total", format: "money", width: "12rem" },
    { key: "current_year", label: "Valor vigencia", format: "money", width: "12rem" },
    { key: "future", label: "Vigencias futuras", width: "11rem" },
    { key: "responsible", label: "Responsable", width: "14rem" },
];

export const TablaCargue = {
    props: {
        lineas: { type: Array, required: true },
        /** {modalidades, fuentes, estados}, as options. */
        catalogos: { type: Object, required: true },
        empty: { type: String, default: "" },
    },
    /** revisar: a line changed; equivalente: also which field, chosen for a text the catalog lacks; excluir: the line leaves or enters the load. */
    emits: ["revisar", "equivalente", "excluir"],
    data: () => ({ COLUMNAS, MESES, FUTURAS: [{ value: "No", label: "No" }, { value: "Si", label: "Sí" }] }),
    methods: {
        duracionDe,
        estadoDeLinea,
        dinero: (valor) => formatMoney(Number(valor) || 0),
        error: (linea, campo) => (linea.excluded ? "" : linea.errors[campo] ?? ""),
        editable: (linea, campo) => !linea.excluded && (linea.editing || Boolean(linea.errors[campo])),
        nombre: (opciones, codigo) => opciones.find(({ value }) => value === codigo)?.label ?? "",
        editar(linea) {
            linea.editing = !linea.editing;
        },
    },
    template: `
        <ui-table fill :columns="COLUMNAS" :rows="lineas" row-key="row" openable open-text="Doble clic para editar la fila o terminar de editarla" :row-disabled="({ excluded }) => excluded" :empty="empty" @open="editar">
            <template #cell-excluded="{ row }"><ui-switch :model-value="!row.excluded" :aria-label="'Cargar la fila ' + row.row" @update:model-value="$emit('excluir', row)" /></template>
            <template #cell-estado="{ row }">
                <ui-status v-bind="estadoDeLinea(row)" />
                <span v-if="row.existing_number" class="ui-secondary">Ya existe: PAA {{ row.existing_number }}</span>
                <span v-if="row.warning" class="ui-secondary">{{ row.warning }}</span>
            </template>
            <template #cell-codes="{ row }">
                <ui-textarea v-if="editable(row, 'codes')" v-model="row.codes" rows="3" aria-label="Códigos UNSPSC" :error="error(row, 'codes')" @change="$emit('revisar', row)" />
                <template v-else>{{ row.codes }}</template>
            </template>
            <template #cell-description="{ row }">
                <ui-textarea v-if="editable(row, 'description')" v-model="row.description" rows="3" maxlength="800" aria-label="Descripción" :error="error(row, 'description')" @change="$emit('revisar', row)" />
                <template v-else>{{ row.description }}</template>
            </template>
            <template #cell-month="{ row }">
                <ui-select v-if="editable(row, 'month')" v-model="row.month" placeholder="Seleccione" required aria-label="Mes de inicio" :options="MESES" :error="error(row, 'month')" @update:model-value="$emit('equivalente', row, 'month')" />
                <template v-else>{{ nombre(MESES, row.month) }}</template>
            </template>
            <template #cell-duration="{ row }">
                <ui-field v-if="editable(row, 'duration')" group :error="error(row, 'duration')">
                    <ui-input v-model="row.months" label="Meses" type="number" min="0" max="999" @change="$emit('revisar', row)" />
                    <ui-input v-model="row.days" label="Días" type="number" min="0" max="999" @change="$emit('revisar', row)" />
                </ui-field>
                <template v-else>{{ duracionDe(row) }}</template>
            </template>
            <template #cell-method="{ row }">
                <ui-select v-if="editable(row, 'method')" v-model="row.method" placeholder="Seleccione" required aria-label="Modalidad de selección" :options="catalogos.modalidades" :error="error(row, 'method')" @update:model-value="$emit('equivalente', row, 'method')" />
                <template v-else>{{ nombre(catalogos.modalidades, row.method) }}</template>
            </template>
            <template #cell-source="{ row }">
                <ui-select v-if="editable(row, 'source')" v-model="row.source" placeholder="Seleccione" required aria-label="Fuente de los recursos" :options="catalogos.fuentes" :error="error(row, 'source')" @update:model-value="$emit('equivalente', row, 'source')" />
                <template v-else>{{ nombre(catalogos.fuentes, row.source) }}</template>
            </template>
            <template #cell-total="{ row, value }">
                <ui-money-input v-if="editable(row, 'total') || error(row, 'current_year')" v-model="row.total" aria-label="Valor total estimado" :error="error(row, 'total')" @blur="$emit('revisar', row)" />
                <template v-else>{{ dinero(value) }}</template>
            </template>
            <template #cell-current_year="{ row, value }">
                <ui-money-input v-if="editable(row, 'current_year')" v-model="row.current_year" aria-label="Valor estimado en la vigencia" :error="error(row, 'current_year')" @blur="$emit('revisar', row)" />
                <template v-else>{{ dinero(value) }}</template>
            </template>
            <template #cell-future="{ row }">
                <ui-field v-if="editable(row, 'future')" group :error="error(row, 'future')">
                    <ui-select v-model="row.future_years" placeholder="¿Requiere?" required aria-label="¿Requiere vigencias futuras?" :options="FUTURAS" @update:model-value="$emit('revisar', row)" />
                    <ui-select v-model="row.future_status" placeholder="Estado" required aria-label="Estado de las vigencias futuras" :options="catalogos.estados" @update:model-value="$emit('revisar', row)" />
                </ui-field>
                <template v-else>{{ row.future_years === 'Si' ? 'Sí' : 'No' }}<span class="ui-secondary">{{ row.future_status }}</span></template>
            </template>
            <template #cell-responsible="{ row }">
                <ui-textarea v-if="editable(row, 'responsible')" v-model="row.responsible" rows="3" maxlength="255" aria-label="Responsable" :error="error(row, 'responsible')" @change="$emit('revisar', row)" />
                <template v-else>{{ row.responsible }}</template>
            </template>
        </ui-table>`,
};
