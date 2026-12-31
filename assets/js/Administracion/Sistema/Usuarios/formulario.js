/**
 * Administración > Sistema > Usuarios > Crear and Ver
 * (docs/es/administracion/usuarios.md): the ficha, the data and the permissions
 * of a user. The server checks everything again when saving.
 */
import { alert, can, confirm, mountScreen, page, toast, useUnsavedChanges } from "../../../stylebook/index.js";
import { DetalleAuditoria } from "../../Reportes/auditoria/detalle.js";
import { VentanaRegistros } from "../../Reportes/auditoria/registros.js";
import { AsignarPermisos } from "../Permisos/asignar_permisos.js";
import { usePermisos } from "../Permisos/permisos.js";
import { eliminarUsuario } from "./eliminar.js";
import { FichaUsuario, ultimoIngreso } from "./ficha.js";
import { ESTADOS, api, estadoDe } from "./usuarios.js";

const { computed, onBeforeUnmount, reactive, ref, watch } = Vue;
const { id, perfiles, perfil: perfilInicial = "", auditoria = false } = page.screen;
const isNuevo = id === 0;
const isEditable = can("save");
/** The fields of the tab Datos, to open it when one has an error. */
const EN_DATOS = ["nombre", "usuario", "documento", "correo", "perfil", "estado", "contrasena", "foto"];

