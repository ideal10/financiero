/** Gestión Humana > Procesos > Nómina > Preliquidación: Crear. */
import { alert, mountScreen, page, useUnsavedChanges } from "../../../../stylebook/index.js";
import { useGuardar } from "../../../../Parametrizacion/Nomina/comun/guardar.js";
import { FormularioPreliquidacion } from "./formulario.js";
import { api, reglas, usePreliquidacion } from "./preliquidacion.js";

const { computed, onMounted, reactive } = Vue;

mountScreen({
    components: { FormularioPreliquidacion },
    setup() {
        const preliquidacion = usePreliquidacion();
        const cambios = reactive(useUnsavedChanges(preliquidacion.escrito));
        const { errores, guardar } = useGuardar(preliquidacion.form, reglas);
        cambios.markSaved();

        onMounted(async () => {
            preliquidacion.leerContratos();
            const respuesta = await preliquidacion.cargarOpciones();
            if (!respuesta.status) {
                alert({ title: respuesta.msg, tone: "danger" });
            }
        });

        return {
            preliquidacion, cambios, titulo: page.screen.titulo,
            errores: computed(() => ({ ...errores.value, ...(preliquidacion.rechazo?.campo === "mes" ? { mes: preliquidacion.rechazo.msg } : {}) })),
            async crear() {
                const rechazo = await preliquidacion.calculado();
                if (rechazo) {
                    alert({ title: "No se puede guardar todavía", message: rechazo.msg, tone: "warning" });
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
            <ui-form-page :title="titulo" icon="calculator" :dirty="cambios.isDirty" note="Escoja el mes y agregue los pagos. El sistema propone los días y los valores según los contratos y las novedades.">
                <formulario-preliquidacion :preliquidacion="preliquidacion" :errores="errores" editable />
            </ui-form-page>
        </app-frame>`,
});
