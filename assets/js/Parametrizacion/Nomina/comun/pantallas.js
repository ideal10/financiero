/**
 * Crear y Ver de las pantallas de Nómina. Cada una pone:
 *
 * - `parametro`, sus datos y reglas: api, el ("el periodo"), plural, icono, femenino, vacio(),
 *   desdeServidor(registro), paraServidor(form), faltantesDe(form) y conCero, si el 0 es un
 *   registro (el destino de compra 00) y no "ninguno";
 * - `Formulario` y, si lleva algo al lado, `Lateral`: componentes con propsFormulario;
 * - `acciones`, si su barra tiene más botones que los de siempre, por su clave:
 *   {hacer: (pantalla) => …, isVisible?: (pantalla) => boolean}, con pantalla = {id, form, cambios}.
 *
 * Los datos vienen de los hijos de PantallaNominaController, que también da el título.
 */
import { alert, can, confirm, mountScreen, page, toast, useToolbar, useUnsavedChanges } from "../../../stylebook/index.js";
import { useGuardar } from "./guardar.js";

const { computed, onMounted, reactive, ref } = Vue;

export const propsFormulario = {
    /** Lo que se escribe: vacio() o desdeServidor(). Los campos escriben en él. */
    form: { type: Object, required: true },
    /** `opciones` del servidor: las normas y lo que se puede escoger. */
    opciones: { type: Object, default: () => ({}) },
    errores: { type: Object, default: () => ({}) },
    /** Sin ella solo se lee. */
    editable: { type: Boolean, default: false },
    /** Como está guardado; null al crear. */
    registro: { type: Object, default: null },
    /** Quién lo usa, como lo responde cada controlador. */
    usos: { type: [Array, String, Number], default: null },
    /** Por qué no se puede cambiar una parte; vacío si se puede. */
    fijo: { type: String, default: "" },
};

const componentes = (Formulario, Lateral) => ({ Formulario, ...(Lateral ? { Lateral } : {}) });

/** Qué botones propios se ven, para useToolbar(). */
const visiblesDe = (acciones, pantalla) => Object.fromEntries(Object.entries(acciones).map(([clave, { isVisible }]) => [clave, isVisible ? isVisible(pantalla) : true]));

/** Sin nada al lado, el formulario toma todo el ancho. */
const lateral = (Lateral, atributos) => (Lateral ? `<template #aside><lateral ${atributos} /></template>` : "");

export function montarCrear(parametro, { Formulario, Lateral = null, nota, acciones = {} }) {
    const atributos = ":form=\"form\" :opciones=\"opciones\" :errores=\"errores\" editable";
    const { api } = parametro;

    mountScreen({
        components: componentes(Formulario, Lateral),
        setup() {
            const form = reactive(parametro.vacio());
            const opciones = ref({});
            const cambios = reactive(useUnsavedChanges(() => form));
            const { errores, guardar } = useGuardar(form, parametro);
            const pantalla = { id: "", form, cambios };
            cambios.markSaved();
            if (Object.keys(acciones).length) {
                useToolbar(() => visiblesDe(acciones, pantalla));
            }

            async function crear() {
                const respuesta = await guardar("");
                if (respuesta) {
                    await alert({ title: respuesta.msg, tone: "success" });
                    cambios.leaveTo(api.urlOf(`ver/${encodeURIComponent(respuesta.id)}`));
                }
            }

            onMounted(async () => {
                const respuesta = await api.post("getDatosIniciales");
                if (respuesta.status) {
                    opciones.value = respuesta.opciones;
                } else {
                    alert({ title: respuesta.msg, tone: "danger" });
                }
            });

            return {
                form, opciones, cambios, errores, nota, titulo: page.screen.titulo, icono: parametro.icono,
                hacer: (accion) => (acciones[accion] ? acciones[accion].hacer(pantalla) : crear()),
            };
        },
        template: `
            <app-frame @action="hacer">
                <ui-form-page :title="titulo" :icon="icono" :dirty="cambios.isDirty" :note="nota">
                    <formulario ${atributos} />
                    ${lateral(Lateral, atributos)}
                </ui-form-page>
            </app-frame>`,
    });
}

/**
 * Ver, y Editar para quien tiene permiso.
 *
 * @param {{nota: string, notaLectura: string, datos?: (registro, usos) => object[], etiqueta?: string, estadoDe?: (registro) => {label: string, tone: string}}} pantalla
 *   datos, los de la tarjeta; etiqueta, el nombre del número entre las flechas, o null si solo hay un registro;
 *   estadoDe, el estado de lo que no se activa ni se inactiva
 */
