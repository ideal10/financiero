/** Gestión Humana > Procesos > Nómina > Preliquidación: Ver, y Editar para quien tiene permiso. */
import { alert, can, confirm, mountScreen, page, toast, useToolbar, useUnsavedChanges } from "../../../../stylebook/index.js";
import { useGuardar } from "../../../../Parametrizacion/Nomina/comun/guardar.js";
import { FormularioPreliquidacion } from "./formulario.js";
import { ESTADOS, api, reglas, usePreliquidacion } from "./preliquidacion.js";

const { computed, onMounted, reactive, ref } = Vue;

const { id, titulo } = page.screen;
/** Se pregunta antes de que useToolbar() quite el botón a las que ya no se pueden cambiar. */
const puedeGuardar = can("save");

mountScreen({
    components: { FormularioPreliquidacion },
    setup() {
        const preliquidacion = usePreliquidacion();
        const cambios = reactive(useUnsavedChanges(preliquidacion.escrito));
        const { errores, guardar } = useGuardar(preliquidacion.form, reglas);
        const guardada = ref(null);
        const vecinos = ref({});
        const error = ref("");
        const isAbierta = computed(() => guardada.value?.estado === "S" && !guardada.value.liquidacion);
        const isEditable = computed(() => puedeGuardar && isAbierta.value);
        useToolbar(() => ({ save: isAbierta.value, anular: isAbierta.value && !guardada.value.retencion, activar: guardada.value?.estado === "N", delete: Boolean(guardada.value) && !guardada.value.liquidacion && !guardada.value.retencion }));

        async function cargar() {
            const respuesta = await api.post("datos", { id });
            if (!respuesta.status || !respuesta.preliquidacion) {
                error.value = respuesta.msg ?? "La preliquidación no existe.";
                return;
            }
            guardada.value = respuesta.preliquidacion;
            vecinos.value = respuesta.vecinos;
            const { actual, cambios: nuevos } = guardada.value;
            preliquidacion.abrir(guardada.value, isEditable.value && actual && !nuevos.length ? actual : guardada.value);
            cambios.markSaved();
            // Lo que cambió en los contratos o en las novedades se muestra, y se guarda solo si se oprime Guardar.
            if (isEditable.value && nuevos.length) {
                preliquidacion.abrir(guardada.value, actual);
            }
        }

        async function editar() {
            if (!isEditable.value) {
                return;
            }
            const rechazo = await preliquidacion.calculado();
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
            if (!activar && !await confirm({ title: `¿Anular la preliquidación ${id}?`, message: "No se podrá liquidar. Se puede activar después.", tone: "warning", confirmText: "Anular" })) {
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

        async function eliminar() {
            if (!await confirm({ title: `¿Eliminar la preliquidación ${id}?`, message: "Se borra con todos sus pagos y no se puede recuperar. Las demás conservan su número.", tone: "danger", confirmText: "Eliminar" })) {
                return;
            }
            const respuesta = await api.post("eliminar", { id });
            if (respuesta.status) {
                await alert({ title: respuesta.msg, tone: "success" });
                cambios.leaveTo(api.urlOf("buscar"));
            } else {
                alert({ title: "No se eliminó", message: respuesta.msg, tone: "danger" });
            }
        }

        async function irA(numero) {
            if (await cambios.canDiscard()) {
                cambios.leaveTo(api.urlOf(`ver/${numero}`));
            }
        }

        onMounted(async () => {
            const respuesta = await preliquidacion.cargarOpciones();
            if (respuesta.status) {
                await cargar();
            } else {
                error.value = respuesta.msg;
            }
        });

        const acciones = { save: editar, anular: () => cambiarEstado(false), activar: () => cambiarEstado(true), delete: eliminar };

        return {
            preliquidacion, cambios, guardada, vecinos, error, irA, id, titulo, isEditable,
            hacer: (accion) => acciones[accion]?.(),
            errores: computed(() => ({ ...errores.value, ...(preliquidacion.rechazo?.campo === "mes" ? { mes: preliquidacion.rechazo.msg } : {}) })),
            estado: computed(() => guardada.value && ESTADOS[guardada.value.estado === "N" ? "anulada" : guardada.value.liquidacion ? "liquidada" : "pendiente"]),
            tarjeta: computed(() => (guardada.value ? [
                { label: "Mes", value: guardada.value.mes.split("-").reverse().join("/") },
                { label: "Fecha", value: guardada.value.fecha, format: "date" },
                ...(guardada.value.liquidacion ? [{ label: "Liquidación", value: guardada.value.liquidacion }] : []),
                ...(guardada.value.retencion ? [{ label: "Retención", value: guardada.value.retencion }] : []),
                { label: "Total", value: preliquidacion.total, format: "money" },
            ] : [])),
            nota: computed(() => {
                if (error.value || !guardada.value) {
                    return error.value;
                }
                if (guardada.value.estado === "N") {
                    return "Está anulada: se ve como se guardó. Para cambiarla, actívela.";
                }
                if (guardada.value.liquidacion) {
                    return `Ya está en la liquidación ${guardada.value.liquidacion}: se ve como se guardó y no se puede cambiar.`;
                }
                return puedeGuardar ? "Se puede cambiar hasta que se liquide." : "Solo consulta: no tiene permiso para editar.";
            }),
        };
    },
    template: `
        <app-frame @action="hacer">
            <ui-form-page :title="titulo" icon="calculator" :dirty="cambios.isDirty" label="Número" :number="id" :previous="vecinos.anterior ?? null" :next="vecinos.siguiente ?? null" :status="estado" :data="tarjeta" :note="nota" :note-tone="error ? 'danger' : 'warning'" @go="irA">
                <template v-if="guardada">
                    <ui-alert v-if="guardada.cambios.length" tone="warning" :title="isEditable ? 'Cambió algo después de guardarla. Revise y oprima Guardar para actualizarla' : 'Cambió algo después de guardarla y todavía no se ha actualizado'">
                        <div v-for="cambio in guardada.cambios" :key="cambio">{{ cambio }}</div>
                    </ui-alert>
                    <ui-alert v-if="guardada.sinCalcular" tone="danger" title="Se ve como se guardó: hoy no se puede calcular">{{ guardada.sinCalcular }}</ui-alert>
                    <ui-alert v-if="isEditable && guardada.retencion" tone="warning">Ya tiene la retención {{ guardada.retencion }}. Si cambia los pagos, revise también esa retención.</ui-alert>
                    <formulario-preliquidacion :preliquidacion="preliquidacion" :errores="errores" :editable="isEditable" />
                </template>
            </ui-form-page>
        </app-frame>`,
});
