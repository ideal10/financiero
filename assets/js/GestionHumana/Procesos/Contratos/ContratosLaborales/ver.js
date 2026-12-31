/**
 * Gestión Humana > Procesos > Contratos laborales: Ver, y Editar para quien tiene permiso
 * (docs/es/gestion-humana/contratos.md). Con #certificado abre en esa pestaña: así llega el
 * botón Certificado de Buscar. Con #historial vuelve después de guardar una novedad.
 */
import { alert, can, confirm, mountScreen, page, toast, useToolbar, useUnsavedChanges } from "../../../../stylebook/index.js";
import { api, parteDe, requisitos, useContrato } from "./contrato.js";
import { PanelCargo } from "./formulario/cargo.js";
import { PanelCertificado } from "./formulario/certificado.js";
import { PanelDocumento } from "./formulario/documento.js";
import { PanelPago } from "./formulario/pago.js";
import { PanelPresupuesto } from "./formulario/presupuesto.js";
import { PanelSeguridad } from "./formulario/seguridad.js";
import { VentanaCargo } from "./novedades/cargo.js";
import { PanelHistorial } from "./novedades/historial.js";
import { VentanaRenovar } from "./novedades/renovar.js";
import { VentanaRetirar } from "./novedades/retirar.js";

const { computed, onMounted, reactive, ref } = Vue;

const ESTADOS = { ACTIVO: ["Activo", "success"], RENOVADO: ["Renovado", "info"], TERMINADO: ["Terminado", "danger"] };
const { id, titulo, terminado } = page.screen;
const isEditable = can("save");
/** En qué pestaña está cada parte. */
const pestanaDe = (parte) => (["cargo", "pago"].includes(parte) ? "general" : parte);

