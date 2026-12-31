/** Gestión Humana > Procesos > Nómina > Descuentos: Crear (docs/es/gestion-humana/descuentos.md). */
import { alert, mountScreen, page, useUnsavedChanges } from "../../../../stylebook/index.js";
import { useGuardar } from "../../../../Parametrizacion/Nomina/comun/guardar.js";
import { api, reglas, useDescuento } from "./descuento.js";
import { PanelCuotas, PanelDescuento } from "./formulario.js";

const { onMounted, reactive } = Vue;

mountScreen({
    components: { PanelCuotas, PanelDescuento },
    setup() {
        const descuento = useDescuento();
        const cambios = reactive(useUnsavedChanges(() => descuento.form));
        const { errores, guardar } = useGuardar(descuento.form, reglas);
        cambios.markSaved();

        onMounted(async () => {
            const respuesta = await descuento.cargarOpciones();
            if (!respuesta.status) {
                alert({ title: respuesta.msg, tone: "danger" });
            }
        });

        return {
            descuento, cambios, errores, titulo: page.screen.titulo,
            async crear() {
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
            <ui-form-page :title="titulo" icon="receipt" :dirty="cambios.isDirty" note="El valor se reparte en cuotas iguales, una cada mes. Puede cambiar el mes, el valor y de qué pago se descuenta cada una; la última completa el valor.">
                <panel-descuento :descuento="descuento" :errores="errores" editable nuevo />
                <panel-cuotas :descuento="descuento" :errores="errores" editable nuevo />
            </ui-form-page>
        </app-frame>`,
});
