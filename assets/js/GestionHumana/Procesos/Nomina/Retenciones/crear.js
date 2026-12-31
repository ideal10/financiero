/** Gestión Humana > Procesos > Nómina > Retenciones: Crear. */
import { alert, mountScreen, page, useUnsavedChanges } from "../../../../stylebook/index.js";
import { useGuardar } from "../../../../Parametrizacion/Nomina/comun/guardar.js";
import { FormularioRetencion } from "./formulario.js";
import { api, reglas, useRetencion } from "./retencion.js";

const { onMounted, reactive } = Vue;

mountScreen({
    components: { FormularioRetencion },
    setup() {
        const retencion = useRetencion();
        const cambios = reactive(useUnsavedChanges(retencion.escrito));
        const { errores, guardar } = useGuardar(retencion.form, reglas);
        cambios.markSaved();

        onMounted(async () => {
            const respuesta = await retencion.cargarOpciones();
            if (!respuesta.status) {
                alert({ title: respuesta.msg, tone: "danger" });
            }
        });

        return {
            retencion, cambios, errores, titulo: page.screen.titulo,
            async crear() {
                const rechazo = await retencion.calculado();
                if (rechazo) {
                    alert({ title: "No se puede guardar todavía", message: rechazo, tone: "warning" });
                    return;
                }
                const respuesta = await guardar(0);
                if (respuesta) {
                    await alert({ title: respuesta.msg, tone: "success" });
                    cambios.leaveTo(api.urlOf(`ver/${respuesta.id}`));
                } else {
                    retencion.actualizar();
                }
            },
        };
    },
    template: `
        <app-frame @action="crear">
            <ui-form-page :title="titulo" icon="receipt" :dirty="cambios.isDirty" note="Escoja la preliquidación. El sistema calcula la retención de cada persona, y se descuenta al hacer el pago.">
                <formulario-retencion :retencion="retencion" :errores="errores" editable />
            </ui-form-page>
        </app-frame>`,
});
