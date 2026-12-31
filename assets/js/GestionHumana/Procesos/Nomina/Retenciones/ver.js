/** Gestión Humana > Procesos > Nómina > Retenciones: Ver, y Editar para quien tiene permiso. */
import { alert, can, confirm, mountScreen, page, toast, useToolbar, useUnsavedChanges } from "../../../../stylebook/index.js";
import { useGuardar } from "../../../../Parametrizacion/Nomina/comun/guardar.js";
import { ESTADOS } from "../Preliquidacion/preliquidacion.js";
import { FormularioRetencion } from "./formulario.js";
import { api, reglas, totalRetenido, useRetencion } from "./retencion.js";

const { computed, onMounted, reactive, ref } = Vue;

const { id, titulo } = page.screen;
/** Se pregunta antes de que useToolbar() quite el botón a las que ya no se pueden cambiar. */
const puedeGuardar = can("save");

mountScreen({
    components: { FormularioRetencion },
    setup() {
        const retencion = useRetencion();
        const cambios = reactive(useUnsavedChanges(retencion.escrito));
        const { errores, guardar } = useGuardar(retencion.form, reglas);
        const guardada = ref(null);
        const vecinos = ref({});
        const error = ref("");
        const isAbierta = computed(() => guardada.value?.estado === "S" && !guardada.value.liquidacion);
        const isEditable = computed(() => puedeGuardar && isAbierta.value && guardada.value.actual !== null);
        useToolbar(() => ({ save: isAbierta.value && guardada.value.actual !== null, anular: isAbierta.value, activar: guardada.value?.estado === "N" && !guardada.value.liquidacion }));

        async function cargar() {
            const respuesta = await api.post("datos", { id });
            if (!respuesta.status || !respuesta.retencion) {
                error.value = respuesta.msg ?? "La retención no existe.";
                return;
            }
            guardada.value = respuesta.retencion;
            vecinos.value = respuesta.vecinos;
            const { filas, actual, cambios: nuevos } = guardada.value;
            retencion.abrir(guardada.value, isEditable.value && !nuevos.length ? actual : filas);
            cambios.markSaved();
            // Lo que cambió en la nómina se muestra, y se guarda solo si se oprime Guardar.
            if (isEditable.value && nuevos.length) {
                retencion.abrir(guardada.value, actual);
            }
        }

        async function editar() {
            if (!isEditable.value) {
                return;
            }
            const rechazo = await retencion.calculado();
            if (rechazo) {
                alert({ title: "No se puede guardar todavía", message: rechazo, tone: "warning" });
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
            } else {
                retencion.actualizar();
            }
        }

        /** Recarga lo guardado: con cambios sin guardar, pregunta antes. */
        async function cambiarEstado(activar) {
            if (!await cambios.canDiscard()) {
                return;
            }
            if (!activar && !await confirm({ title: `¿Anular la retención ${id}?`, message: "No se descontará al hacer el pago. Se puede activar después.", tone: "warning", confirmText: "Anular" })) {
                return;
            }
            const respuesta = await api.post("estado", { id, activo: activar ? 1 : 0 });
            if (respuesta.status) {
                await cargar();
                toast.success(respuesta.msg);
            } else {
                alert({ title: activar ? "No se activó" : "No se anuló", message: respuesta.msg, tone: "danger" });
            }
        }

        async function irA(numero) {
            if (await cambios.canDiscard()) {
                cambios.leaveTo(api.urlOf(`ver/${numero}`));
            }
        }

        onMounted(async () => {
            const respuesta = await retencion.cargarOpciones();
            if (respuesta.status) {
                await cargar();
            } else {
                error.value = respuesta.msg;
            }
        });

        const acciones = { save: editar, anular: () => cambiarEstado(false), activar: () => cambiarEstado(true) };

        return {
            retencion, cambios, errores, guardada, vecinos, error, irA, id, titulo, isEditable,
            hacer: (accion) => acciones[accion]?.(),
            estado: computed(() => guardada.value && ESTADOS[guardada.value.estado === "N" ? "anulada" : guardada.value.liquidacion ? "liquidada" : "pendiente"]),
            tarjeta: computed(() => (guardada.value ? [
                { label: "Mes", value: guardada.value.mes.split("-").reverse().join("/") },
                { label: "Fecha", value: guardada.value.fecha, format: "date" },
                { label: "Preliquidación", value: guardada.value.preliquidacion },
                ...(guardada.value.liquidacion ? [{ label: "Liquidación", value: guardada.value.liquidacion }] : []),
                { label: "Total a retener", value: totalRetenido(retencion.form.filas), format: "money" },
            ] : [])),
            nota: computed(() => {
                if (error.value || !guardada.value) {
                    return error.value;
                }
                if (guardada.value.estado === "N") {
                    return "Está anulada: se ve como se guardó y no se descuenta. Para cambiarla, actívela.";
                }
                if (guardada.value.liquidacion) {
                    return `Ya se descontó en la liquidación ${guardada.value.liquidacion}: se ve como se guardó y no se puede cambiar.`;
                }
                return puedeGuardar ? "Se puede cambiar hasta que se haga el pago." : "Solo consulta: no tiene permiso para editar.";
            }),
        };
    },
    template: `
        <app-frame @action="hacer">
            <ui-form-page :title="titulo" icon="receipt" :dirty="cambios.isDirty" label="Número" :number="id" :previous="vecinos.anterior ?? null" :next="vecinos.siguiente ?? null" :status="estado" :data="tarjeta" :note="nota" :note-tone="error ? 'danger' : 'warning'" @go="irA">
                <template v-if="guardada">
                    <ui-alert v-if="guardada.cambios.length" tone="warning" :title="isEditable ? 'Cambió la nómina después de guardarla. Revise y oprima Guardar para actualizarla' : 'Cambió la nómina después de guardarla y todavía no se ha actualizado'">
                        <div v-for="cambio in guardada.cambios" :key="cambio">{{ cambio }}</div>
                    </ui-alert>
                    <ui-alert v-if="guardada.sinCalcular" tone="danger" title="Se ve como se guardó: hoy no se puede calcular">{{ guardada.sinCalcular }}</ui-alert>
                    <formulario-retencion :retencion="retencion" :errores="errores" :editable="isEditable" :guardada="guardada" />
                </template>
            </ui-form-page>
        </app-frame>`,
});
