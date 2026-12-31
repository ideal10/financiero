/** Gestión Humana > Procesos > Nómina > Vacaciones e Incapacidades: Buscar. */
import { PAGE_SIZES, alert, confirm, mountScreen, page, toast, useSearch } from "../../../../stylebook/index.js";
import { CLASE, ESTADOS, TEXTOS, TIPOS, api } from "./novedad.js";

const { computed, ref } = Vue;
const { cambiaEstado, estados } = page.screen;

const COLUMNAS = [
    { key: "id", label: "Número", align: "center", fit: true },
    { key: "nombre", label: "Persona", secondary: "documento" },
    { key: "contrato", label: "Contrato", align: "center", fit: true },
    { key: "tipo", label: CLASE.etiquetaTipo, secondary: "textos" },
    { key: "desde", label: "Desde", format: "date", align: "center", nowrap: true, fit: true },
    { key: "hasta", label: "Hasta", format: "date", align: "center", nowrap: true, fit: true },
    { key: "dias", label: "Días", align: "center", fit: true },
    { key: "valor", label: "Valor", format: "money", nowrap: true, fit: true },
    { key: "estado", label: "Estado", align: "center", fit: true },
    ...(cambiaEstado ? [{ key: "cambiar", label: "Cambiar", align: "center", fit: true }] : []),
];

mountScreen({
    setup() {
        const revisar = ref(0);
        /** La respuesta trae además cuántas hay que revisar. */
        const conRevisar = {
            ...api,
            async post(...pedido) {
                const respuesta = await api.post(...pedido);
                revisar.value = respuesta.revisar ?? revisar.value;
                return respuesta;
            },
        };
        const busqueda = useSearch(conRevisar, { one: CLASE.las, many: "registros con esos filtros", numbers: ["contrato"], lists: ["tipo", "mes", "revisar"], dateTo: "" });
        busqueda.run(busqueda.page);

        async function cambiarEstado({ id, nombre, documento, estado }) {
            const activar = estado !== "S";
            const accion = activar ? "Activar" : "Inactivar";
            if (!await confirm({ title: `¿${accion} ${CLASE.las} ${id}?`, message: `${nombre || documento}. Sus días ${activar ? "se descontarán" : "no se descontarán"} del sueldo.`, tone: "warning", confirmText: accion })) {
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
            busqueda, revisar, cambiarEstado, PAGE_SIZES, COLUMNAS, CLASE, TIPOS,
            ejemplo: ["Nombre", "documento", ...TEXTOS.slice(0, 1).map(({ label }) => label.replace(/^R/, "r").replace(/^C/, "c"))].join(", "),
            opcionesEstado: computed(() => busqueda.statuses(Object.fromEntries(Object.entries(estados).map(([valor, nombre]) => [valor, { label: `${nombre}s` }])), "Todas")),
            estadoDe: (valor) => ESTADOS[valor] ?? { tone: "neutral", label: valor },
            abrir: ({ id }) => { window.location.href = api.urlOf(`ver/${id}`); },
            /** Muestra todas las que hay que revisar, sin los demás filtros; otro clic lo quita. */
            verRevisar() {
                const quitar = busqueda.filters.revisar === "1";
                Object.assign(busqueda.filters, { numero: "", texto: "", contrato: "", tipo: "", mes: "", valor: null, estado: "", fecha_inicial: "", fecha_final: "", revisar: quitar ? "" : "1" });
                busqueda.run();
            },
        };
    },
    template: `
        <app-frame @action="busqueda.exportAs">
            <ui-search-page :title="'Buscar ' + CLASE.titulo.toLowerCase()" :icon="CLASE.icono" :loading="busqueda.isLoading" :statuses="opcionesEstado" :status="busqueda.filters.estado" :total="busqueda.total" :results-title="CLASE.titulo + ': ' + busqueda.total"
                :columns="COLUMNAS" :rows="busqueda.rows" :current="busqueda.marked" :empty="busqueda.empty" :page="busqueda.page" :pages="busqueda.pages" :per-page="busqueda.perPage" :per-page-options="PAGE_SIZES"
                @search="busqueda.run()" @clear="busqueda.clear" @status="busqueda.setStatus" @open="abrir" @page="busqueda.run" @per-page="busqueda.setPerPage">
                <template v-if="revisar || busqueda.filters.revisar" #note>
                    <ui-alert tone="warning" title="La nómina ya liquidada descontó otros días">
                        <template #actions><ui-button size="sm" :variant="busqueda.filters.revisar ? 'primary' : undefined" :aria-pressed="busqueda.filters.revisar === '1'" @click="verRevisar">Por revisar: {{ revisar }}</ui-button></template>
                    </ui-alert>
                </template>
                <template #filters>
                    <ui-input v-model="busqueda.filters.numero" label="Número" type="search" inputmode="numeric" maxlength="9" placeholder="Número exacto" />
                    <ui-input v-model="busqueda.filters.contrato" label="Contrato" type="search" inputmode="numeric" maxlength="9" placeholder="Número exacto" :disabled="busqueda.isExact" />
                    <ui-input v-model="busqueda.filters.texto" class="ui-span-2" label="Buscar" type="search" icon="search" :placeholder="ejemplo" :disabled="busqueda.isExact" />
                    <ui-select v-model="busqueda.filters.tipo" class="ui-span-2" :label="CLASE.etiquetaTipo" placeholder="Todos" :options="TIPOS" :disabled="busqueda.isExact" />
                    <ui-input v-model="busqueda.filters.mes" label="Con días en el mes" type="month" :disabled="busqueda.isExact" />
                    <ui-money-input v-model="busqueda.filters.valor" label="Valor exacto" :disabled="busqueda.isExact" />
                    <period-field class="ui-span-3" v-model:from="busqueda.filters.fecha_inicial" v-model:to="busqueda.filters.fecha_final" label="Registrada" :disabled="busqueda.isAnyDate" />
                </template>
                <template #cell-dias="{ row }">
                    {{ row.dias }}
                    <span v-if="row.difiere" class="ui-secondary">Revisar nómina</span>
                </template>
                <template #cell-estado="{ row }">
                    <ui-status :tone="estadoDe(row.estado).tone" :label="estadoDe(row.estado).label" />
                </template>
                <template #cell-cambiar="{ row }"><ui-button size="sm" :aria-label="(row.estado === 'S' ? 'Inactivar' : 'Activar') + ' ' + CLASE.las + ' ' + row.id" @click="cambiarEstado(row)" @dblclick.stop>{{ row.estado === 'S' ? 'Inactivar' : 'Activar' }}</ui-button></template>
            </ui-search-page>
        </app-frame>`,
});
