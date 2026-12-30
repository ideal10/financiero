/** Gestión Humana > Procesos > Contratos laborales: Crear, por pasos (docs/es/gestion-humana/contratos.md). */
import { alert, confirm, mountScreen, useSteps, useUnsavedChanges } from "../../../../stylebook/index.js";
import { api, parteDe, requisitos, useContrato } from "./contrato.js";
import { PanelCargo } from "./formulario/cargo.js";
import { PanelDocumento } from "./formulario/documento.js";
import { PanelPago } from "./formulario/pago.js";
import { PanelPresupuesto } from "./formulario/presupuesto.js";
import { PanelSeguridad } from "./formulario/seguridad.js";

const { computed, onMounted, reactive, ref, watch } = Vue;

const PASOS = [
    { key: "cargo", label: "Cargo y persona", nota: "Quién y en qué cargo", ayuda: "Escoja el cargo: se propone a la persona que lo ocupa, y puede cambiarla." },
    { key: "pago", label: "Vinculación y pago", nota: "Desde cuándo y cómo se paga", ayuda: "El tipo de vinculación dice qué prestaciones tiene. La cuenta sale de las que la persona tiene en Terceros." },
    { key: "presupuesto", label: "Presupuesto", nota: "De dónde sale", ayuda: "La forma de pago se propone con la misma unidad, sección y centro de costo al 100 %." },
    { key: "seguridad", label: "Seguridad social", nota: "EPS, ARL, pensión y cesantías", ayuda: "Los porcentajes salen de los parámetros de nómina y se pueden cambiar." },
    { key: "documento", label: "Documento", nota: "Horario, obligaciones y cláusulas", ayuda: "Lo que dirá el contrato de trabajo. Viene escrito: cambie lo que haga falta." },
    { key: "revisar", label: "Revisar y guardar", nota: "Resumen del contrato", ayuda: "Revise antes de guardar. Para corregir, haga clic en el paso. Después de guardar, la persona y el cargo no se cambian." },
];
const SIN_DOCUMENTO = PASOS.filter(({ key }) => key !== "documento");

mountScreen({
    components: { PanelCargo, PanelDocumento, PanelPago, PanelPresupuesto, PanelSeguridad },
    setup() {
        const contrato = useContrato();
        const cambios = reactive(useUnsavedChanges(() => ({ ...contrato.form, pdf: contrato.form.pdf?.name })));
        const isListo = ref(false);
        const isGuardando = ref(false);
        /** El campo que el servidor no aceptó, hasta que se intente otra vez. */
        const rechazado = ref({});

        const porPasos = (definicion) => reactive(useSteps(
            definicion,
            () => requisitos(contrato, true).map((requisito) => ({ ...requisito, step: definicion.findIndex(({ key }) => key === requisito.parte) })),
            () => definicion.map(({ key, nota }) => ({ cargo: contrato.form.tercero?.name, pago: contrato.vinculacion?.codigo && contrato.vinculacion.nombre })[key] || nota),
        ));
        const rutas = { con: porPasos(PASOS), sin: porPasos(SIN_DOCUMENTO) };
        const pasos = computed(() => (contrato.tieneContrato ? rutas.con : rutas.sin));
        const actual = computed(() => pasos.value.steps[pasos.value.current].key);
        // Con y sin documento, los pasos hasta la vinculación son los mismos.
        watch(() => contrato.tieneContrato, (tiene) => rutas[tiene ? "con" : "sin"].goTo(rutas[tiene ? "sin" : "con"].current));
        watch(actual, () => { rechazado.value = {}; });

        onMounted(async () => {
            const respuesta = await contrato.cargarOpciones();
            if (!respuesta.status) {
                alert({ title: respuesta.msg, tone: "danger" });
                return;
            }
            contrato.proponer();
            cambios.markSaved();
            isListo.value = true;
        });

        async function guardar() {
            if (!isListo.value || isGuardando.value) {
                return;
            }
            if (!pasos.value.isLast) {
                pasos.value.goToLast();
                return;
            }
            if (pasos.value.showMissing() || !await confirm({ title: "¿Crear el contrato?", message: `${contrato.form.tercero.name}, ${contrato.form.cargo.name}.`, confirmText: "Crear" })) {
                return;
            }
            isGuardando.value = true;
            const respuesta = await api.post("guardar", contrato.paraServidor(0));
            isGuardando.value = false;
            if (!respuesta.status) {
                await alert({ title: "No se guardó", message: respuesta.msg, tone: "danger" });
                if (respuesta.campo) {
                    pasos.value.goTo(pasos.value.steps.findIndex(({ key }) => key === parteDe(respuesta.campo)));
                    Vue.nextTick(() => { rechazado.value = { [respuesta.campo]: respuesta.msg }; });
                }
                return;
            }
            await alert({ title: respuesta.msg, tone: "success" });
            cambios.leaveTo(api.urlOf(`ver/${respuesta.id}`));
        }

        return { contrato, cambios, isListo, isGuardando, rechazado, pasos, actual, guardar, titulo: document.title.split(" · ")[0], nota: computed(() => pasos.value.steps[pasos.value.current].ayuda) };
    },
    template: `
        <app-frame @action="guardar">
            <ui-form-page :title="titulo" icon="contract" :dirty="cambios.isDirty" :note="nota">
                <ui-skeleton v-if="!isListo" />
                <ui-step-form v-else cards :steps="pasos.steps" :current="pasos.current" :missing="pasos.missing" :saving="isGuardando" save-text="Crear contrato" @go="pasos.goTo" @save="guardar">
                    <panel-cargo v-if="actual === 'cargo'" :contrato="contrato" :errores="rechazado" editable />
                    <panel-pago v-else-if="actual === 'pago'" :contrato="contrato" :errores="rechazado" editable />
                    <panel-presupuesto v-else-if="actual === 'presupuesto'" :contrato="contrato" :errores="rechazado" editable />
                    <panel-seguridad v-else-if="actual === 'seguridad'" :contrato="contrato" :errores="rechazado" editable />
                    <panel-documento v-else-if="actual === 'documento'" :contrato="contrato" :errores="rechazado" editable />
                    <template v-else>
                        <panel-cargo :contrato="contrato" />
                        <panel-pago :contrato="contrato" />
                        <panel-presupuesto :contrato="contrato" />
                        <panel-seguridad :contrato="contrato" />
                        <panel-documento v-if="contrato.tieneContrato" :contrato="contrato" />
                    </template>
                </ui-step-form>
            </ui-form-page>
        </app-frame>`,
});
