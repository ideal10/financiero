/**
 * Tesorería > Recursos > Notas Bancarias: Buscar. Trae todos los códigos una vez
 * y los filtra al escribir, con las mismas reglas de las demás listas de
 * parametrización (listado_parametrizacion.js), que el Excel repite.
 */
import { alert, formatDate, mountScreen, openDocument, page } from "../../../stylebook/index.js";
import { listadoParametrizacion } from "../../listado_parametrizacion.js";
import { api, cambiarEstado } from "./codigo.js";

const COLUMNAS = [
    { key: "code", label: "Código", align: "center", fit: true },
    { key: "name", label: "Nombre", secondary: "type_label" },
    { key: "concept", label: "Contabilidad", secondary: "cuentas" },
    { key: "budget", label: "Presupuesto" },
    { key: "uses", label: "Notas", align: "center", fit: true },
    { key: "anomalies", label: "Parametrización", width: "28%" },
    { key: "active", label: "Estado", align: "center", fit: true },
];

mountScreen({
    mixins: [listadoParametrizacion(api.urlOf(""))],
    data: () => ({ isLoading: false }),
    computed: {
        columnas() {
            return this.isEscritura ? [...COLUMNAS, { key: "acciones", label: "Acciones", align: "center", fit: true }] : COLUMNAS;
        },
        filas() {
            return this.arrVisibles.map((fila) => ({ ...fila, cuentas: fila.accounts.length ? `Cuenta ${fila.accounts.join(", ")}` : "Sin cuenta contable" }));
        },
        situaciones() {
            return this.arrSituaciones.map(({ codigo, nombre, cantidad }) => ({ value: codigo, label: nombre, count: this.isBuscado ? cantidad : "…" }));
        },
        anomalias() {
            return this.arrAnomalias.map(({ tipo, isError, cantidad }) => ({ value: tipo, label: tipo, count: cantidad, icon: isError ? "error" : "warning" }));
        },
        resultados() {
            return this.isBuscado ? `${this.arrVisibles.length} de ${this.arrData.length} códigos` : "Buscando…";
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
        formatDate,

        // Lo que la lista común pide a la pantalla.
        alerta: (texto, tone = "danger") => alert({ title: texto, tone }),
        abrir(codigo) {
            window.location.href = api.urlOf(`ver/${encodeURIComponent(codigo)}`);
        },
        enviarFormulario: (ruta, datos) => openDocument(api.urlOf(ruta), datos),
        mostrarMarcado() {
            this.$nextTick(() => document.querySelector(".ui-table__row--selected")?.scrollIntoView({ block: "center" }));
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

        urlEditar: (codigo) => api.urlOf(`editar/${encodeURIComponent(codigo)}`),

        async cambiar({ code }) {
            if (await cambiarEstado(this.arrData.find((fila) => fila.code === code))) {
                this.quitarAnomaliaAusente();
            }
        },
    },
    template: `
        <app-frame @action="excel">
            <ui-search-page icon="money" title="Buscar Códigos de Notas Bancarias" :loading="isLoading" :statuses="situaciones" :status="strSituacion" :results-title="resultados" :columns="columnas" :rows="filas" row-key="code"
                :current="strMarcado" :empty="arrData.length ? 'No se encontraron códigos.' : ''" @search="buscar" @clear="limpiarFiltros" @status="elegirSituacion" @open="abrirFila($event.code)">
                <template #note><ui-alert message="Son los códigos de lo que cobra o abona el banco, con los que se hacen las Notas DB y CR. Los que tienen error no se pueden usar o entran mal al presupuesto. Abra uno con doble clic." /></template>
                <template #filters><ui-input v-model="strTexto" label="Buscar" type="search" placeholder="Código o nombre" /></template>
                <template #more-filters><ui-segmented v-if="anomalias.length" aria-label="Filtrar por anomalía: un segundo clic quita el filtro" :model-value="strAnomalia" :options="anomalias" @update:model-value="elegirAnomalia" /></template>
                <template #cell-budget="{ row }">
                    <template v-if="row.budget">{{ row.budget }}<span class="ui-secondary">Fuente {{ row.source || 'sin definir' }}</span></template>
                    <span v-else class="ui-secondary">{{ row.type === 'G' ? 'No aplica' : 'Sin rubro' }}</span>
                </template>
                <template #cell-uses="{ row }">{{ row.uses }}<span v-if="row.last_use" class="ui-secondary">Última {{ formatDate(row.last_use) }}</span></template>
                <template #cell-anomalies="{ row }">
                    <div v-for="anomalia in row.anomalies" :key="anomalia.message">
                        <ui-badge :tone="row.active ? (anomalia.error ? 'danger' : 'warning') : 'neutral'" :label="anomalia.type" />
                        <span class="ui-secondary">{{ anomalia.message }}</span>
                    </div>
                    <span v-if="!row.anomalies.length" class="ui-secondary">Completa</span>
                </template>
                <template #cell-active="{ row }"><ui-status-toggle :model-value="row.active" :disabled="!isEscritura" @update:model-value="cambiar(row)" /></template>
                <template #cell-acciones="{ row }"><ui-button size="sm" label="Editar" :title="'Editar ' + row.name" :href="urlEditar(row.code)" /></template>
            </ui-search-page>
        </app-frame>`,
});
