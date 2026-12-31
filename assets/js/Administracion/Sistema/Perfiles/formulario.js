/**
 * Administración > Sistema > Perfiles > Crear and Ver
 * (docs/es/administracion/perfiles.md). When the permissions change and the
 * profile has users, the server does not save until it knows who gets them.
 */
import { alert, can, mountScreen, page, toast, useUnsavedChanges } from "../../../stylebook/index.js";
import { AsignarPermisos } from "../Permisos/asignar_permisos.js";
import { usePermisos } from "../Permisos/permisos.js";
import { VentanaAgregar } from "./agregar.js";
import { VentanaAlcance, useAlcance } from "./alcance.js";
import { VentanaDestino, eliminarPerfil, retirarUsuario, useDestino } from "./destino.js";
import { ESTADOS, api, estadoDe, urlDeNuevoUsuario, urlDeUsuario } from "./perfiles.js";

const { computed, reactive, ref } = Vue;
const { id, asigna = false, crea = false, retira = false } = page.screen;
const isNuevo = id === 0;
const isEditable = can("save");

const COLUMNAS_USUARIOS = [
    { key: "nombre", label: "Usuario", secondary: "usuario" },
    { key: "permisos", label: "Permisos" },
    { key: "estado", label: "Estado", align: "center", fit: true },
    ...(retira ? [{ key: "acciones", label: "Acciones", align: "center", fit: true }] : []),
];

