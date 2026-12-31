/** Gestión Humana > Procesos > Nómina > Descuentos: Ver, y Editar para quien tiene permiso (docs/es/gestion-humana/descuentos.md). */
import { alert, can, confirm, mountScreen, page, toast, useToolbar, useUnsavedChanges } from "../../../../stylebook/index.js";
import { useGuardar } from "../../../../Parametrizacion/Nomina/comun/guardar.js";
import { ESTADOS, api, reglas, useDescuento } from "./descuento.js";
import { PanelCuotas, PanelDescuento } from "./formulario.js";

const { computed, onMounted, reactive, ref } = Vue;

const { id, titulo } = page.screen;
const isEditable = can("save");

mountScreen({
    components: { PanelCuotas, PanelDescuento },
    setup() {
        const descuento = useDescuento();
        const cambios = reactive(useUnsavedChanges(() => descuento.form));
        const { errores, guardar } = useGuardar(descuento.form, reglas);
        const guardado = ref(null);
        const vecinos = ref({});
        const error = ref("");
        useToolbar(() => ({ inactivar: guardado.value?.estado === "S", activar: Boolean(guardado.value?.activable) }));

        async function cargar() {
            const respuesta = await api.post("datos", { id });
            if (!respuesta.status) {
                error.value = respuesta.msg;
                return;
            }
            guardado.value = respuesta.descuento;
            vecinos.value = respuesta.vecinos;
            descuento.abrir(respuesta.descuento);
            cambios.markSaved();
        }

        async function editar() {
            if (!guardado.value) {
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
            if (!activar && !await confirm({ title: "¿Inactivar el descuento?", message: "No se descontará en las próximas nóminas. Se puede activar después.", tone: "warning", confirmText: "Inactivar el descuento" })) {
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
            const respuesta = await descuento.cargarOpciones();
            if (respuesta.status) {
                await cargar();
            } else {
                error.value = respuesta.msg;
            }
        });

        const quedan = computed(() => guardado.value?.cuotas.some(({ estado }) => estado === "pendiente") ?? false);

        return {
            descuento, cambios, errores, guardado, vecinos, error, irA, id, titulo, isEditable,
            hacer: (accion) => (accion === "save" ? editar() : cambiarEstado(accion === "activar")),
            estado: computed(() => ESTADOS[guardado.value?.estado] ?? null),
            tarjeta: computed(() => (guardado.value ? [
                { label: "Persona", value: guardado.value.contrato.name, secondary: guardado.value.contrato.documento },
                { label: "Contrato", value: guardado.value.contrato.code },
                ...(guardado.value.retiro ? [{ label: "Retiro", value: guardado.value.retiro, format: "date" }] : []),
                { label: "Cuotas pagadas", value: `${guardado.value.cuotas.filter(({ estado }) => estado === "pagada").length} de ${guardado.value.cuotas.length}` },
            ] : [])),
            nota: computed(() => {
                if (error.value || !guardado.value) {
                    return error.value;
                }
                if (guardado.value.retirado && guardado.value.estado === "S" && quedan.value) {
                    return "La persona ya se retiró y quedan cuotas pendientes. Si no se van a descontar en su último pago, inactive el descuento.";
                }
                if (!isEditable) {
                    return "Solo consulta: no tiene permiso para editar.";
                }
                return quedan.value ? "Puede cambiar la fecha, la descripción y las cuotas pendientes. Las que ya están en una nómina no se cambian." : "Todas las cuotas están en una nómina: solo puede cambiar la fecha y la descripción.";
            }),
        };
    },
    template: `
        <app-frame @action="hacer">
            <ui-form-page :title="titulo" icon="receipt" :dirty="cambios.isDirty" label="Descuento" :number="id" :previous="vecinos.anterior ?? null" :next="vecinos.siguiente ?? null" :status="estado" :data="tarjeta" :note="nota" :note-tone="error ? 'danger' : 'warning'" @go="irA">
                <template v-if="guardado">
                    <panel-descuento :descuento="descuento" :errores="errores" :editable="isEditable" />
                    <panel-cuotas :descuento="descuento" :errores="errores" :editable="isEditable" />
                </template>
            </ui-form-page>
        </app-frame>`,
});
