/**
 * <catalogo-inventario titulo uno muchos nota :columnas :nuevo :leer>: la
 * pantalla de un catálogo: la lista que se busca y la ventana que crea o cambia
 * uno. Los campos de la ventana van en el slot, que recibe {datos, isNuevo}.
 */
import { PAGE_SIZES, alert, can, page, toast, useSearch } from "../../stylebook/index.js";
import { api } from "./comun.js";

const { ref } = Vue;

export const CatalogoInventario = {
    props: {
        titulo: { type: String, required: true },
        /** "la bodega" y "bodegas" */
        uno: { type: String, required: true },
        muchos: { type: String, required: true },
        nota: { type: String, required: true },
        columnas: { type: Array, required: true },
        /** () => los datos de uno por crear */
        nuevo: { type: Function, required: true },
        /** (fila) => sus datos, para cambiarla */
        leer: { type: Function, required: true },
    },
    setup(props) {
        const busqueda = useSearch(api, { one: props.uno, many: props.muchos, dateTo: "" });
        const isAbierta = ref(false);
        const isOcupado = ref(false);
        const datos = ref(props.nuevo());
        const isEditable = page.screen.editable;

        function abrir(fila) {
            datos.value = fila ? { id: fila.id, ...props.leer(fila) } : { id: null, activo: true, ...props.nuevo() };
            isAbierta.value = true;
        }

        async function guardar() {
            if (isOcupado.value) {
                return;
            }
            isOcupado.value = true;
            const respuesta = await api.post("guardar", { ...datos.value, activo: datos.value.activo ? "S" : "N" });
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
        return { PAGE_SIZES, busqueda, isAbierta, isOcupado, datos, isEditable, puedeCrear: can("new"), abrir, guardar };
    },
    template: `
        <app-frame @action="abrir(null)">
            <ui-search-page icon="box" :title="titulo" :loading="busqueda.isLoading" :total="busqueda.total" :columns="columnas" :rows="busqueda.rows" :openable="isEditable" :empty="'No se encontraron ' + muchos + '.'"
                :page="busqueda.page" :pages="busqueda.pages" :per-page="busqueda.perPage" :per-page-options="PAGE_SIZES" @search="busqueda.run()" @clear="busqueda.clear" @open="abrir" @page="busqueda.run" @per-page="busqueda.setPerPage">
                <template #note><ui-alert tone="warning" hint>{{ nota }}{{ isEditable ? ' Doble clic en una fila para cambiarla.' : '' }}</ui-alert></template>
                <template #filters><ui-input v-model="busqueda.filters.texto" class="ui-span-2" label="Buscar" type="search" placeholder="Código o nombre" /></template>
                <template #cell-activo="{ row }"><ui-status :tone="row.activo ? 'success' : 'neutral'" :label="row.activo ? 'Activo' : 'Inactivo'" /></template>
            </ui-search-page>
            <ui-modal v-model="isAbierta" size="lg" :title="(datos.id ? 'Cambiar ' : 'Crear ') + uno">
                <ui-form-grid columns="2">
                    <slot :datos="datos" :is-nuevo="!datos.id" />
                    <ui-switch v-model="datos.activo" class="ui-span-full" label="Activo" />
                </ui-form-grid>
                <template #footer>
                    <ui-button label="Cerrar" @click="isAbierta = false" />
                    <ui-button variant="primary" label="Guardar" :loading="isOcupado" @click="guardar" />
                </template>
            </ui-modal>
        </app-frame>`,
};
