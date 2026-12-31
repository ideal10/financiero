/** Gestión Humana > Procesos > Nómina > Solicitud de CDP: Ver, y Editar para quien tiene permiso. */
import { alert, can, confirm, mountScreen, openDocument, page, toast, useToolbar, useUnsavedChanges } from "../../../../stylebook/index.js";
import { useGuardar } from "../../../../Parametrizacion/Nomina/comun/guardar.js";
import { mesTexto } from "../Preliquidacion/preliquidacion.js";
import { FormularioSolicitud } from "./formulario.js";
import { ESTADOS, api, reglas, useSolicitud } from "./solicitud.js";

const { computed, onMounted, reactive, ref } = Vue;

const { id, titulo } = page.screen;
/** Se pregunta antes de que useToolbar() quite el botón a las que ya no se pueden cambiar. */
const puedeGuardar = can("save");

mountScreen({
    components: { FormularioSolicitud },
    setup() {
        const solicitud = useSolicitud();
        const cambios = reactive(useUnsavedChanges(solicitud.escrito));
        const { errores, guardar } = useGuardar(solicitud.form, reglas);
        const guardada = ref(null);
        const vecinos = ref({});
        const error = ref("");
        const isPendiente = computed(() => guardada.value?.estado === "pendiente");
        const isEditable = computed(() => puedeGuardar && isPendiente.value);
        useToolbar(() => ({ save: isPendiente.value, anular: isPendiente.value }));

        async function cargar() {
            const respuesta = await api.post("datos", { id });
            if (!respuesta.status || !respuesta.solicitud) {
                error.value = respuesta.msg ?? "La solicitud no existe.";
                return;
            }
            guardada.value = respuesta.solicitud;
            vecinos.value = respuesta.vecinos;
            solicitud.abrir(respuesta.solicitud);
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
            if (!await confirm({ title: `¿Anular la solicitud ${id}?`, message: `La liquidación ${guardada.value.liquidacion} queda libre para otra solicitud. No se puede volver a activar.`, tone: "warning", confirmText: "Anular" })) {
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
            const respuesta = await solicitud.cargarOpciones();
            if (respuesta.status) {
                await cargar();
            } else {
                error.value = respuesta.msg;
            }
        });

        const acciones = { save: editar, anular, pdf: () => openDocument(api.urlOf("pdf"), { id }) };

        return {
            solicitud, cambios, errores, guardada, vecinos, error, irA, id, titulo, isEditable,
            hacer: (accion) => acciones[accion]?.(),
            estado: computed(() => guardada.value && ESTADOS[guardada.value.estado]),
            tarjeta: computed(() => (guardada.value ? [
                { label: "Mes de la nómina", value: mesTexto(guardada.value.mes) },
                { label: "Fecha", value: guardada.value.fecha, format: "date" },
                { label: "Liquidación", value: guardada.value.liquidacion },
                { label: "Total", value: guardada.value.total, format: "money" },
            ] : [])),
            nota: computed(() => {
                if (error.value || !guardada.value) {
                    return error.value;
                }
                const { estado, cdp } = guardada.value;
                if (estado === "anulada") {
                    return "Está anulada: se ve como se guardó.";
                }
                if (estado === "cdp") {
                    return `Ya tiene el CDP ${cdp}: no se puede cambiar.`;
                }
                return puedeGuardar ? "Se pueden cambiar la fecha y el objeto hasta que Presupuesto haga el CDP." : "Solo consulta: no tiene permiso para editar.";
            }),
        };
    },
    template: `
        <app-frame @action="hacer">
            <ui-form-page :title="titulo" icon="send" :dirty="cambios.isDirty" label="Número" :number="id" :previous="vecinos.anterior ?? null" :next="vecinos.siguiente ?? null" :status="estado" :data="tarjeta" :note="nota" :note-tone="error ? 'danger' : 'warning'" @go="irA">
                <formulario-solicitud v-if="guardada" :solicitud="solicitud" :errores="errores" :editable="isEditable" :guardada="guardada" />
            </ui-form-page>
        </app-frame>`,
});
