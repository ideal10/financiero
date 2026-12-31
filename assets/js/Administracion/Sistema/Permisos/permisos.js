/**
 * The permissions being edited in Usuarios and in Perfiles: which options are
 * allowed, which ones changed, and the rows of the table. The menu comes from
 * the server (PermisoCatalog::tree()); only the changes go back.
 */
const { computed, reactive, ref } = Vue;
const { matchesWords } = window.Stylebook;

export const ACCIONES = [
    { key: "r", label: "Leer" },
    { key: "w", label: "Crear" },
    { key: "u", label: "Actualizar" },
    { key: "d", label: "Eliminar" },
];

const TODO = "todo";

/** The options under each group, from the module down. */
function filasDe(opciones) {
    const filas = [];
    const opcion = (padres, nivel) => ({ id, nombre }) => {
        filas.push({ id: `o${id}`, opcion: id, nombre, nivel, padres });
        return id;
    };
    const grupo = (id, nombre, padres, llenar) => {
        const fila = { id, nombre, nivel: padres.length, padres, opciones: [] };
        filas.push(fila);
        fila.opciones = llenar([...padres, id]);
        return fila.opciones;
    };
    opciones.forEach((modulo) => grupo(`m${modulo.id}`, modulo.nombre, [], (enModulo) => modulo.niveles.flatMap((nivel) => (
        grupo(`m${modulo.id}n${nivel.id}`, nivel.nombre, enModulo, (enNivel) => [
            ...nivel.opciones.map(opcion(enNivel, enNivel.length)),
            ...nivel.secciones.flatMap((seccion) => grupo(`s${seccion.id}`, seccion.nombre, enNivel, (enSeccion) => seccion.opciones.map(opcion(enSeccion, enSeccion.length)))),
        ])
    ))));
    return filas;
}

export function usePermisos() {
    const filas = ref([]);
    /** {option: "rwud"}, with the letters of what is allowed. */
    const actuales = ref({});
    const guardados = ref({});
    /** The ones of the profile, only in Usuarios. */
    const perfil = ref(null);
    const abiertos = ref(new Set());
    const texto = ref("");

    const letras = (permisos, opcion) => permisos[opcion] ?? "";
    const opciones = computed(() => filas.value.filter((fila) => fila.opcion !== undefined).map(({ opcion }) => opcion));
    const cambiadas = computed(() => opciones.value.filter((opcion) => letras(actuales.value, opcion) !== letras(guardados.value, opcion)));
    const individuales = computed(() => (perfil.value ? opciones.value.filter((opcion) => letras(actuales.value, opcion) !== letras(perfil.value, opcion)) : []));

    const visibles = computed(() => {
        if (texto.value.trim() === "") {
            return [
                { id: TODO, nombre: "Todo", nivel: 0, padres: [], opciones: opciones.value },
                ...filas.value.filter(({ padres }) => padres.every((padre) => abiertos.value.has(padre))),
            ];
        }
        const nombres = Object.fromEntries(filas.value.map(({ id, nombre }) => [id, nombre]));
        const halladas = filas.value.filter((fila) => fila.opcion !== undefined && matchesWords([...fila.padres.map((padre) => nombres[padre]), fila.nombre].join(" "), texto.value));
        const grupos = new Set(halladas.flatMap(({ padres }) => padres));
        const ids = new Set(halladas.map(({ id }) => id));
        // While searching, a group is only the heading of what was found: its switch would change options that are not seen.
        return filas.value.filter(({ id }) => grupos.has(id) || ids.has(id)).map((fila) => (fila.opciones ? { ...fila, isTitulo: true } : fila));
    });

    function poner(opcion, accion, permite) {
        const permitidas = letras(actuales.value, opcion);
        actuales.value[opcion] = ACCIONES.map(({ key }) => key).filter((key) => (key === accion ? permite : permitidas.includes(key))).join("");
    }

    return reactive({
        filas, visibles, texto, cambiadas, individuales, total: computed(() => opciones.value.length),
        cargar(menu, permisos, delPerfil = null) {
            filas.value = filasDe(menu);
            this.reemplazar(permisos, delPerfil);
        },
        /** The permissions of another profile: they are what is saved as soon as the user has it. */
        reemplazar(permisos, delPerfil = null) {
            actuales.value = { ...permisos };
            guardados.value = { ...permisos };
            perfil.value = delPerfil;
        },
        /** How many of the options of the row allow the action. */
        cuantas: (fila, accion) => (fila.opciones ?? [fila.opcion]).filter((opcion) => letras(actuales.value, opcion).includes(accion)).length,
        cambiar: (fila, accion, permite) => (fila.opciones ?? [fila.opcion]).forEach((opcion) => poner(opcion, accion, permite)),
        isAbierto: ({ id }) => abiertos.value.has(id),
        alternar({ id }) {
            const nuevos = new Set(abiertos.value);
            if (!nuevos.delete(id)) {
                nuevos.add(id);
            }
            abiertos.value = nuevos;
        },
        desplegar(todos) {
            abiertos.value = new Set(todos ? filas.value.filter((fila) => fila.opciones).map(({ id }) => id) : []);
        },
        isCambiada: ({ opcion }) => cambiadas.value.includes(opcion),
        isIndividual: ({ opcion }) => individuales.value.includes(opcion),
        /** For the server: {option: {r, w, u, d}} of what changed. */
        cambios: () => JSON.stringify(Object.fromEntries(cambiadas.value.map((opcion) => [
            opcion, Object.fromEntries(ACCIONES.map(({ key }) => [key, letras(actuales.value, opcion).includes(key)])),
        ]))),
    });
}
