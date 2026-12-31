/** Gestión Humana > Procesos > Nómina > Pago de empleados: Ver, y Editar para quien tiene permiso. */
import { alert, can, confirm, mountScreen, openDocument, page, toast, useToolbar, useUnsavedChanges } from "../../../../stylebook/index.js";
import { useGuardar } from "../../../../Parametrizacion/Nomina/comun/guardar.js";
import { FormularioPago } from "./formulario.js";
import { ESTADOS, api, reglas, usePago } from "./pago.js";

const { computed, onMounted, reactive, ref } = Vue;

const { id, titulo } = page.screen;
/** Se pregunta antes de que useToolbar() quite el botón a los que ya no se pueden cambiar. */
const puedeGuardar = can("save");

mountScreen({
    components: { FormularioPago },
    setup() {
        const pago = usePago();
        const cambios = reactive(useUnsavedChanges(pago.escrito));
        const { errores, guardar } = useGuardar(pago.form, reglas);
        const guardado = ref(null);
        const vecinos = ref({});
        const error = ref("");
        const isAbierto = computed(() => guardado.value?.estado === "solicitar" && !guardado.value.planilla);
        const isEditable = computed(() => puedeGuardar && isAbierto.value);
        useToolbar(() => ({ save: isAbierto.value, anular: isAbierto.value }));

        async function cargar() {
            const respuesta = await api.post("datos", { id });
            if (!respuesta.status || !respuesta.pago) {
                error.value = respuesta.msg ?? "La liquidación no existe.";
                return;
            }
            guardado.value = respuesta.pago;
            vecinos.value = respuesta.vecinos;
            pago.abrir(respuesta.pago);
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
            if (!await confirm({ title: `¿Anular la liquidación ${id}?`, message: "La preliquidación, la retención y los descuentos quedan libres para pagarlos otra vez. No se puede volver a activar.", tone: "warning", confirmText: "Anular" })) {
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
            const respuesta = await pago.cargarOpciones();
            if (respuesta.status) {
                await cargar();
            } else {
                error.value = respuesta.msg;
            }
        });

        const acciones = { save: editar, anular, pdf: () => openDocument(api.urlOf("pdf"), { id }), excel: () => openDocument(api.urlOf("detalle"), { id }) };

        return {
            pago, cambios, errores, guardado, vecinos, error, irA, id, titulo, isEditable,
            hacer: (accion) => acciones[accion]?.(),
            estado: computed(() => guardado.value && ESTADOS[guardado.value.estado]),
            tarjeta: computed(() => (guardado.value ? [
                { label: "Mes", value: guardado.value.mes.split("-").reverse().join("/") },
                { label: "Fecha", value: guardado.value.fecha, format: "date" },
                { label: "Personas", value: pago.personas.length },
                { label: "Neto a pagar", value: pago.totales.neto, format: "money" },
            ] : [])),
            nota: computed(() => {
                if (error.value || !guardado.value) {
                    return error.value;
                }
                const { estado, planilla, solicitud } = guardado.value;
                if (estado === "anulado") {
                    return "Está anulado: se ve como se guardó y no se paga.";
                }
                if (estado === "aprobado") {
                    return "Está aprobado y en contabilidad: no se puede cambiar.";
                }
                if (solicitud) {
                    return `Está en la solicitud de CDP ${solicitud}: no se puede cambiar.`;
                }
                if (planilla) {
                    return `Está en la planilla ${planilla}: no se puede cambiar.`;
                }
                return puedeGuardar ? "Se pueden corregir los aportes hasta que tenga planilla o solicitud de CDP." : "Solo consulta: no tiene permiso para editar.";
            }),
        };
    },
    template: `
        <app-frame @action="hacer">
            <ui-form-page :title="titulo" icon="money" :dirty="cambios.isDirty" label="Número" :number="id" :previous="vecinos.anterior ?? null" :next="vecinos.siguiente ?? null" :status="estado" :data="tarjeta" :note="nota" :note-tone="error ? 'danger' : 'warning'" @go="irA">
                <formulario-pago v-if="guardado" :pago="pago" :errores="errores" :editable="isEditable" :guardado="guardado" />
            </ui-form-page>
        </app-frame>`,
});