mountScreen({
    components: { AsignarPermisos, VentanaAgregar, VentanaAlcance, VentanaDestino },
    setup() {
        const pestana = ref("permisos");
        const perfil = reactive({ nombre: "", descripcion: "", estado: "1" });
        const guardado = ref(null);
        const usuarios = ref([]);
        const vecinos = ref({ anterior: null, siguiente: null });
        const errores = ref({});
        const error = ref("");
        const isGuardando = ref(false);
        const permisos = reactive(usePermisos());
        const alcance = reactive(useAlcance());
        const destino = useDestino();
        const agregar = ref(null);
        const cambios = reactive(useUnsavedChanges(() => [perfil, permisos.cambiadas.length]));

        async function abrir() {
            const respuesta = await api.post("datos", { id });
            if (!respuesta.status) {
                error.value = respuesta.msg;
                return;
            }
            Object.assign(perfil, respuesta.perfil);
            usuarios.value = respuesta.usuarios;
            vecinos.value = respuesta;
            errores.value = {};
            permisos.cargar(respuesta.opciones, respuesta.permisos);
            guardado.value = { ...respuesta.perfil };
            cambios.markSaved();
        }

        /**
         * Asks only what the server says is missing: who gets the changes, and
         * what happens to the users when it is deactivated. Null if it is left.
         */
        async function enviar() {
            const datos = { id, ...perfil, permisos: permisos.cambios() };
            for (;;) {
                const respuesta = await api.post("guardar", datos);
                let elegido;
                if (respuesta.alcance) {
                    elegido = await alcance.preguntar(respuesta.alcance);
                } else if (respuesta.pendientes) {
                    elegido = await destino.preguntar("inactivar", guardado.value.nombre, respuesta.pendientes);
                } else {
                    return respuesta;
                }
                if (elegido === null) {
                    return null;
                }
                Object.assign(datos, elegido);
            }
        }

        async function guardar() {
            if (isGuardando.value || guardado.value === null) {
                return;
            }
            if (!isNuevo && !cambios.isDirty) {
                alert({ title: "No hay cambios por guardar.", tone: "info" });
                return;
            }
            isGuardando.value = true;
            const respuesta = await enviar();
            isGuardando.value = false;
            if (respuesta === null) {
                return;
            }
            errores.value = respuesta.errores ?? {};
            if (!respuesta.status) {
                alert({ title: "No se guardó", message: respuesta.msg, tone: "danger" });
            } else if (isNuevo) {
                await alert({ title: respuesta.msg, tone: "success" });
                cambios.leaveTo(api.urlOf(`ver/${respuesta.id}`));
            } else {
                await abrir();
                toast.success(respuesta.msg);
            }
        }

        async function eliminar() {
            if (guardado.value !== null && await eliminarPerfil(id, destino)) {
                cambios.leaveTo(api.urlOf("buscar"));
            }
        }

        abrir();

        return {
            ESTADOS, COLUMNAS_USUARIOS, id, isNuevo, isEditable, pestana, perfil, guardado, usuarios, vecinos, errores, error, permisos, alcance, cambios, destino, agregar, asigna, crea, urlDeUsuario,
            hacer: (accion) => ({ save: guardar, delete: eliminar }[accion]?.()),
            async ir(numero) {
                if (numero && await cambios.canDiscard()) {
                    cambios.leaveTo(api.urlOf(`ver/${numero}`));
                }
            },
            /** Only the list changes: what is not saved of the profile stays. */
            alAgregar(lista) {
                usuarios.value = lista;
                pestana.value = "usuarios";
            },
            /** The same: only the list changes. */
            async retirar({ id: usuario }) {
                usuarios.value = await retirarUsuario(id, usuario, destino) ?? usuarios.value;
            },
            async nuevoUsuario() {
                if (await cambios.canDiscard()) {
                    cambios.leaveTo(urlDeNuevoUsuario(id));
                }
            },
            /** The server gives an inactive profile to nobody. */
            isAgregable: computed(() => !isNuevo && (asigna || crea) && guardado.value?.estado === "1"),
            titulo: `${isNuevo ? "Crear" : isEditable ? "Editar" : "Ver"} perfil`,
            estado: computed(() => (guardado.value ? estadoDe(guardado.value.estado === "1") : null)),
            /** Who can edit already sees the name and the description in their fields. */
            ficha: computed(() => (guardado.value && !isEditable ? [{ label: "Perfil", value: guardado.value.nombre }, { label: "Descripción", value: guardado.value.descripcion }] : [])),
            pestanas: computed(() => [
                { value: "permisos", label: "Permisos" },
                { value: "usuarios", label: "Usuarios", count: usuarios.value.length },
            ]),
            filasUsuarios: computed(() => usuarios.value.map((usuario) => ({
                ...usuario,
                permisos: usuario.diferencias ? `${usuario.diferencias} distintos del perfil` : usuario.individual ? "Individuales, iguales a los del perfil" : "Los del perfil",
            }))),
            estadoDe,
        };
    },
    template: `
        <app-frame @action="hacer">
            <div class="ui-page">
                <ui-page-title icon="shield" :title="titulo" :dirty="cambios.isDirty" />
                <ui-document-card v-if="!isNuevo && guardado" label="Código" :number="id" :previous="vecinos.anterior" :next="vecinos.siguiente" :status="estado" :data="ficha" @go="ir" />
                <ui-alert v-if="error" tone="danger" :message="error" />
                <template v-if="guardado">
                    <ui-form-grid v-if="isEditable">
                        <ui-input v-model="perfil.nombre" label="Nombre" required maxlength="100" autocomplete="off" :error="errores.nombre" />
                        <ui-input v-model="perfil.descripcion" label="Descripción" maxlength="100" autocomplete="off" :error="errores.descripcion" />
                        <ui-segmented v-model="perfil.estado" label="Estado" :options="ESTADOS" />
                    </ui-form-grid>
                    <div v-if="!isNuevo" class="ui-page__results">
                        <ui-segmented v-model="pestana" aria-label="Partes del perfil" :options="pestanas" />
                        <ui-button v-if="isAgregable" icon="add" label="Agregar usuario" @click="agregar.abrir()" />
                    </div>
                    <asignar-permisos v-if="pestana === 'permisos'" :permisos="permisos" :editable="isEditable" />
                    <ui-table v-else fill caption="Usuarios del perfil" :columns="COLUMNAS_USUARIOS" :rows="filasUsuarios" empty="Ningún usuario tiene este perfil.">
                        <template #cell-nombre="{ row }"><a class="ui-link" :href="urlDeUsuario(row.id)" title="Abrir el usuario">{{ row.nombre }}</a><span class="ui-secondary">{{ row.usuario }}</span></template>
                        <template #cell-estado="{ row }"><ui-status v-bind="estadoDe(row.activo)" /></template>
                        <template #cell-acciones="{ row }"><ui-button size="sm" icon-only variant="danger-outline" icon="trash" :label="'Eliminar o trasladar a ' + row.nombre" @click="retirar(row)" /></template>
                    </ui-table>
                </template>
            </div>
            <ventana-agregar v-if="isAgregable" ref="agregar" :perfil="{ id, nombre: guardado.nombre }" :asigna="asigna" :crea="crea" @agregado="alAgregar" @nuevo="nuevoUsuario" />
            <ventana-alcance :alcance="alcance" />
            <ventana-destino :destino="destino" />
        </app-frame>`,
});
