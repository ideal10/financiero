/**
 * Los indicadores de actividad inusual, encima de las gráficas, y la ventana
 * con los casos de uno. Los calcula
 * Modules\Administracion\Auditoria\IndicadoresActividad.
 */
import { numero } from "./comun.js";

const COLUMNAS = [
    { key: "fecha", label: "Fecha", align: "center", nowrap: true },
    { key: "usuario", label: "Usuario" },
    { key: "detectado", label: "Detectado", nowrap: true },
    { key: "habitual", label: "Habitual", nowrap: true },
    { key: "motivo", label: "Por qué se señala" },
    { key: "registros", label: "Registros", align: "center", fit: true },
];

/** Las tarjetas llevan un botón y <ui-stat> no tiene dónde ponerlo: se escriben con sus mismas clases. */
export const IndicadoresAuditoria = {
    props: { indicadores: { type: Array, required: true }, plegado: { type: Boolean, required: true } },
    emits: ["ver", "update:plegado"],
    methods: {
        cifra: ({ cantidad, unidad }) => (cantidad === null ? "No aplica" : `${numero(cantidad)} ${unidad}`),
    },
    template: `
        <ui-panel title="Indicadores de actividad inusual" :description="plegado ? '' : 'Orientan una revisión: no indican que algo esté mal'">
            <template #actions>
                <ui-button variant="ghost" size="sm" :icon-end="plegado ? 'chevron-down' : 'chevron-up'" :label="plegado ? 'Mostrar indicadores' : 'Ocultar indicadores'" :aria-expanded="!plegado" @click="$emit('update:plegado', !plegado)" />
            </template>
            <div v-show="!plegado" class="ui-stats">
                <div v-for="indicador in indicadores" :key="indicador.clave" class="ui-stat ui-tone-primary">
                    <span class="ui-stat__label">{{ indicador.titulo }}</span>
                    <strong class="ui-stat__value">{{ cifra(indicador) }}</strong>
                    <span class="ui-stat__note">{{ indicador.cantidad === null ? indicador.aviso : indicador.resumen }}</span>
                    <div v-if="indicador.cantidad !== null" class="ui-panel__actions">
                        <ui-button size="sm" :label="indicador.cantidad ? 'Ver casos' : 'Ver criterio'" @click="$emit('ver', indicador)" />
                    </div>
                </div>
            </div>
        </ui-panel>`,
};

/** Cómo se calcula el indicador, por qué se señala cada caso y sus registros, que se abren encima. */
export const VentanaCasos = {
    props: { /** null con la ventana cerrada. */ indicador: { type: Object, default: null }, rango: { type: String, required: true } },
    emits: ["cerrar", "registros"],
    data: () => ({ COLUMNAS }),
    methods: { numero },
    template: `
        <ui-modal :model-value="indicador !== null" size="xl" :title="indicador?.titulo" @close="$emit('cerrar')">
            <div class="ui-page__results">
                <h3 class="ui-page__title">{{ rango }}</h3>
                <ui-badge tone="primary" pill :label="numero(indicador.cantidad) + ' ' + indicador.unidad" />
            </div>
            <ui-alert tone="warning" hint :message="indicador.criterio" />
            <span v-if="indicador.aviso" class="ui-secondary">{{ indicador.aviso }}</span>
            <ui-table :columns="COLUMNAS" :rows="indicador.casos" max-height="50vh" :caption="indicador.titulo" empty="No hay nada fuera de lo habitual con estos filtros.">
                <template #cell-registros="{ row }">
                    <ui-button size="sm" icon="eye" icon-only label="Ver" @click="$emit('registros', 'Registros del caso', row.usuario + ' · ' + row.fecha, row.filtros)" />
                </template>
            </ui-table>
        </ui-modal>`,
};
