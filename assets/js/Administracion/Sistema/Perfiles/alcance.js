/**
 * "¿A quién deseas aplicar los cambios de permisos?": opens when the server
 * says that the profile has users. preguntar() gives {alcance, usuarios}, or
 * null if it is closed without choosing.
 */
const { computed, reactive, ref } = Vue;

const COLUMNAS = [
    { key: "nombre", label: "Usuario", secondary: "usuario" },
    { key: "permisos", label: "Permisos hoy" },
];

const plural = (cuantos, uno, varios) => (cuantos === 1 ? `1 ${uno}` : `${cuantos} ${varios}`);
const nombres = (usuarios) => usuarios.map(({ nombre }) => nombre).join(", ");

export function useAlcance() {
    const isAbierto = ref(false);
    const alcance = ref("");
    const elegidos = ref([]);
    const usuarios = ref([]);
    const cambios = ref(0);
    let responder = () => {};

    const siguen = computed(() => usuarios.value.filter(({ individual }) => !individual));
    const conPropios = computed(() => usuarios.value.filter(({ individual }) => individual));

    function cerrar(respuesta) {
        isAbierto.value = false;
        responder(respuesta);
        responder = () => {};
    }

    return reactive({
        isAbierto, alcance, elegidos,
        filas: computed(() => usuarios.value.map((usuario) => ({
            ...usuario,
            nombre: usuario.nombre + (usuario.activo ? "" : " (inactivo)"),
            permisos: usuario.diferencias ? `${plural(usuario.diferencias, "opción distinta", "opciones distintas")} del perfil` : "Los del perfil",
        }))),
        resumen: computed(() => `${plural(cambios.value, "opción cambia", "opciones cambian")} y el perfil tiene ${plural(usuarios.value.length, "usuario", "usuarios")}. Todavía no se ha guardado nada.`),
        opciones: computed(() => [
            { value: "perfil", label: "Solo al perfil", description: "Cambian los permisos generales del perfil. Los permisos individuales de sus usuarios se conservan." },
            { value: "todos", label: "A todos los usuarios del perfil", description: `Cambian el perfil y ${plural(usuarios.value.length, "usuario", "usuarios")}, también en sus permisos individuales.` },
            { value: "seleccionados", label: "Seleccionar usuarios", description: "Cambian el perfil y los usuarios que marque. Los demás quedan como están." },
        ]),
        aviso: computed(() => {
            if (alcance.value === "todos") {
                return { tone: "warning", texto: `Se modificarán los permisos de todos los usuarios asociados: ${nombres(usuarios.value)}.` };
            }
            if (alcance.value === "perfil") {
                return {
                    tone: "info",
                    texto: (siguen.value.length ? `Reciben el cambio porque no tienen permisos individuales y siguen al perfil: ${nombres(siguen.value)}. ` : "Ningún usuario cambia. ")
                        + (conPropios.value.length ? `Conservan los suyos: ${nombres(conPropios.value)}.` : ""),
                };
            }
            if (alcance.value === "seleccionados") {
                const marcados = usuarios.value.filter(({ id }) => elegidos.value.includes(id));
                return {
                    tone: "info",
                    texto: marcados.length
                        ? `Reciben el cambio: ${nombres(marcados)}. Los demás conservan exactamente los permisos que tienen hoy.`
                        : "No ha marcado a nadie: cambia el perfil y todos sus usuarios conservan los permisos que tienen hoy.",
                };
            }
            return null;
        }),
        preguntar(pregunta) {
            usuarios.value = pregunta.usuarios;
            cambios.value = pregunta.cambios;
            alcance.value = "";
            elegidos.value = [];
            isAbierto.value = true;
            return new Promise((resolver) => { responder = resolver; });
        },
        aceptar: () => cerrar({ alcance: alcance.value, usuarios: elegidos.value.join(",") }),
        cancelar: () => cerrar(null),
    });
}

export const VentanaAlcance = {
    props: { alcance: { type: Object, required: true } },
    setup: () => ({ COLUMNAS }),
    template: `
        <ui-modal :model-value="alcance.isAbierto" size="lg" title="¿A quién deseas aplicar los cambios de permisos?" :description="alcance.resumen" @close="alcance.cancelar()">
            <ui-radio-group v-model="alcance.alcance" aria-label="A quién se aplican" :options="alcance.opciones" />
            <ui-table v-if="alcance.alcance === 'seleccionados'" selectable max-height="35vh" caption="Usuarios del perfil" :columns="COLUMNAS" :rows="alcance.filas" :selected="alcance.elegidos" @select="alcance.elegidos = $event" />
            <ui-alert v-if="alcance.aviso" :tone="alcance.aviso.tone" :message="alcance.aviso.texto" />
            <template #footer>
                <ui-button label="Cancelar" @click="alcance.cancelar()" />
                <ui-button variant="primary" icon="save" label="Guardar" :disabled="!alcance.alcance" @click="alcance.aceptar()" />
            </template>
        </ui-modal>`,
};
