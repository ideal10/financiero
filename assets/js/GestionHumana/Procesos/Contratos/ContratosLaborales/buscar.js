/** Gestión Humana > Procesos > Contratos laborales: Buscar (docs/es/gestion-humana/contratos.md). */
import { PAGE_SIZES, alert, mountScreen, page, server, toast, useSearch } from "../../../../stylebook/index.js";
import { BotonNorma } from "../../../../Parametrizacion/Nomina/comun/norma.js";

const TONOS = { ACTIVO: "success", RENOVADO: "info", TERMINADO: "danger" };

const COLUMNAS = [
    { key: "id", label: "Contrato", align: "center", fit: true },
    { key: "nombre", label: "Nombre", secondary: "documento" },
    { key: "cargo", label: "Cargo" },
    { key: "vinculacion", label: "Vinculación y contrato de trabajo", fit: true },
    { key: "ingreso", label: "Ingreso", format: "date", align: "center", nowrap: true, fit: true },
    { key: "termina", label: "Terminación", secondary: "plazo", format: "date", align: "center", nowrap: true, fit: true },
    { key: "salario", label: "Salario", format: "money", fit: true },
    { key: "estado", label: "Estado", align: "center", fit: true },
    { key: "certificado", label: "Certificado", align: "center", fit: true },
];

const { estados, avisos, editable, norma, vinculaciones, contratos } = page.screen;

