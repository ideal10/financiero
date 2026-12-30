/**
 * Administración > Sistema > Perfiles > Buscar (docs/es/administracion/perfiles.md).
 * There are few profiles: the server answers all and they are filtered here.
 */
import { alert, matchesWords, mountScreen } from "../../../stylebook/index.js";
import { AccionesFila, COLUMNA_ACCIONES } from "../acciones.js";
import { VentanaDestino, eliminarPerfil, useDestino } from "./destino.js";
import { api, estadoDe, urlDeUsuarios } from "./perfiles.js";

const { computed, reactive, ref } = Vue;

const COLUMNAS = [
    { key: "id", label: "Código", align: "center", fit: true },
    { key: "nombre", label: "Perfil" },
    { key: "descripcion", label: "Descripción" },
    { key: "usuarios", label: "Usuarios", align: "center", fit: true },
    { key: "estado", label: "Estado", align: "center", fit: true },
    COLUMNA_ACCIONES,
];

mountScreen({
    components: { AccionesFila, VentanaDestino },
    setup() {
        const perfiles = ref([]);
        const isBuscando = ref(true);
        const destino = useDestino();
        const filtros = reactive({ texto: "", estado: "" });
        const conTexto = computed(() => perfiles.value.filter(({ id, nombre, descripcion }) => matchesWords(`${id} ${nombre} ${descripcion}`, filtros.texto)));
        const filas = computed(() => conTexto.value.filter(({ activo }) => filtros.estado === "" || activo === (filtros.estado === "1")));

        async function cargar() {
            isBuscando.value = true;
            const respuesta = await api.post("busqueda", {}, { quiet: true });
            isBuscando.value = false;
            if (respuesta.status) {
                perfiles.value = respuesta.data;
            } else {
                alert({ title: respuesta.msg, tone: "danger" });
            }
        }
        cargar();

        return {
            COLUMNAS, isBuscando, filtros, filas, estadoDe, urlDeUsuarios, destino,
            marcado: Number(new URLSearchParams(window.location.search).get("id")) || null,
            titulo: computed(() => (isBuscando.value ? "Buscando…" : `${filas.value.length} ${filas.value.length === 1 ? "perfil" : "perfiles"}`)),
            estados: computed(() => [
                { value: "", label: "Todos", count: conTexto.value.length },
                { value: "1", label: "Activos", count: conTexto.value.filter(({ activo }) => activo).length },
                { value: "2", label: "Inactivos", count: conTexto.value.filter(({ activo }) => !activo).length },
            ]),
            limpiar: () => Object.assign(filtros, { texto: "", estado: "" }),
            urlDe: ({ id }) => api.urlOf(`ver/${id}`),
            abrir: ({ id }) => { window.location.href = api.urlOf(`ver/${id}`); },
            async eliminar({ id }) {
                if (await eliminarPerfil(id, destino)) {
                    cargar();
                }
            },
        };
    },
    template: `
        <app-frame>
            <ui-search-page icon="shield" title="Buscar perfiles" :loading="isBuscando" :results-title="titulo" :columns="COLUMNAS" :rows="filas" :current="marcado" empty="No se encontraron perfiles." @clear="limpiar" @open="abrir">
                <template #filters>
                    <ui-input v-model="filtros.texto" class="ui-span-2" label="Perfil" type="search" placeholder="Código, nombre o descripción" />
                    <ui-segmented v-model="filtros.estado" class="ui-span-auto" label="Estado" :options="estados" />
                </template>
                <template #cell-usuarios="{ row }"><a v-if="row.usuarios" class="ui-link" :href="urlDeUsuarios(row.id)" title="Ver sus usuarios">{{ row.usuarios }}</a><template v-else>0</template></template>
                <template #cell-estado="{ row }"><ui-status v-bind="estadoDe(row.activo)" /></template>
                <template #cell-acciones="{ row }"><acciones-fila :url="urlDe(row)" :nombre="row.nombre" @eliminar="eliminar(row)" /></template>
            </ui-search-page>
            <ventana-destino :destino="destino" />
        </app-frame>`,
});
