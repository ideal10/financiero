/**
 * What happens to the users of a profile that is deleted or deactivated, or
 * to one of them that is taken out of it.
 * preguntar() gives what the server asks for in `destino`, or null if it is
 * closed without confirming. Buscar and the form share the deletion.
 */
import { alert, confirm, toast } from "../../../stylebook/index.js";
import { eliminarUsuario } from "../Usuarios/eliminar.js";
import { api as usuariosApi } from "../Usuarios/usuarios.js";
import { api, estadoDe } from "./perfiles.js";

const { computed, reactive, ref } = Vue;

const COLUMNAS = [
    { key: "nombre", label: "Usuario", secondary: "usuario" },
    { key: "firmas", label: "Documentos que firma", align: "center", fit: true },
    { key: "estado", label: "Estado", align: "center", fit: true },
];

const cuantos = (usuarios) => (usuarios.length === 1 ? "1 usuario" : `${usuarios.length} usuarios`);

/** What each operation says; the server decides again what is allowed. */
const OPERACIONES = {
    eliminar: {
        titulo: (perfil) => `¿Eliminar el perfil ${perfil}?`,
        aviso: "Si eliminas este perfil, también se eliminarán los siguientes usuarios asociados. Si no deseas eliminarlos, puedes trasladarlos primero a otro perfil.",
        opcion: () => ({ label: "Eliminar también los usuarios", description: "No podrán volver a entrar y no se puede deshacer. Sus registros de Auditoría se conservan." }),
        afectados: (usuarios) => usuarios,
        boton: (usuarios) => `Eliminar el perfil y ${cuantos(usuarios)}`,
        botonTraslado: "Trasladar y eliminar el perfil",
    },
    inactivar: {
        titulo: (perfil) => `¿Inactivar el perfil ${perfil}?`,
        aviso: "Inactivar este perfil afecta el acceso de sus usuarios: no pueden quedar activos con un perfil inactivo. Escoja qué hacer con ellos.",
        opcion: () => ({ label: "Inactivar también los usuarios", description: "No podrán entrar hasta que se activen de nuevo, con un perfil activo." }),
        afectados: (usuarios) => usuarios.filter(({ activo }) => activo),
        boton: (usuarios) => `Inactivar el perfil y ${cuantos(usuarios)}`,
        botonTraslado: "Trasladar e inactivar el perfil",
    },
    /** Only one user, who keeps nothing in this profile. */
    retirar: {
        valor: "eliminar",
        titulo: (perfil, [{ nombre }]) => `¿Qué desea hacer con ${nombre}?`,
        aviso: "Un usuario siempre tiene un perfil: puede pasarlo a otro o eliminarlo.",
        pregunta: "Qué hacer con el usuario",
        traslado: "Cambiarlo a otro perfil",
        recibe: "Recibe los permisos de ese perfil y conserva los individuales que hoy tiene distintos.",
        opcion: () => ({ label: "Eliminar definitivamente el usuario", description: "No podrá volver a entrar y no se puede deshacer. Se pregunta de nuevo antes de eliminarlo." }),
        afectados: (usuarios) => usuarios,
        boton: () => "Eliminar el usuario…",
        botonTraslado: "Trasladar el usuario",
    },
};

export function useDestino() {
    const isAbierto = ref(false);
    const operacion = ref("eliminar");
    const perfil = ref("");
    const accion = ref("");
    const destino = ref("");
    const datos = ref({ usuarios: [], destinos: [], impedimentos: {} });
    let responder = () => {};

    const textos = computed(() => OPERACIONES[operacion.value]);
    const isTraslado = computed(() => accion.value === "trasladar");
    const afectados = computed(() => textos.value.afectados(datos.value.usuarios));

    function cerrar(respuesta) {
        isAbierto.value = false;
        responder(respuesta);
        responder = () => {};
    }

    return reactive({
        isAbierto, accion, destino, isTraslado,
        titulo: computed(() => (datos.value.usuarios.length ? textos.value.titulo(perfil.value, datos.value.usuarios) : "")),
        aviso: computed(() => textos.value.aviso),
        pregunta: computed(() => textos.value.pregunta ?? "Qué hacer con los usuarios"),
        usuarios: computed(() => datos.value.usuarios),
        destinos: computed(() => datos.value.destinos),
        opciones: computed(() => {
            const { impedimentos, destinos } = datos.value;
            const trasladar = impedimentos.trasladar || (destinos.length ? "" : "No hay otro perfil activo.");
            const propia = textos.value.opcion();
            const valor = textos.value.valor ?? operacion.value;
            return [
                { value: "trasladar", label: textos.value.traslado ?? "Trasladar los usuarios a otro perfil", description: trasladar || textos.value.recibe || "Reciben los permisos de ese perfil y conservan los individuales que hoy tienen distintos.", disabled: trasladar !== "" },
                { value: valor, label: propia.label, description: impedimentos[valor] || propia.description, disabled: Boolean(impedimentos[valor]) },
            ];
        }),
        boton: computed(() => (isTraslado.value ? textos.value.botonTraslado : textos.value.boton(afectados.value))),
        isListo: computed(() => (isTraslado.value ? destino.value !== "" : accion.value !== "")),
        /** Where they are and where they go. */
        cambio: computed(() => [
            { label: "Perfil actual", value: perfil.value },
            { label: "Perfil de destino", value: datos.value.destinos.find(({ value }) => value === destino.value)?.label ?? "", accent: true },
        ]),
        /** @param {"eliminar" | "inactivar" | "retirar"} cual */
        preguntar(cual, nombre, respuesta) {
            operacion.value = cual;
            perfil.value = nombre;
            datos.value = respuesta;
            accion.value = "";
            destino.value = "";
            isAbierto.value = true;
            return new Promise((resolver) => { responder = resolver; });
        },
        aceptar: () => cerrar({ destino: accion.value, perfil_destino: isTraslado.value ? destino.value : "", usuarios_destino: datos.value.usuarios.map(({ id }) => id).join(",") }),
        cancelar: () => cerrar(null),
    });
}