mountScreen({
    components: { BotonNorma },
    setup() {
        const api = server("gestion-humana/procesos/contratos/contratos-laborales");
        const pendientes = Vue.ref({});
        const cargos = Vue.ref([]);
        /** La respuesta trae además cuántos contratos tiene cada aviso y los cargos para filtrar. */
        const conAvisos = {
            ...api,
            async post(ruta, datos, opciones) {
                const respuesta = await api.post(ruta, datos, opciones);
                if (respuesta.status) {
                    pendientes.value = respuesta.avisos;
                    cargos.value = respuesta.cargos;
                }
                return respuesta;
            },
        };
        const busqueda = useSearch(conAvisos, { one: "el contrato", many: "contratos con esos filtros", lists: ["vinculacion", "contrato", "cargo", "aviso"], dateTo: "" });
        busqueda.run(busqueda.page);

        /** Se guarda al escogerla. Si no se puede, la lista vuelve a lo guardado. */
        async function clasificar(fila, vinculacion) {
            const respuesta = await api.post("vinculacion", { contrato: fila.id, vinculacion });
            if (!respuesta.status) {
                alert({ title: respuesta.msg, tone: "warning" });
                return;
            }
            Object.assign(fila, respuesta.fila);
            pendientes.value = respuesta.avisos;
            toast(respuesta.msg);
        }

        return {
            busqueda, pendientes, clasificar, PAGE_SIZES, COLUMNAS, editable, norma,
            opcionesVinculacion: vinculaciones.map(({ codigo, nombre }) => ({ value: codigo, label: nombre })),
            filtroVinculacion: vinculaciones.map(({ codigo, nombre }) => ({ value: codigo || "sin", label: nombre })),
            filtroContrato: contratos.map(({ value, label }) => ({ value: String(value), label })),
            filtroCargo: Vue.computed(() => cargos.value.map(({ codigo, nombre }) => ({ value: String(codigo), label: nombre }))),
            nombreVinculacion: (codigo) => vinculaciones.find((tipo) => tipo.codigo === codigo)?.nombre ?? "",
            opcionesEstado: Vue.computed(() => busqueda.statuses(Object.fromEntries(Object.entries(estados).map(([valor, nombre]) => [valor, { label: `${nombre}s` }])), "Todos")),
            conPendientes: Vue.computed(() => Object.entries(avisos).map(([valor, nombre]) => ({ valor, texto: `${nombre}: ${pendientes.value[valor] ?? 0}`, cuantos: pendientes.value[valor] ?? 0 })).filter(({ valor, cuantos }) => cuantos > 0 || busqueda.filters.aviso === valor)),
            estadoDe: (valor) => ({ tone: TONOS[valor] ?? "neutral", label: estados[valor] ?? valor }),
            urlDe: (fila) => api.urlOf(`ver/${fila.id}`),
            abrir: (fila) => { window.location.href = api.urlOf(`ver/${fila.id}`); },
            /** Muestra todos los del aviso, sin los demás filtros; otro clic lo quita. */
            verPendientes(aviso) {
                const quitar = busqueda.filters.aviso === aviso;
                Object.assign(busqueda.filters, { numero: "", texto: "", vinculacion: "", contrato: "", cargo: "", estado: "", fecha_inicial: "", fecha_final: "", aviso: quitar ? "" : aviso });
                busqueda.run();
            },
        };
    },
    template: `
        <app-frame @action="busqueda.exportAs">
            <ui-search-page title="Buscar contratos laborales" icon="users" :loading="busqueda.isLoading" :statuses="opcionesEstado" :status="busqueda.filters.estado" :total="busqueda.total" :results-title="'Contratos: ' + busqueda.total"
                :columns="COLUMNAS" :rows="busqueda.rows" :current="busqueda.marked" :empty="busqueda.empty" :page="busqueda.page" :pages="busqueda.pages" :per-page="busqueda.perPage" :per-page-options="PAGE_SIZES"
                @search="busqueda.run()" @clear="busqueda.clear" @status="busqueda.setStatus" @open="abrir" @page="busqueda.run" @per-page="busqueda.setPerPage">
                <template #actions><boton-norma :norma="norma" etiqueta="Tipos de vinculación" /></template>
                <template v-if="conPendientes.length" #note>
                    <ui-alert tone="warning" title="Contratos con datos pendientes">
                        <template #actions>
                            <ui-button v-for="aviso in conPendientes" :key="aviso.valor" size="sm" :variant="busqueda.filters.aviso === aviso.valor ? 'primary' : undefined" :aria-pressed="busqueda.filters.aviso === aviso.valor" @click="verPendientes(aviso.valor)">{{ aviso.texto }}</ui-button>
                        </template>
                    </ui-alert>
                </template>
                <template #filters>
                    <ui-input v-model="busqueda.filters.numero" label="Contrato" type="search" inputmode="numeric" maxlength="9" placeholder="Número exacto" />
                    <ui-input v-model="busqueda.filters.texto" class="ui-span-2" label="Buscar" type="search" icon="search" placeholder="Nombre, documento o cargo" :disabled="busqueda.isExact" />
                    <ui-select v-model="busqueda.filters.vinculacion" label="Vinculación" placeholder="Todas" :options="filtroVinculacion" :disabled="busqueda.isExact" />
                    <ui-select v-model="busqueda.filters.contrato" label="Contrato de trabajo" placeholder="Todos" :options="filtroContrato" :disabled="busqueda.isExact" />
                    <ui-select v-model="busqueda.filters.cargo" class="ui-span-2" label="Cargo" placeholder="Todos" :options="filtroCargo" :disabled="busqueda.isExact" />
                    <period-field class="ui-span-3" v-model:from="busqueda.filters.fecha_inicial" v-model:to="busqueda.filters.fecha_final" label="Fecha de ingreso" :disabled="busqueda.isAnyDate" />
                </template>
                <template #cell-vinculacion="{ row }">
                    <ui-select v-if="editable" :model-value="row.vinculacion" :options="opcionesVinculacion" :aria-label="'Tipo de vinculación de ' + row.nombre" @dblclick.stop @update:model-value="clasificar(row, $event)" />
                    <template v-else>{{ nombreVinculacion(row.vinculacion) }}</template>
                    <span v-if="row.contrato !== 'No aplica'" class="ui-secondary">{{ row.contrato }}</span>
                </template>
                <template #cell-estado="{ value }"><ui-status :tone="estadoDe(value).tone" :label="estadoDe(value).label" /></template>
                <template #cell-certificado="{ row }"><ui-button size="sm" :href="urlDe(row) + '#certificado'" :aria-label="'Certificado laboral de ' + row.nombre" @dblclick.stop>Certificado</ui-button></template>
            </ui-search-page>
        </app-frame>`,
});
