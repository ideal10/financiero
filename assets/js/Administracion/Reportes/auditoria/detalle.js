/**
 * La ventana de un registro de Auditoría: sus datos y su detalle y, con "Ver
 * historial", todo lo que se hizo sobre el mismo registro. Se abre con abrir().
 */
import { avisar, columnasDe, cuantos, leer } from "./comun.js";
import { HistorialAuditoria } from "./historial.js";

const CAMPOS = [["Modulo", "modulo"], ["Opcion", "opcion"], ["Funcion", "funcion"], ["Usuario", "usuario"], ["Rol", "rol"], ["Accion", "accion"], ["Fecha", "fecha"], ["IP", "ip"]];

export const DetalleAuditoria = {
    components: { HistorialAuditoria },
    data: () => ({
        CAMPOS,
        isAbierta: false,
        isPidiendo: false,
        isHistorial: false,
        registro: {},
        detalle: { cabecera: [], columnas: [], contenido: [] },
        /** Se consulta al pedirlo, una vez por cada detalle abierto. */
        historial: null,
    }),
    computed: {
        /**
         * Si no cabe todo, 60 % del alto de la ventana (100vh menos su encabezado y márgenes, 7.5rem) para los datos y
         * 40 % para el detalle; con pocas filas, los datos no piden más de lo que ocupan.
         */
        altoDatos() {
            const filas = CAMPOS.length + 1 + this.detalle.cabecera.length;
            return { flexShrink: 1000, minHeight: `min(${filas * 1.75}rem, 60vh - 4.5rem)` };
        },
        /** Tal como se guardaron: los valores en pesos son del historial. */
        columnas() {
            return columnasDe(this.detalle.columnas, this.detalle.contenido, (_, celda) => celda);
        },
        primera() {
            return this.historial.eventos[0];
        },
    },
    methods: {
        cuantos,

        async pedir(ruta) {
            this.isPidiendo = true;
            const respuesta = await leer(ruta);
            this.isPidiendo = false;
            if (!respuesta.status) {
                avisar(respuesta.msg);
                return null;
            }
            return respuesta;
        },

        async abrir(id) {
            const respuesta = await this.pedir(`detalle/${id}`);
            if (respuesta) {
                Object.assign(this, { registro: respuesta.registro, detalle: respuesta.detalle, historial: null, isHistorial: false, isAbierta: true });
            }
        },

        /** Va y vuelve entre el detalle y el historial. */
        async verHistorial() {
            if (this.isHistorial) {
                this.isHistorial = false;
                return;
            }
            const { id } = this.registro;
            const historial = this.historial ?? await this.pedir(`historial/${id}`);
            // Se cerró, o se abrió el detalle de otro registro, mientras respondía.
            if (historial && this.isAbierta && id === this.registro.id) {
                this.historial = historial;
                this.isHistorial = true;
            }
        },
    },
    template: `
        <ui-loading :active="isPidiendo && !isAbierta" />
        <ui-modal v-model="isAbierta" size="xl" :title="isHistorial ? 'Historial del registro' : 'Detalle de auditoria'">
            <template #actions>
                <ui-button size="sm" :icon-end="isHistorial ? 'undo' : 'history'" :label="isHistorial ? 'Volver al detalle' : 'Ver historial'" :loading="isPidiendo" @click="verHistorial" />
            </template>

            <template v-if="isHistorial">
                <header>
                    <h3 class="ui-page__title">{{ primera.funcion }} {{ primera.consecutivo }}</h3>
                    <span class="ui-secondary">{{ primera.modulo }} › {{ primera.opcion }} · {{ cuantos(historial.eventos.length, 'operación registrada', 'operaciones registradas') }}</span>
                </header>
                <historial-auditoria :historial="historial" :inicial="registro.id" />
            </template>

            <template v-else>
                <!-- Los datos y, debajo de la franja, el detalle, que puede traer más de un valor por fila: <ui-table> no une columnas. -->
                <div class="ui-table-wrap" :style="altoDatos">
                    <table class="ui-table ui-table--striped">
                        <tbody class="ui-table__body">
                            <tr v-for="[nombre, campo] in CAMPOS" :key="campo" class="ui-table__row"><td class="ui-table__td">{{ nombre }}</td><td class="ui-table__td">{{ registro[campo] }}</td></tr>
                            <tr class="ui-table__row ui-table__row--toned ui-tone-primary"><td class="ui-table__td" colspan="2"><strong>Detalles</strong></td></tr>
                            <tr v-for="(fila, i) in detalle.cabecera" :key="i" class="ui-table__row"><td v-for="(celda, j) in fila" :key="j" class="ui-table__td">{{ celda }}</td></tr>
                        </tbody>
                    </table>
                </div>
                <ui-table v-if="detalle.contenido.length" :columns="columnas" :rows="detalle.contenido" caption="Detalles" />
            </template>
        </ui-modal>`,
};