mountScreen({
    components: { AsignarPermisos, DetalleAuditoria, FichaUsuario, VentanaRegistros },
    setup() {
        const pestana = ref(isNuevo ? "datos" : "ficha");
        const usuario = reactive({ nombre: "", usuario: "", documento: "", correo: "", perfil: "", estado: "1", contrasena: "" });
        const foto = ref(null);
        const fotoNueva = ref("");
        /** The user as it is saved. */
        const datos = ref(null);
        const errores = ref({});
        const error = ref("");
        const isGuardando = ref(false);
        const permisos = reactive(usePermisos());
        const cambios = reactive(useUnsavedChanges(() => [usuario, foto.value?.name ?? "", permisos.cambiadas.length]));
        const registros = ref(null);
        const detalle = ref(null);
        let turno = 0;

        watch(foto, (archivo) => {
            URL.revokeObjectURL(fotoNueva.value);
            fotoNueva.value = archivo ? URL.createObjectURL(archivo) : "";
        });
        onBeforeUnmount(() => URL.revokeObjectURL(fotoNueva.value));

        async function abrir() {
            const respuesta = await api.post("datos", { id });
            if (!respuesta.status) {
                error.value = respuesta.msg;
                return;
            }
            Object.assign(usuario, respuesta.usuario, { contrasena: "" });
            foto.value = null;
            errores.value = {};
            permisos.cargar(respuesta.opciones, respuesta.permisos ?? {}, respuesta.permisos_perfil);
            datos.value = respuesta;
            if (isNuevo && perfiles.some(({ value, activo }) => activo && value === perfilInicial)) {
                usuario.perfil = perfilInicial;
                await cambiarPerfil(perfilInicial, "");
            }
            cambios.markSaved();
        }

        /** Another profile brings its permissions, with the individual ones the user has in it. */
        async function cambiarPerfil(perfil, anterior) {
            const mio = ++turno;
            if (permisos.cambiadas.length && !await confirm({ title: "¿Cambiar el perfil?", message: "Se pierden los cambios de permisos que no ha guardado y se cargan los del otro perfil.", tone: "danger", confirmText: "Cambiar el perfil" })) {
                usuario.perfil = anterior;
                return;
            }
            const respuesta = await api.post("permisos", { id, perfil });
            if (mio !== turno) {
                return;
            }
            if (respuesta.status) {
                permisos.reemplazar(respuesta.permisos, respuesta.permisos_perfil);
            } else {
                usuario.perfil = anterior;
                alert({ title: "No se cargaron los permisos del perfil", message: respuesta.msg, tone: "danger" });
            }
        }

        async function guardar() {
            if (isGuardando.value || datos.value === null) {
                return;
            }
            if (!isNuevo && !cambios.isDirty) {
                alert({ title: "No hay cambios por guardar.", tone: "info" });
                return;
            }
            const cuantos = permisos.cambiadas.length;
            const message = [
                cuantos ? `${cuantos === 1 ? "Cambia 1 permiso individual" : `Cambian ${cuantos} permisos individuales`}; los demás usuarios del perfil no cambian.` : "",
                usuario.contrasena && !isNuevo ? "Cambia su contraseña." : "",
            ].filter(Boolean).join(" ");
            if (!await confirm({ title: isNuevo ? "¿Crear el usuario?" : "¿Guardar los cambios?", message, confirmText: "Guardar" }) || isGuardando.value) {
                return;
            }
            isGuardando.value = true;
            const respuesta = await api.post("guardar", { id, ...usuario, permisos: permisos.cambios(), ...(foto.value ? { foto: foto.value } : {}) });
            isGuardando.value = false;
            errores.value = respuesta.errores ?? {};
            if (!respuesta.status) {
                if (EN_DATOS.some((campo) => errores.value[campo])) {
                    pestana.value = "datos";
                }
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
            if (datos.value !== null && await eliminarUsuario(id, datos.value)) {
                cambios.leaveTo(api.urlOf("buscar"));
            }
        }

        abrir();

        return {
            ESTADOS, id, isNuevo, isEditable, auditoria, pestana, usuario, foto, datos, errores, error, permisos, cambios, registros, detalle,
            hacer: (accion) => ({ save: guardar, delete: eliminar }[accion]?.()),
            async ir(numero) {
                if (numero && await cambios.canDiscard()) {
                    cambios.leaveTo(api.urlOf(`ver/${numero}`));
                }
            },
            /** The same windows as the activity maps of Auditoría, only with what this user did. */
            verAuditoria() {
                registros.value.abrir("Auditoría del usuario", datos.value.usuario.nombre, { usuario_id: id });
            },
            elegirPerfil(perfil) {
                const anterior = usuario.perfil;
                usuario.perfil = perfil;
                cambiarPerfil(perfil, anterior);
            },
            /** An inactive profile is offered only to who already has it. */
            perfiles: computed(() => perfiles.filter(({ value, activo }) => activo || value === datos.value?.usuario?.perfil)),
            ingreso: computed(() => (datos.value?.usuario ? ultimoIngreso(datos.value.ultimo_ingreso) : "")),
            fotoActual: computed(() => fotoNueva.value || datos.value?.foto || ""),
            titulo: isNuevo ? "Crear usuario" : isEditable ? "Editar usuario" : "Ver usuario",
            estado: computed(() => (datos.value?.usuario ? estadoDe(datos.value.usuario.estado === "1") : null)),
            ficha: computed(() => (datos.value?.usuario ? [{ label: "Nombre", value: datos.value.usuario.nombre, key: "nombre" }, { label: "Perfil", value: datos.value.nombre_perfil }] : [])),
            pestanas: computed(() => [
                ...(isNuevo ? [] : [{ value: "ficha", label: "Ficha" }]),
                ...(isEditable ? [{ value: "datos", label: "Datos" }] : []),
                { value: "permisos", label: "Permisos" },
            ]),
        };
    },
    template: `
        <app-frame @action="hacer">
            <div class="ui-page">
                <ui-page-title icon="user" :title="titulo" :dirty="cambios.isDirty"><template v-if="ingreso" #actions><span class="ui-field__hint">{{ ingreso }}</span></template></ui-page-title>
                <ui-document-card v-if="!isNuevo && datos" label="Código" :number="id" :previous="datos.anterior" :next="datos.siguiente" :status="estado" :data="ficha" @go="ir">
                    <template #nombre="{ item }"><ui-avatar size="sm" :name="item.value" :src="datos.foto" /> {{ item.value }}</template>
                </ui-document-card>
                <ui-alert v-if="error" tone="danger" :message="error" />
                <template v-if="datos">
                    <div class="ui-page__bar"><ui-segmented v-model="pestana" aria-label="Partes del usuario" :options="pestanas" /></div>
                    <ficha-usuario v-if="pestana === 'ficha'" :datos="datos" :auditoria="auditoria" @auditoria="verAuditoria" />
                    <div v-else-if="pestana === 'datos'" class="ui-page__body">
                        <ui-panel title="Ingreso y foto" icon="lock">
                            <ui-form-grid :columns="4">
                                <ui-input v-model="usuario.usuario" label="Usuario" required maxlength="50" autocomplete="off" :error="errores.usuario" hint="Con el que inicia sesión." />
                                <ui-input v-model="usuario.contrasena" type="password" label="Contraseña" :required="isNuevo" autocomplete="new-password" :error="errores.contrasena" :hint="isNuevo ? 'Mínimo 8 caracteres.' : 'Mínimo 8 caracteres. Vacía no la cambia.'" />
                                <ui-form-grid class="ui-span-2" :columns="5">
                                    <!-- El primer quinto, libre, separa la foto de la contraseña. -->
                                    <span aria-hidden="true"></span>
                                    <ui-field class="ui-span-4" label="Foto" group for="foto" :error="errores.foto">
                                        <div class="ui-page__bar">
                                            <ui-avatar size="lg" :name="usuario.nombre" :src="fotoActual" />
                                            <!-- Sin v-model: su lista de archivos crece y desalinea la foto. -->
                                            <ui-file-input :model-value="null" aria-label="Cambiar foto" accept="image/png,image/jpeg,image/gif" :placeholder="foto ? foto.name : 'Cambiar foto'" @update:model-value="foto = $event" />
                                            <ui-button v-if="foto" icon-only variant="ghost" icon="close" label="Quitar la foto escogida" @click="foto = null" />
                                        </div>
                                    </ui-field>
                                </ui-form-grid>
                            </ui-form-grid>
                        </ui-panel>
                        <ui-panel title="Datos del usuario" icon="user">
                            <ui-form-grid>
                                <ui-input v-model="usuario.nombre" label="Nombre" required maxlength="100" autocomplete="off" :error="errores.nombre" />
                                <ui-input v-model="usuario.documento" label="CC/NIT" required maxlength="20" autocomplete="off" :error="errores.documento" :hint="isNuevo ? '' : 'Si lo cambia, su vigencia lo sigue.'" />
                                <ui-input v-model="usuario.correo" type="email" label="Correo" required maxlength="200" autocomplete="off" :error="errores.correo" />
                                <ui-select :model-value="usuario.perfil" label="Perfil" required placeholder="Seleccione" :options="perfiles" :error="errores.perfil" @update:model-value="elegirPerfil" />
                                <ui-segmented v-model="usuario.estado" label="Estado" :options="ESTADOS" :error="errores.estado" />
                            </ui-form-grid>
                        </ui-panel>
                    </div>
                    <template v-else>
                        <ui-alert v-if="datos.administrador" tone="info" message="Es el administrador principal: tiene todos los permisos, sin importar lo que se marque aquí." />
                        <ui-alert v-else-if="!usuario.perfil" tone="info" message="Seleccione primero el perfil en Datos: el usuario empieza con sus permisos." />
                        <asignar-permisos :permisos="permisos" :editable="isEditable && usuario.perfil !== ''" />
                    </template>
                </template>
            </div>
            <!-- En este orden: el detalle se abre encima de la lista. -->
            <template v-if="auditoria">
                <ventana-registros ref="registros" @ver="detalle.abrir($event)" />
                <detalle-auditoria ref="detalle" />
            </template>
        </app-frame>`,
});
