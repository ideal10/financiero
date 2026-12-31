/** Gestión Humana > Procesos > Nómina > Vacaciones e Incapacidades: Ver, y Editar para quien tiene permiso. */
import { alert, can, confirm, mountScreen, page, toast, useToolbar, useUnsavedChanges } from "../../../../stylebook/index.js";
import { useGuardar } from "../../../../Parametrizacion/Nomina/comun/guardar.js";
import { PanelMeses, PanelNovedad } from "./formulario.js";
import { CLASE, ESTADOS, api, reglas, useNovedad } from "./novedad.js";

const { computed, onMounted, reactive, ref } = Vue;

const { id, titulo } = page.screen;
const isEditable = can("save");

mountScreen({
    components: { PanelMeses, PanelNovedad },
    setup() {
        const novedad = useNovedad();
        const cambios = reactive(useUnsavedChanges(() => novedad.form));
        const { errores, guardar } = useGuardar(novedad.form, reglas);
        const guardada = ref(null);
        const vecinos = ref({});
        const error = ref("");
        useToolbar(() => ({ inactivar: guardada.value?.estado === "S" && !guardada.value.fijo, activar: guardada.value?.estado === "N" }));

        async function cargar() {
            const respuesta = await api.post("datos", { id });
            if (!respuesta.status) {
                error.value = respuesta.msg;
                return;
            }
            guardada.value = respuesta.novedad;
            vecinos.value = respuesta.vecinos;
            novedad.abrir(respuesta.novedad);
            cambios.markSaved();
        }

        async function editar() {
            if (!guardada.value) {
                return;
            }
            const rechazo = await novedad.calculado();
            if (rechazo) {
                alert({ title: "No se puede guardar todavía", message: rechazo.msg, tone: "warning" });
                return;
            }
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

        /** Recarga lo guardado: con cambios sin guardar, pregunta antes. */
        async function cambiarEstado(activar) {
            if (!await cambios.canDiscard()) {
                return;
            }
            if (!activar && !await confirm({ title: `¿Inactivar ${CLASE.las}?`, message: "Sus días no se descontarán del sueldo. Se puede activar después.", tone: "warning", confirmText: "Inactivar" })) {
                return;
            }
            const respuesta = await api.post("estado", { id, activo: activar ? 1 : 0 });
            if (respuesta.status) {
                await cargar();
                toast.success(respuesta.msg);
            } else {
                alert({ title: activar ? "No se activó" : "No se inactivó", message: respuesta.msg, tone: "danger" });
            }
        }

        async function irA(numero) {
            if (await cambios.canDiscard()) {
                cambios.leaveTo(api.urlOf(`ver/${numero}`));
            }
        }

        onMounted(async () => {
            const respuesta = await novedad.cargarOpciones();
            if (respuesta.status) {
                await cargar();
            } else {
                error.value = respuesta.msg;
            }
        });

        return {
            novedad, cambios, guardada, vecinos, error, irA, id, titulo, isEditable, CLASE,
            errores: computed(() => ({ ...errores.value, ...(novedad.rechazo?.campo ? { [novedad.rechazo.campo]: novedad.rechazo.msg } : {}) })),
            hacer: (accion) => (accion === "save" ? editar() : cambiarEstado(accion === "activar")),
            estado: computed(() => ESTADOS[guardada.value?.estado] ?? null),
            tarjeta: computed(() => (guardada.value ? [
                { label: "Persona", value: guardada.value.contrato.name || "No está en Terceros" },
                { label: "Documento", value: guardada.value.contrato.documento },
                { label: "Contrato", value: guardada.value.contrato.code },
                ...(guardada.value.retiro ? [{ label: "Retiro", value: guardada.value.retiro, format: "date" }] : []),
                { label: "Registrada", value: guardada.value.fecha, format: "date" },
            ] : [])),
            nota: computed(() => {
                if (error.value || !guardada.value) {
                    return error.value;
                }
                if (!isEditable) {
                    return "Solo consulta: no tiene permiso para editar.";
                }
                if (guardada.value.contratoAjeno) {
                    return `El contrato ${guardada.value.contrato.code} hoy es de otra persona: las fechas y el tipo no se pueden cambiar.`;
                }
                return guardada.value.fijo ? "Los meses que ya están en una liquidación no se cambian. Los demás, sí." : "Al cambiar las fechas o el tipo se vuelven a calcular los días de cada mes.";
            }),
        };
    },
    template: `
        <app-frame @action="hacer">
            <ui-form-page :title="titulo" :icon="CLASE.icono" :dirty="cambios.isDirty" label="Número" :number="id" :previous="vecinos.anterior ?? null" :next="vecinos.siguiente ?? null" :status="estado" :data="tarjeta" :note="nota" :note-tone="error ? 'danger' : 'warning'" @go="irA">
                <template v-if="guardada">
                    <panel-novedad :novedad="novedad" :errores="errores" :editable="isEditable" />
                    <panel-meses :novedad="novedad" :errores="errores" :editable="isEditable" />
                </template>
            </ui-form-page>
        </app-frame>`,
});
