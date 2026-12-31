/**
 * "Asignar permisos", the same in Usuarios and in Perfiles. The title and the
 * headings stay in view and only the list scrolls: it goes straight inside
 * <div class="ui-page">, without another block that scrolls around it.
 */
import { ACCIONES } from "./permisos.js";

const COLUMNAS = [{ key: "nombre", label: "Módulo u opción" }, ...ACCIONES.map((accion) => ({ ...accion, align: "center", width: "7.5rem" }))];

export const AsignarPermisos = {
    props: {
        permisos: { type: Object, required: true },
        editable: { type: Boolean, default: false },
    },
    setup: (props) => ({
        COLUMNAS, ACCIONES,
        tono: (fila) => (fila.id === "todo" ? "primary" : fila.opcion !== undefined && props.permisos.isCambiada(fila) ? "warning" : ""),
        isTodas: (fila, accion) => props.permisos.cuantas(fila, accion) === (fila.opciones?.length ?? 1) && fila.opciones?.length !== 0,
        parcial(fila, accion) {
            const cuantas = props.permisos.cuantas(fila, accion);
            return fila.opciones && cuantas > 0 && cuantas < fila.opciones.length ? `${cuantas} de ${fila.opciones.length}` : "";
        },
    }),
    template: `
        <div class="ui-page__results">
            <h2 class="ui-page__title">{{ editable ? "Asignar permisos" : "Permisos" }}<ui-badge v-if="permisos.cambiadas.length" tone="warning">{{ permisos.cambiadas.length === 1 ? "1 opción cambiada" : permisos.cambiadas.length + " opciones cambiadas" }}</ui-badge></h2>
            <div class="ui-title__actions">
                <ui-input v-model="permisos.texto" type="search" aria-label="Buscar una opción" placeholder="Buscar una opción" autocomplete="off" />
                <ui-button size="sm" icon="chevron-down" label="Desplegar todo" :disabled="permisos.texto !== ''" @click="permisos.desplegar(true)" />
                <ui-button size="sm" icon="chevron-up" label="Contraer todo" :disabled="permisos.texto !== ''" @click="permisos.desplegar(false)" />
            </div>
        </div>
        <ui-table fill dense caption="Permisos por opción del menú" :striped="false" :columns="COLUMNAS" :rows="permisos.visibles" :row-tone="tono" empty="Ninguna opción tiene ese nombre.">
            <template #cell-nombre="{ row }">
                <div class="ui-tree__row">
                    <span v-for="paso in row.nivel" :key="paso" class="ui-tree__toggle" aria-hidden="true"></span>
                    <button v-if="row.opciones && row.id !== 'todo' && !row.isTitulo" type="button" class="ui-tree__toggle" :class="permisos.isAbierto(row) ? 'ui-tree__toggle--open' : null" :aria-expanded="permisos.isAbierto(row) ? 'true' : 'false'" :aria-label="(permisos.isAbierto(row) ? 'Contraer ' : 'Desplegar ') + row.nombre" @click="permisos.alternar(row)"><ui-icon name="chevron-right" /></button>
                    <span v-else class="ui-tree__toggle" aria-hidden="true"></span>
                    <button v-if="row.opciones && row.id !== 'todo' && !row.isTitulo" type="button" class="ui-tree__label" tabindex="-1" @click="permisos.alternar(row)"><strong>{{ row.nombre }}</strong></button>
                    <span v-else-if="row.id === 'todo'"><strong>Todo</strong><span class="ui-secondary">Cambia las {{ permisos.total }} opciones del menú</span></span>
                    <strong v-else-if="row.opciones">{{ row.nombre }}</strong>
                    <span v-else>{{ row.nombre }}</span>
                    <ui-badge v-if="row.opcion !== undefined && permisos.isIndividual(row)" tone="info">Individual</ui-badge>
                </div>
            </template>
            <template v-for="accion in ACCIONES" :key="accion.key" #['cell-'+accion.key]="{ row }">
                <template v-if="!row.isTitulo">
                    <ui-switch style="gap: 0" :model-value="isTodas(row, accion.key)" :disabled="!editable" :aria-label="accion.label + ': ' + row.nombre" @update:model-value="permisos.cambiar(row, accion.key, $event)" />
                    <span v-if="parcial(row, accion.key)" class="ui-secondary">{{ parcial(row, accion.key) }}</span>
                </template>
            </template>
        </ui-table>`,
};