/**
 * Asks and deletes the profile, with or without users.
 *
 * @returns {Promise<boolean>} whether it was deleted
 */
export async function eliminarPerfil(id, ventana) {
    const actual = await api.post("usuarios", { id });
    if (!actual.status || actual.bloqueo) {
        alert({ title: "No se puede eliminar", message: actual.bloqueo || actual.msg, tone: actual.status ? "warning" : "danger" });
        return false;
    }
    let datos = {};
    if (actual.usuarios.length) {
        datos = await ventana.preguntar("eliminar", actual.nombre, actual);
        if (datos === null) {
            return false;
        }
    } else if (!await confirm({ title: `¿Eliminar el perfil ${actual.nombre}?`, message: "No tiene usuarios. Se eliminan el perfil y sus permisos, y no se puede deshacer. Queda el registro en Auditoría.", tone: "danger", confirmText: "Eliminar el perfil" })) {
        return false;
    }
    const respuesta = await api.post("eliminar", { id, ...datos });
    if (!respuesta.status) {
        alert({ title: "No se eliminó", message: respuesta.pendientes ? "Los usuarios del perfil cambiaron mientras confirmaba. Inténtelo de nuevo." : respuesta.msg, tone: "danger" });
        return false;
    }
    await alert({ title: respuesta.msg, tone: "success" });
    return true;
}

/**
 * Asks what to do with a user of the profile, and does it: gives them another
 * one or deletes them.
 *
 * @returns {Promise<object[] | null>} how the users of the profile are now, null if nothing changed
 */
export async function retirarUsuario(id, usuario, ventana) {
    const actual = await api.post("usuarios", { id, usuario });
    if (!actual.status || !actual.usuarios.length) {
        alert({ title: "No se puede", message: actual.status ? "El usuario ya no tiene este perfil. Recargue la página." : actual.msg, tone: "danger" });
        return null;
    }
    const elegido = await ventana.preguntar("retirar", actual.nombre, actual);
    if (elegido === null) {
        return null;
    }
    if (elegido.destino === "trasladar") {
        const respuesta = await api.post("asignar", { id: elegido.perfil_destino, usuario, perfil_anterior: id, traslado: 1 });
        if (!respuesta.status) {
            alert({ title: "No se trasladó", message: respuesta.msg, tone: "danger" });
            return null;
        }
        toast.success(respuesta.msg);
    } else {
        const datos = await usuariosApi.post("datos", { id: usuario });
        if (!datos.status) {
            alert({ title: datos.msg, tone: "danger" });
            return null;
        }
        if (!await eliminarUsuario(usuario, datos)) {
            return null;
        }
    }
    return (await api.post("usuarios", { id })).usuarios ?? null;
}

export const VentanaDestino = {
    props: { destino: { type: Object, required: true } },
    setup: () => ({ COLUMNAS, estadoDe }),
    template: `
        <ui-modal :model-value="destino.isAbierto" size="lg" :title="destino.titulo" @close="destino.cancelar()">
            <ui-alert tone="warning" :message="destino.aviso" />
            <ui-table max-height="30vh" caption="Usuarios del perfil" :columns="COLUMNAS" :rows="destino.usuarios"><template #cell-estado="{ row }"><ui-status v-bind="estadoDe(row.activo)" /></template></ui-table>
            <ui-radio-group v-model="destino.accion" :label="destino.pregunta" :options="destino.opciones" />
            <ui-select v-if="destino.isTraslado" v-model="destino.destino" label="Perfil de destino" required placeholder="Seleccione" :options="destino.destinos" />
            <ui-details v-if="destino.isTraslado" :items="destino.cambio" />
            <template #footer>
                <ui-button label="Cancelar" @click="destino.cancelar()" />
                <ui-button :variant="destino.isTraslado ? 'primary' : 'danger'" :label="destino.accion ? destino.boton : 'Escoja qué hacer'" :disabled="!destino.isListo" @click="destino.aceptar()" />
            </template>
        </ui-modal>`,
};
