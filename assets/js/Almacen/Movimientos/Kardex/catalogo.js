/**
 * <catalogo-kardex titulo icono uno muchos nota :columnas :nuevo>: la pantalla
 * de un catálogo del kardex: la lista que se busca y la ventana que crea,
 * muestra o cambia uno. Los campos de la ventana van en el slot, que recibe
 * {datos, isNuevo, isSoloLectura}.
 */
import { PAGE_SIZES, alert, page, server, toast, useSearch } from "../../../stylebook/index.js";

const { computed, ref } = Vue;

const ESTADOS = { activo: { label: "Activos" }, inactivo: { label: "Inactivos" } };

const api = server(page.screen.base);

export const CatalogoKardex = {
    props: {
        titulo: { type: String, required: true },
        icono: { type: String, default: "box" },
        /** "la bodega" y "bodegas" */
        uno: { type: String, required: true },
        muchos: { type: String, required: true },
        nota: { type: String, required: true },
        columnas: { type: Array, required: true },
        /** () => los datos de uno por crear, con los campos que se guardan */
        nuevo: { type: Function, required: true },
        /** (fila) => sus datos, si no son los mismos de la fila */
        leer: { type: Function, default: (fila) => fila },
    },
    setup(props) {
        const busqueda = useSearch(api, { one: props.uno, many: props.muchos, dateTo: "" });
        const isAbierta = ref(false);
        const isOcupado = ref(false);
        const datos = ref(props.nuevo());
        const isNuevo = computed(() => !datos.value.id);
        const isSoloLectura = computed(() => !isNuevo.value && !page.screen.editable);

        function abrir(fila) {
            datos.value = fila ? { id: fila.id, activo: fila.activo, ...props.leer(fila) } : { id: null, activo: true, ...props.nuevo() };
            isAbierta.value = true;
        }

        async function guardar() {
            const enviado = Object.fromEntries(["id", "activo", ...Object.keys(props.nuevo())].map((campo) => [campo, datos.value[campo]]).map(([campo, valor]) => [campo, typeof valor === "boolean" ? Number(valor) : valor]));
            isOcupado.value = true;
            const respuesta = await api.post("guardar", enviado);
            isOcupado.value = false;
            if (!respuesta.status) {
                alert({ title: "No se guardó", message: respuesta.msg, tone: "danger" });
                return;
            }
            isAbierta.value = false;
            toast.success(respuesta.msg);
            busqueda.run(busqueda.page);
        }

        busqueda.run();
        return {
            PAGE_SIZES, busqueda, isAbierta, isOcupado, datos, isNuevo, isSoloLectura, abrir, guardar,
            estados: computed(() => busqueda.statuses(ESTADOS, "Todos")),
            tituloVentana: computed(() => `${isNuevo.value ? "Crear" : isSoloLectura.value ? "Ver" : "Editar"} ${props.uno.replace(/^(la|el) /, "")}`),
        };
    },
    template: `
        <app-frame @action="abrir(null)">
            <ui-search-page :icon="icono" :title="titulo" :loading="busqueda.isLoading" :total="busqueda.total" :columns="[...columnas, { key: 'activo', label: 'Estado', align: 'center', nowrap: true, fit: true }]" :rows="busqueda.rows" :empty="busqueda.empty"
                :page="busqueda.page" :pages="busqueda.pages" :per-page="busqueda.perPage" :per-page-options="PAGE_SIZES" @search="busqueda.run()" @clear="busqueda.clear" @open="abrir" @page="busqueda.run" @per-page="busqueda.setPerPage">
                <template #note><ui-alert tone="warning">{{ nota }} Doble clic en una fila para abrirla.</ui-alert></template>
                <template #filters>
                    <ui-input v-model="busqueda.filters.texto" class="ui-span-2" label="Buscar" type="search" placeholder="Código o nombre" />
                    <ui-segmented class="ui-span-auto" label="Estado" :model-value="busqueda.filters.estado" :options="estados" @update:model-value="busqueda.setStatus" />
                </template>
                <template #cell-activo="{ row }"><ui-status :tone="row.activo ? 'success' : 'neutral'" :label="row.activo ? 'Activo' : 'Inactivo'" /></template>
            </ui-search-page>
            <ui-modal v-model="isAbierta" size="lg" persistent :title="tituloVentana">
                <ui-form-grid :columns="2">
                    <slot :datos="datos" :is-nuevo="isNuevo" :is-solo-lectura="isSoloLectura" />
                    <ui-switch v-if="!isNuevo" v-model="datos.activo" class="ui-span-full" label="Activo" :disabled="isSoloLectura" />
                </ui-form-grid>
                <template #footer>
                    <ui-button label="Cerrar" @click="isAbierta = false" />
                    <ui-button v-if="!isSoloLectura" variant="primary" :label="isNuevo ? 'Crear ' + uno : 'Guardar los cambios'" :loading="isOcupado" @click="guardar" />
                </template>
            </ui-modal>
        </app-frame>`,
};
