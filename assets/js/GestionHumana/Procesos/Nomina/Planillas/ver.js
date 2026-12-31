/** Gestión Humana > Procesos > Nómina > Planilla: Ver, y Editar para quien tiene permiso. */
import { alert, can, confirm, mountScreen, openDocument, page, toast, useToolbar, useUnsavedChanges } from "../../../../stylebook/index.js";
import { useGuardar } from "../../../../Parametrizacion/Nomina/comun/guardar.js";
import { FormularioPlanilla } from "./formulario.js";
import { ESTADOS, api, reglas, usePlanilla } from "./planilla.js";

const { computed, onMounted, reactive, ref } = Vue;

const { id, titulo } = page.screen;
/** Se pregunta antes de que useToolbar() quite el botón a las que ya no se pueden cambiar. */
const puedeGuardar = can("save");

mountScreen({
    components: { FormularioPlanilla },
    setup() {
        const planilla = usePlanilla();
        const cambios = reactive(useUnsavedChanges(planilla.escrito));
        const { errores, guardar } = useGuardar(planilla.form, reglas);
        const guardada = ref(null);
        const vecinos = ref({});
        const error = ref("");
        const isAbierta = computed(() => guardada.value?.estado === "solicitar");
        const isEditable = computed(() => puedeGuardar && isAbierta.value);
        useToolbar(() => ({ save: isAbierta.value, anular: isAbierta.value }));

        async function cargar() {
            const respuesta = await api.post("datos", { id });
            if (!respuesta.status || !respuesta.planilla) {
                error.value = respuesta.msg ?? "La planilla no existe.";
                return;
            }
            guardada.value = respuesta.planilla;
            vecinos.value = respuesta.vecinos;
            planilla.abrir(respuesta.planilla);
            cambios.markSaved();
        }

        async function editar() {
            if (!isEditable.value) {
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

        async function anular() {
            if (!await cambios.canDiscard()) {
                return;
            }
            if (!await confirm({ title: `¿Anular la planilla ${id}?`, message: "Sus pagos quedan libres para otra planilla. No se puede volver a activar.", tone: "warning", confirmText: "Anular" })) {
                return;
            }
            const respuesta = await api.post("anular", { id });
            if (respuesta.status) {
                await cargar();
                toast.success(respuesta.msg);
            } else {
                alert({ title: "No se anuló", message: respuesta.msg, tone: "danger" });
            }
        }

        async function irA(numero) {
            if (await cambios.canDiscard()) {
                cambios.leaveTo(api.urlOf(`ver/${numero}`));
            }
        }

        onMounted(async () => {
            const respuesta = await planilla.cargarOpciones();
            if (respuesta.status) {
                await cargar();
            } else {
                error.value = respuesta.msg;
            }
        });

        const acciones = { save: editar, anular, pdf: () => openDocument(api.urlOf("pdf"), { id }), excel: () => openDocument(api.urlOf("detalle"), { id }) };

        return {
            planilla, cambios, errores, guardada, vecinos, error, irA, id, titulo, isEditable,
            hacer: (accion) => acciones[accion]?.(),
            estado: computed(() => guardada.value && ESTADOS[guardada.value.estado]),
            tarjeta: computed(() => (guardada.value ? [
                { label: "Mes", value: guardada.value.mes.split("-").reverse().join("/") },
                { label: "Fecha", value: guardada.value.fecha, format: "date" },
                { label: "Personas", value: planilla.personas.length },
                { label: "Total", value: planilla.totales.resultado, format: "money" },
            ] : [])),
            nota: computed(() => {
                if (error.value || !guardada.value) {
                    return error.value;
                }
                const { estado, solicitud } = guardada.value;
                if (estado === "anulado") {
                    return "Está anulada: se ve como se guardó.";
                }
                if (estado === "aprobado") {
                    return "Está aprobada y en contabilidad: no se puede cambiar.";
                }
                if (solicitud) {
                    return `Está en la solicitud de CDP ${solicitud}: no se puede cambiar.`;
                }
                return puedeGuardar ? "Se pueden corregir los aportes de la entidad hasta que tenga solicitud de CDP." : "Solo consulta: no tiene permiso para editar.";
            }),
        };
    },
    template: `
        <app-frame @action="hacer">
            <ui-form-page :title="titulo" icon="list" :dirty="cambios.isDirty" label="Número" :number="id" :previous="vecinos.anterior ?? null" :next="vecinos.siguiente ?? null" :status="estado" :data="tarjeta" :note="nota" :note-tone="error ? 'danger' : 'warning'" @go="irA">
                <formulario-planilla v-if="guardada" :planilla="planilla" :errores="errores" :editable="isEditable" :guardada="guardada" />
            </ui-form-page>
        </app-frame>`,
});