mountScreen({
    components: { PanelCargo, PanelCertificado, PanelDocumento, PanelHistorial, PanelPago, PanelPresupuesto, PanelSeguridad, VentanaCargo, VentanaRenovar, VentanaRetirar },
    setup() {
        const contrato = useContrato();
        const cambios = reactive(useUnsavedChanges(() => ({ ...contrato.form, pdf: contrato.form.pdf?.name })));
        const guardado = ref(null);
        const vecinos = ref({});
        const error = ref("");
        const isRevisado = ref(false);
        const isGuardando = ref(false);
        const rechazado = ref({});
        const pestana = ref(["#certificado", "#historial"].includes(window.location.hash) ? window.location.hash.slice(1) : "general");
        /** La ventana abierta: el nombre de su botón. */
        const ventana = ref("");
        useToolbar(() => ({ pdf: Boolean(guardado.value?.imprimible) }));

        const faltan = computed(() => requisitos(contrato, false).filter(({ isReady }) => !isReady));
        const errores = computed(() => ({ ...(isRevisado.value ? Object.fromEntries(faltan.value.map(({ campo, name }) => [campo, `Falta ${name}.`])) : {}), ...rechazado.value }));
        const conError = computed(() => new Set(Object.keys(errores.value).map((campo) => pestanaDe(parteDe(campo)))));

        async function cargar() {
            const respuesta = await api.post("datos", { id });
            if (!respuesta.status) {
                error.value = respuesta.msg;
                return;
            }
            guardado.value = respuesta.contrato;
            vecinos.value = respuesta.vecinos;
            contrato.abrir(respuesta.contrato);
            cambios.markSaved();
            isRevisado.value = false;
            rechazado.value = {};
        }

        async function guardar() {
            if (!guardado.value || isGuardando.value) {
                return;
            }
            if (!cambios.isDirty) {
                toast.info("No hay cambios para guardar.");
                return;
            }
            isRevisado.value = true;
            rechazado.value = {};
            if (faltan.value.length) {
                pestana.value = pestanaDe(faltan.value[0].parte);
                alert({ title: "No se puede guardar todavía", message: `Falta: ${faltan.value.map(({ name }) => name).join(", ")}.`, tone: "warning" });
                return;
            }
            isGuardando.value = true;
            const respuesta = await api.post("guardar", contrato.paraServidor(id));
            isGuardando.value = false;
            if (respuesta.status) {
                await cargar();
                toast.success(respuesta.msg);
                return;
            }
            if (respuesta.campo) {
                rechazado.value = { [respuesta.campo]: respuesta.msg };
                pestana.value = pestanaDe(parteDe(respuesta.campo));
            }
            alert({ title: "No se guardó", message: respuesta.msg, tone: "danger" });
        }

        async function imprimir() {
            if (!cambios.isDirty || await confirm({ title: "Hay cambios sin guardar", message: "El PDF muestra lo guardado. Guarde primero si quiere ver los cambios.", confirmText: "Ver lo guardado" })) {
                window.open(api.urlOf(`pdf/${id}`), "_blank");
            }
        }

        async function abrirVentana(accion) {
            if (!guardado.value) {
                return;
            }
            if (cambios.isDirty) {
                await alert({ title: "Hay cambios sin guardar", message: "Guárdelos primero, o recargue la página para descartarlos.", tone: "warning" });
            } else if (accion === "renovar" && !guardado.value.form.tipo_vinculacion) {
                pestana.value = "general";
                await alert({ title: "Falta el tipo de vinculación", message: "Escójalo en General y guarde: de él depende cómo se renueva.", tone: "warning" });
            } else {
                ventana.value = accion;
            }
        }

        /** Cambian los botones y lo que se puede editar: se abre de nuevo, en Historial. */
        async function recargar(mensaje) {
            ventana.value = "";
            await alert({ title: mensaje, tone: "success" });
            window.location.hash = "historial";
            window.location.reload();
        }

        async function irA(numero) {
            if (await cambios.canDiscard()) {
                cambios.leaveTo(api.urlOf(`ver/${numero}`));
            }
        }

        onMounted(async () => {
            const respuesta = await contrato.cargarOpciones();
            if (respuesta.status) {
                await cargar();
            } else {
                error.value = respuesta.msg;
            }
        });

        return {
            contrato, cambios, guardado, vecinos, error, errores, pestana, irA, id, titulo, isEditable,
            ventana, recargar,
            hacer: (accion) => ({ save: guardar, pdf: imprimir }[accion] ?? (() => abrirVentana(accion)))(),
            pestanas: computed(() => [
                { key: "general", label: "General", icon: "user" },
                { key: "presupuesto", label: "Presupuesto", icon: "money" },
                { key: "seguridad", label: "Seguridad social", icon: "shield" },
                ...(contrato.tieneContrato ? [{ key: "documento", label: "Documento", icon: "document" }] : []),
                { key: "historial", label: "Historial", icon: "history" },
                { key: "certificado", label: "Certificado laboral", icon: "badge" },
            ].map((tab) => ({ ...tab, error: conError.value.has(tab.key) }))),
            estado: computed(() => {
                const [label, tone] = ESTADOS[guardado.value?.estado] ?? [];
                return label ? { label, tone } : null;
            }),
            tarjeta: computed(() => (guardado.value ? [
                { label: "Persona", value: guardado.value.form.tercero?.name, secondary: guardado.value.form.tercero?.code },
                { label: "Cargo", value: guardado.value.cargo.name },
                { label: "Vinculación", value: guardado.value.vinculacion },
                { label: "Ingreso", value: guardado.value.ingreso, format: "date" },
                ...(guardado.value.retiro ? [{ label: "Retiro", value: guardado.value.retiro, format: "date" }] : []),
            ] : [])),
            nota: computed(() => error.value || (isEditable
                ? "Puede corregir todo, menos la persona. El cargo se cambia con su botón. Lo que cambie vale para las próximas nóminas."
                : terminado ? `Está terminado: solo se consulta.${contrato.form.tipo_vinculacion || !guardado.value ? "" : " El tipo de vinculación se completa desde Buscar."} Para volver a contratar a la persona, cree otro contrato.` : "Solo consulta: no tiene permiso para editar.")),
        };
    },
    template: `
        <app-frame @action="hacer">
            <ui-form-page :title="titulo" icon="contract" :dirty="cambios.isDirty" label="Contrato" :number="id" :previous="vecinos.anterior ?? null" :next="vecinos.siguiente ?? null" :status="estado" :data="tarjeta" :note="nota" :note-tone="error ? 'danger' : 'warning'" @go="irA">
                <ui-tabs v-if="guardado" v-model="pestana" label="Partes del contrato" :tabs="pestanas" lazy>
                    <template #panel-general>
                        <panel-cargo :contrato="contrato" />
                        <panel-pago :contrato="contrato" :errores="errores" :editable="isEditable" :renovado="guardado.renovado" />
                    </template>
                    <template #panel-presupuesto><panel-presupuesto :contrato="contrato" :errores="errores" :editable="isEditable" /></template>
                    <template #panel-seguridad><panel-seguridad :contrato="contrato" :errores="errores" :editable="isEditable" /></template>
                    <template #panel-documento><panel-documento :contrato="contrato" :errores="errores" :editable="isEditable" :anexo="guardado.anexo" /></template>
                    <template #panel-historial><panel-historial :guardado="guardado" @guardada="recargar" /></template>
                    <template #panel-certificado><panel-certificado :numero="id" /></template>
                </ui-tabs>
            </ui-form-page>
            <template v-if="guardado && isEditable">
                <ventana-cargo :model-value="ventana === 'cambiar-cargo'" :guardado="guardado" @update:model-value="ventana = ''" @guardada="recargar" />
                <ventana-renovar :model-value="ventana === 'renovar'" :guardado="guardado" :opciones="contrato.opciones" @update:model-value="ventana = ''" @guardada="recargar" />
                <ventana-retirar :model-value="ventana === 'retirar'" :guardado="guardado" @update:model-value="ventana = ''" @guardada="recargar" />
            </template>
        </app-frame>`,
});
