/** Gestión Humana > Procesos > Nómina > Descuentos: Buscar (docs/es/gestion-humana/descuentos.md). */
import { PAGE_SIZES, alert, confirm, mountScreen, page, toast, useSearch } from "../../../../stylebook/index.js";
import { VentanaCargar } from "./cargar.js";
import { ESTADOS, api } from "./descuento.js";

const { computed, ref } = Vue;
const { estados, avisos, variables, cambiaEstado } = page.screen;

const COLUMNAS = [
    { key: "id", label: "Descuento", align: "center", fit: true },
    { key: "nombre", label: "Persona", secondary: "documento" },
    { key: "contrato", label: "Contrato", align: "center", fit: true },
    { key: "variable", label: "Descuento", secondary: "descripcion" },
    { key: "fecha", label: "Fecha", format: "date", align: "center", nowrap: true, fit: true },
    { key: "cuotas", label: "Cuotas pagadas", align: "center", nowrap: true, fit: true },
    { key: "valor", label: "Valor", format: "money", fit: true },
    { key: "pagado", label: "Pagado", format: "money", fit: true },
    { key: "estado", label: "Estado", align: "center", fit: true },
    ...(cambiaEstado ? [{ key: "cambiar", label: "Cambiar", align: "center", fit: true }] : []),
];

mountScreen({
    components: { VentanaCargar },
    setup() {
        const porRevisar = ref({});
        const isCargar = ref(false);
        /** La respuesta trae además cuántos descuentos tiene cada aviso. */
        const conAvisos = {
            ...api,
            async post(...pedido) {
                const respuesta = await api.post(...pedido);
                if (respuesta.status) {
                    porRevisar.value = respuesta.avisos;
                }
                return respuesta;
            },
        };
        const busqueda = useSearch(conAvisos, { one: "el descuento", many: "descuentos con esos filtros", numbers: ["contrato"], lists: ["variable", "mes", "aviso"], dateTo: "" });
        busqueda.run(busqueda.page);

        async function cambiarEstado({ id, nombre, estado }) {
            const activar = estado !== "S";
            const accion = activar ? "Activar" : "Inactivar";
            if (!await confirm({ title: `¿${accion} el descuento ${id}?`, message: activar ? `${nombre}. Sus cuotas pendientes se descontarán en la nómina de su mes.` : `${nombre}. No se descontará en las próximas nóminas.`, tone: "warning", confirmText: `${accion} el descuento` })) {
                return;
            }
            const respuesta = await api.post("estado", { id, activo: activar ? 1 : 0 });
            if (respuesta.status) {
                toast.success(respuesta.msg);
                busqueda.run(busqueda.page);
            } else {
                alert({ title: `No se pudo ${accion.toLowerCase()}`, message: respuesta.msg, tone: "danger" });
            }
        }

        return {
            busqueda, isCargar, cambiarEstado, PAGE_SIZES, COLUMNAS,
            filtroVariable: Object.entries(variables).map(([value, label]) => ({ value, label: value.startsWith("SSF") ? `${label} (sin situación de fondos)` : label })),
            opcionesEstado: computed(() => busqueda.statuses(Object.fromEntries(Object.entries(estados).map(([valor, nombre]) => [valor, { label: `${nombre}s` }])), "Todos")),
            conAviso: computed(() => Object.entries(avisos).map(([valor, nombre]) => ({ valor, texto: `${nombre}: ${porRevisar.value[valor] ?? 0}`, cuantos: porRevisar.value[valor] ?? 0 })).filter(({ valor, cuantos }) => cuantos > 0 || busqueda.filters.aviso === valor)),
            estadoDe: (valor) => ESTADOS[valor] ?? { tone: "neutral", label: valor },
            abrir: ({ id }) => { window.location.href = api.urlOf(`ver/${id}`); },
            hacer: (accion) => (accion === "cargar" ? (isCargar.value = true) : busqueda.exportAs(accion)),
            /** Muestra todos los del aviso, sin los demás filtros; otro clic lo quita. */
            verAviso(aviso) {
                const quitar = busqueda.filters.aviso === aviso;
                Object.assign(busqueda.filters, { numero: "", texto: "", contrato: "", variable: "", mes: "", valor: null, estado: "", fecha_inicial: "", fecha_final: "", aviso: quitar ? "" : aviso });
                busqueda.run();
            },
        };
    },
    template: `
        <app-frame @action="hacer">
            <ui-search-page title="Buscar descuentos de nómina" icon="receipt" :loading="busqueda.isLoading" :statuses="opcionesEstado" :status="busqueda.filters.estado" :total="busqueda.total" :results-title="'Descuentos: ' + busqueda.total"
                :columns="COLUMNAS" :rows="busqueda.rows" :current="busqueda.marked" :empty="busqueda.empty" :page="busqueda.page" :pages="busqueda.pages" :per-page="busqueda.perPage" :per-page-options="PAGE_SIZES"
                @search="busqueda.run()" @clear="busqueda.clear" @status="busqueda.setStatus" @open="abrir" @page="busqueda.run" @per-page="busqueda.setPerPage">
                <template v-if="conAviso.length" #note>
                    <ui-alert tone="warning" title="Descuentos activos que ya no se van a descontar">
                        <template #actions>
                            <ui-button v-for="aviso in conAviso" :key="aviso.valor" size="sm" :variant="busqueda.filters.aviso === aviso.valor ? 'primary' : undefined" :aria-pressed="busqueda.filters.aviso === aviso.valor" @click="verAviso(aviso.valor)">{{ aviso.texto }}</ui-button>
                        </template>
                    </ui-alert>
                </template>
                <template #filters>
                    <ui-input v-model="busqueda.filters.numero" label="Descuento" type="search" inputmode="numeric" maxlength="9" placeholder="Número exacto" />
                    <ui-input v-model="busqueda.filters.contrato" label="Contrato" type="search" inputmode="numeric" maxlength="9" placeholder="Número exacto" :disabled="busqueda.isExact" />
                    <ui-input v-model="busqueda.filters.texto" class="ui-span-2" label="Buscar" type="search" icon="search" placeholder="Nombre, documento o descripción" :disabled="busqueda.isExact" />
                    <ui-select v-model="busqueda.filters.variable" class="ui-span-2" label="Variable de descuento" placeholder="Todas" :options="filtroVariable" :disabled="busqueda.isExact" />
                    <ui-input v-model="busqueda.filters.mes" label="Mes de la cuota" type="month" :disabled="busqueda.isExact" />
                    <ui-money-input v-model="busqueda.filters.valor" label="Valor exacto" :disabled="busqueda.isExact" />
                    <period-field class="ui-span-3" v-model:from="busqueda.filters.fecha_inicial" v-model:to="busqueda.filters.fecha_final" label="Fecha" :disabled="busqueda.isAnyDate" />
                </template>
                <template #cell-estado="{ row }">
                    <ui-status :tone="estadoDe(row.estado).tone" :label="estadoDe(row.estado).label" />
                    <span v-if="row.aviso" class="ui-secondary">{{ row.aviso }}</span>
                </template>
                <template #cell-cambiar="{ row }"><ui-button v-if="row.estado === 'S' || row.activable" size="sm" :aria-label="(row.estado === 'S' ? 'Inactivar' : 'Activar') + ' el descuento ' + row.id" @click="cambiarEstado(row)" @dblclick.stop>{{ row.estado === 'S' ? 'Inactivar' : 'Activar' }}</ui-button></template>
            </ui-search-page>
            <ventana-cargar v-model="isCargar" @cargada="busqueda.run()" />
        </app-frame>`,
});