export function montarVer(parametro, { Formulario, Lateral = null, nota, notaLectura, datos = () => [], etiqueta = "Código", estadoDe = null, acciones = {} }) {
    const atributos = "v-if=\"registro\" :form=\"form\" :opciones=\"opciones\" :errores=\"errores\" :editable=\"isEditable\" :registro=\"registro\" :usos=\"usos\" :fijo=\"fijo\"";
    const { api, el, femenino } = parametro;
    const { id } = page.screen;
    const isEditable = can("save");
    const leerEstado = estadoDe ?? (({ estado }) => (estado ? { label: (estado === "S" ? "Activ" : "Inactiv") + (femenino ? "a" : "o"), tone: estado === "S" ? "success" : "danger" } : null));
    const vecino = (numero) => (numero || (parametro.conCero && numero === 0) ? numero : null);

    mountScreen({
        components: componentes(Formulario, Lateral),
        setup() {
            const form = reactive(parametro.vacio());
            const guardado = reactive({ opciones: {}, registro: null, usos: null, fijo: "", vecinos: {} });
            const error = ref("");
            const cambios = reactive(useUnsavedChanges(() => form));
            const { errores, guardar } = useGuardar(form, parametro);
            const isActivo = computed(() => guardado.registro?.estado === "S");
            const pantalla = { id, form, cambios };
            useToolbar(() => ({ ...visiblesDe(acciones, pantalla), inactivar: isActivo.value, reactivar: guardado.registro?.estado === "N" }));

            async function cargar() {
                const respuesta = await api.post("getDatos", { id });
                if (!respuesta.status) {
                    error.value = respuesta.msg;
                    return;
                }
                Object.assign(guardado, respuesta.data);
                Object.assign(form, parametro.desdeServidor(respuesta.data.registro));
                cambios.markSaved();
            }

            async function irA(numero) {
                const otro = await api.post("getDatos", { id: numero });
                if (!otro.status) {
                    alert({ title: otro.msg, tone: "warning" });
                } else if (await cambios.canDiscard()) {
                    cambios.leaveTo(api.urlOf(`ver/${numero}`));
                }
            }

            async function editar() {
                if (!cambios.isDirty) {
                    toast.info("No hay cambios para guardar.");
                    return;
                }
                const respuesta = await guardar(id);
                if (respuesta) {
                    await cargar();
                    toast.success(respuesta.msg);
                }
            }

            /** No toca lo que se está escribiendo. */
            async function cambiarEstado() {
                const activar = !isActivo.value;
                if (!activar && !await confirm({ title: `¿Inactivar ${el}?`, message: "No se podrá escoger en lo nuevo. Se puede reactivar después.", tone: "warning", confirmText: `Inactivar ${el}` })) {
                    return;
                }
                const respuesta = await api.post("cambiarEstado", { id, activo: activar ? 1 : 0 });
                if (respuesta.status) {
                    guardado.registro.estado = activar ? "S" : "N";
                    toast.success(respuesta.msg);
                } else {
                    alert({ title: activar ? "No se reactivó" : "No se inactivó", message: respuesta.msg, tone: "danger" });
                }
            }

            onMounted(cargar);

            return {
                form, ...Vue.toRefs(guardado), cambios, error, errores, irA, isEditable, vecino, etiqueta: etiqueta ?? "",
                titulo: page.screen.titulo, icono: parametro.icono, numero: etiqueta === null || typeof id !== "number" ? null : id,
                estado: computed(() => (guardado.registro ? leerEstado(guardado.registro) : null)),
                tarjeta: computed(() => (guardado.registro ? datos(guardado.registro, guardado.usos) : [])),
                notaVisible: computed(() => error.value || (isEditable ? nota : notaLectura)),
                hacer(accion) {
                    if (acciones[accion]) {
                        return acciones[accion].hacer(pantalla);
                    }
                    return accion === "save" ? editar() : cambiarEstado();
                },
            };
        },
        template: `
            <app-frame @action="hacer">
                <ui-form-page :title="titulo" :icon="icono" :dirty="cambios.isDirty" :label="etiqueta" :number="numero" :previous="vecino(vecinos.anterior)" :next="vecino(vecinos.siguiente)" :status="estado" :data="tarjeta" :note="notaVisible" :note-tone="error ? 'danger' : 'warning'" @go="irA">
                    <formulario ${atributos} />
                    ${lateral(Lateral, atributos)}
                </ui-form-page>
            </app-frame>`,
    });
}
