/** Gestión Humana > Procesos > Nómina > Vacaciones e Incapacidades: Crear. */
import { alert, mountScreen, page, useUnsavedChanges } from "../../../../stylebook/index.js";
import { useGuardar } from "../../../../Parametrizacion/Nomina/comun/guardar.js";
import { PanelMeses, PanelNovedad } from "./formulario.js";
import { CLASE, api, reglas, useNovedad } from "./novedad.js";

const { computed, onMounted, reactive } = Vue;

mountScreen({
    components: { PanelMeses, PanelNovedad },
    setup() {
        const novedad = useNovedad();
        const cambios = reactive(useUnsavedChanges(() => novedad.form));
        const { errores, guardar } = useGuardar(novedad.form, reglas);
        cambios.markSaved();

        onMounted(async () => {
            const respuesta = await novedad.cargarOpciones();
            if (!respuesta.status) {
                alert({ title: respuesta.msg, tone: "danger" });
            }
        });

        return {
            novedad, cambios, CLASE, titulo: page.screen.titulo,
            errores: computed(() => ({ ...errores.value, ...(novedad.rechazo?.campo ? { [novedad.rechazo.campo]: novedad.rechazo.msg } : {}) })),
            async crear() {
                const rechazo = await novedad.calculado();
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
            <ui-form-page :title="titulo" :icon="CLASE.icono" :dirty="cambios.isDirty" :note="CLASE.nota">
                <panel-novedad :novedad="novedad" :errores="errores" editable nuevo />
                <panel-meses :novedad="novedad" :errores="errores" editable nuevo />
            </ui-form-page>
        </app-frame>`,
});
