/** Gestión Humana > Procesos > Nómina > Planilla: Crear. */
import { alert, mountScreen, page, useUnsavedChanges } from "../../../../stylebook/index.js";
import { useGuardar } from "../../../../Parametrizacion/Nomina/comun/guardar.js";
import { FormularioPlanilla } from "./formulario.js";
import { api, reglas, usePlanilla } from "./planilla.js";

const { onMounted, reactive } = Vue;

mountScreen({
    components: { FormularioPlanilla },
    setup() {
        const planilla = usePlanilla();
        const cambios = reactive(useUnsavedChanges(planilla.escrito));
        const { errores, guardar } = useGuardar(planilla.form, reglas);
        planilla.alEscoger();
        cambios.markSaved();

        onMounted(async () => {
            const respuesta = await planilla.cargarOpciones();
            if (!respuesta.status) {
                alert({ title: respuesta.msg, tone: "danger" });
            }
        });

        return {
            planilla, cambios, errores, titulo: page.screen.titulo,
            async crear() {
                if (planilla.isCalculando || planilla.rechazo) {
                    alert({ title: "No se puede guardar todavía", message: planilla.rechazo || "Espere a que termine el cálculo.", tone: "warning" });
                    return;
                }
                const respuesta = await guardar(0);
                if (respuesta) {
                    await alert({ title: respuesta.msg, tone: "success" });
                    cambios.leaveTo(api.urlOf(`ver/${respuesta.id}`));
                }
            },
        };
    },
    template: `
        <app-frame @action="crear">
            <ui-form-page :title="titulo" icon="list" :dirty="cambios.isDirty" note="Escoja los pagos del mes. El sistema calcula los aportes de cada persona: la entidad paga lo que falta después de lo que ya se le descontó.">
                <formulario-planilla :planilla="planilla" :errores="errores" editable />
            </ui-form-page>
        </app-frame>`,
});
