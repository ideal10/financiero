/** Gestión Humana > Procesos > Nómina > Pago de empleados: Crear. */
import { alert, mountScreen, page, useUnsavedChanges } from "../../../../stylebook/index.js";
import { useGuardar } from "../../../../Parametrizacion/Nomina/comun/guardar.js";
import { FormularioPago } from "./formulario.js";
import { api, reglas, usePago } from "./pago.js";

const { onMounted, reactive } = Vue;

mountScreen({
    components: { FormularioPago },
    setup() {
        const pago = usePago();
        const cambios = reactive(useUnsavedChanges(pago.escrito));
        const { errores, guardar } = useGuardar(pago.form, reglas);
        pago.alEscoger();
        cambios.markSaved();

        onMounted(async () => {
            const respuesta = await pago.cargarOpciones();
            if (!respuesta.status) {
                alert({ title: respuesta.msg, tone: "danger" });
            }
        });

        return {
            pago, cambios, errores, titulo: page.screen.titulo,
            async crear() {
                if (pago.isCalculando || pago.rechazo) {
                    alert({ title: "No se puede guardar todavía", message: pago.rechazo || "Espere a que termine el cálculo.", tone: "warning" });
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
            <ui-form-page :title="titulo" icon="money" :dirty="cambios.isDirty" note="Escoja la preliquidación. El sistema calcula los aportes, los descuentos y lo que recibe cada persona.">
                <formulario-pago :pago="pago" :errores="errores" editable />
            </ui-form-page>
        </app-frame>`,
});
