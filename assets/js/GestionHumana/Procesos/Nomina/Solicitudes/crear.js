/** Gestión Humana > Procesos > Nómina > Solicitud de CDP: Crear. */
import { alert, mountScreen, page, useUnsavedChanges } from "../../../../stylebook/index.js";
import { useGuardar } from "../../../../Parametrizacion/Nomina/comun/guardar.js";
import { FormularioSolicitud } from "./formulario.js";
import { api, reglas, useSolicitud } from "./solicitud.js";

const { onMounted, reactive } = Vue;

mountScreen({
    components: { FormularioSolicitud },
    setup() {
        const solicitud = useSolicitud();
        const cambios = reactive(useUnsavedChanges(solicitud.escrito));
        const { errores, guardar } = useGuardar(solicitud.form, reglas);
        solicitud.alEscoger();
        cambios.markSaved();

        onMounted(async () => {
            const respuesta = await solicitud.cargarOpciones();
            if (!respuesta.status) {
                alert({ title: respuesta.msg, tone: "danger" });
            }
        });

        return {
            solicitud, cambios, errores, titulo: page.screen.titulo,
            async crear() {
                const { isCalculando, rechazo, problemas } = solicitud;
                if (isCalculando || rechazo || problemas.length) {
                    alert({ title: "No se puede guardar todavía", message: isCalculando ? "Espere a que termine el cálculo." : rechazo || "Presupuesto no podría hacer el CDP: corrija lo que está señalado.", tone: "warning" });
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
            <ui-form-page :title="titulo" icon="send" :dirty="cambios.isDirty" note="Escoja la liquidación. El sistema calcula cuánto se necesita de cada cuenta para que Presupuesto haga el CDP.">
                <formulario-solicitud :solicitud="solicitud" :errores="errores" editable />
            </ui-form-page>
        </app-frame>`,
});
