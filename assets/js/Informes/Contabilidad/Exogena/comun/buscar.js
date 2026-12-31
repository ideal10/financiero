/**
 * El Buscar de las listas de Información Exógena y de Exógena Tesorería. Trae toda la lista una vez y la filtra al
 * escribir, con las reglas de las demás listas de parametrización (listado_parametrizacion.js).
 */
import { alert, confirm, mountScreen, page, toast } from "../../../../stylebook/index.js";
import { listadoParametrizacion } from "../../../../Tesoreria/listado_parametrizacion.js";

const COLUMNA_PARAMETRIZACION = { key: "anomalies", label: "Parametrización", width: "28%" };
const COLUMNA_ESTADO = { key: "active", label: "Estado", align: "center", fit: true };

/** Donde no se revisa la parametrización, un registro solo está activo o inactivo. */
const NOMBRES_SIN_REVISION = { "": "Todos", completa: "Activos", inactiva: "Inactivos" };

/**
 * @param {object} lista
 * @param {object} lista.api  lo que da apiDe()
 * @param {string} lista.el  "el formato"
 * @param {string} lista.icono
 * @param {string} lista.nota
 * @param {object[]} lista.columnas  las propias, como en <ui-table>
 * @param {string} [lista.clave]  el campo que identifica una fila en la dirección de Ver
 * @param {string} [lista.ejemplo]  qué se escribe en el campo Buscar
 * @param {boolean} [lista.conRevision]  si el servidor dice qué está mal en cada una
 * @param {boolean} [lista.conEstado]  si se activan y se desactivan
 * @param {(fila: object) => {label: string, tone: string}} [lista.estadoDe]  el estado de lo que no se activa ni se desactiva
 * @param {(texto: string) => void} [lista.exportar]  el archivo de lo que se busca
 */
export function montarBuscar({ api, el, icono, nota, columnas, clave = "id", ejemplo = "Código o nombre", conRevision = false, conEstado = true, estadoDe = null, exportar = null }) {
    mountScreen({
        mixins: [listadoParametrizacion(api.urlOf(""))],
        data: () => ({
            isLoading: false, titulo: page.screen.titulo, icono, nota, ejemplo,
            columnas: [...columnas, ...(conRevision ? [COLUMNA_PARAMETRIZACION] : []), ...(conEstado || estadoDe ? [COLUMNA_ESTADO] : [])], estadoDe,
        }),
        computed: {
            filas() {
                return this.arrVisibles.map((fila) => ({ ...fila, clave: String(fila[clave]) }));
            },
            situaciones() {
                if (!conEstado && !conRevision) {
                    return [];
                }
                const cantidadDe = (codigo) => this.arrSituaciones.find((situacion) => situacion.codigo === codigo)?.cantidad ?? 0;
                const nombres = conRevision ? Object.fromEntries(this.arrSituaciones.map(({ codigo, nombre }) => [codigo, nombre])) : NOMBRES_SIN_REVISION;
                return Object.entries(nombres).map(([value, label]) => ({ value, label, count: this.isBuscado ? cantidadDe(value) : "…" }));
            },
            anomalias() {
                return this.arrAnomalias.map(({ tipo, isError, cantidad }) => ({ value: tipo, label: tipo, count: cantidad, icon: isError ? "error" : "warning" }));
            },
            resultados() {
                return this.isBuscado ? `${this.arrVisibles.length} de ${this.arrData.length}` : "Buscando…";
            },
        },
        mounted() {
            const { marcado, filtro } = page.screen;
            Object.assign(this, { strMarcado: marcado, strTexto: filtro });
            if (marcado !== "" && filtro === "") {
                this.recuperarFiltros();
            }
            this.buscar();
        },
        methods: {
            // Lo que la lista común pide a la pantalla.
            alerta: (texto, tone = "danger") => alert({ title: texto, tone }),
            abrir(codigo) {
                window.location.href = api.urlOf(`ver/${encodeURIComponent(codigo)}`);
            },
            mostrarMarcado() {
                this.$nextTick(() => document.querySelector(".ui-table__row--selected")?.scrollIntoView({ block: "center" }));
            },

            exportar() {
                exportar?.(this.strTexto);
            },

            async buscar() {
                this.isLoading = true;
                const respuesta = await api.post("busqueda", {}, { quiet: true });
                this.isLoading = false;
                this.isBuscado = true;
                if (!respuesta.status) {
                    this.alerta(respuesta.msg);
                    return;
                }
                this.arrData = respuesta.data;
                this.isEscritura = Boolean(respuesta.puede_escribir);
                this.quitarAnomaliaAusente();
                this.mostrarMarcado();
            },

            async cambiarEstado({ clave: codigo }) {
                const registro = this.arrData.find((fila) => String(fila[clave]) === codigo);
                const isActivar = !registro.active;
                const accion = isActivar ? "Activar" : "Desactivar";
                const efecto = isActivar ? "Se volverá a ofrecer en las configuraciones nuevas." : "Deja de ofrecerse en las configuraciones nuevas; las guardadas no cambian.";
                if (!await confirm({ title: `¿${accion} ${el}?`, message: `${registro.name}. ${efecto}`, tone: isActivar ? "info" : "warning", confirmText: `${accion} ${el}` })) {
                    return;
                }
                const respuesta = await api.post("estado", { id: registro.id, estado: isActivar ? "S" : "N" });
                if (!respuesta.status) {
                    alert({ title: "No se cambió el estado", message: respuesta.msg, tone: "danger" });
                    return;
                }
                registro.active = isActivar;
                this.quitarAnomaliaAusente();
                toast.success(respuesta.msg);
            },
        },
        template: `
            <app-frame @action="exportar">
                <ui-search-page :icon="icono" :title="titulo" :loading="isLoading" :statuses="situaciones" :status="strSituacion" :results-title="resultados" :columns="columnas" :rows="filas" row-key="clave"
                    :current="strMarcado" empty="No se encontraron registros." @search="buscar" @clear="limpiarFiltros" @status="elegirSituacion" @open="abrirFila($event.clave)">
                    <template #note><ui-alert tone="warning" hint>{{ nota }} Abra uno con doble clic.</ui-alert></template>
                    <template #filters><ui-input v-model="strTexto" label="Buscar" type="search" icon="search" :placeholder="ejemplo" /></template>
                    <template #more-filters><ui-segmented v-if="anomalias.length" aria-label="Filtrar por anomalía: un segundo clic quita el filtro" :model-value="strAnomalia" :options="anomalias" @update:model-value="elegirAnomalia" /></template>
                    <template #cell-anomalies="{ row }">
                        <div v-for="anomalia in row.anomalies" :key="anomalia.message">
                            <ui-badge :tone="row.active ? (anomalia.error ? 'danger' : 'warning') : 'neutral'" :label="anomalia.type" />
                            <span class="ui-secondary">{{ anomalia.message }}</span>
                        </div>
                        <span v-if="!row.anomalies.length" class="ui-secondary">Completa</span>
                    </template>
                    <template #cell-active="{ row }"><ui-status v-if="estadoDe" v-bind="estadoDe(row)" /><ui-status-toggle v-else :model-value="row.active" :disabled="!isEscritura" @update:model-value="cambiarEstado(row)" /></template>
                </ui-search-page>
            </app-frame>`,
    });
}
