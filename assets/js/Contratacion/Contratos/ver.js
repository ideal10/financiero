/** Contratación > Seguimiento de contratos: la hoja de vida de un contrato (docs/es/contratacion/seguimiento.md). */
import { alert, mountScreen, page, toast } from "../../stylebook/index.js";
import { CadenaContrato } from "../comun/cadena.js";
import { api, situacionDe } from "../comun/contratos.js";
import { PanelArchivos } from "./partes/archivos.js";
import { PanelEjecucion } from "./partes/ejecucion.js";
import { PanelHistoria } from "./partes/historia.js";
import { VentanaNovedad } from "./partes/novedad.js";
import { PanelNovedades } from "./partes/novedades.js";
import { PanelPlan } from "./partes/plan.js";
import { PanelResumen } from "./partes/resumen.js";

const { computed, ref } = Vue;
const { id, tipos, hoy, anular } = page.screen;

mountScreen({
    components: { CadenaContrato, PanelArchivos, PanelEjecucion, PanelHistoria, PanelNovedades, PanelPlan, PanelResumen, VentanaNovedad },
    setup() {
        const contrato = ref(null);
        const error = ref("");
        const pestana = ref("resumen");
        const isRegistrando = ref(false);

        async function cargar() {
            const respuesta = await api.post("datos", { id });
            if (respuesta.status) {
                contrato.value = respuesta.expediente;
            } else {
                error.value = respuesta.msg;
            }
        }
        cargar();

        return {
            contrato, error, pestana, isRegistrando, id, tipos, hoy, anular,
            async alCambiar(mensaje) {
                isRegistrando.value = false;
                await cargar();
                pestana.value = "novedades";
                toast.success(mensaje);
            },
            hacer(accion) {
                if (!contrato.value) {
                    alert({ title: error.value || "Espere a que cargue el contrato.", tone: "warning" });
                } else if (accion === "pdf") {
                    window.open(api.urlOf(`hoja-de-vida/${id}`), "_blank");
                } else if (accion === "novedad") {
                    isRegistrando.value = true;
                }
            },
            tarjeta: computed(() => (contrato.value ? [
                { label: "Contrato", value: contrato.value.numero },
                { label: "Contratista", value: contrato.value.contratista, secondary: contrato.value.documento },
                { label: "Inicio", value: contrato.value.inicio, format: "date" },
                { label: "Terminación", value: contrato.value.terminacion, format: "date" },
                { label: "Valor total", value: contrato.value.total, format: "money" },
            ] : [])),
            estado: computed(() => (contrato.value ? situacionDe(contrato.value.situacion) : null)),
            pestanas: computed(() => [
                { key: "resumen", label: "Resumen", icon: "document" },
                { key: "historia", label: "Línea de tiempo", icon: "history" },
                { key: "cadena", label: "Cadena", icon: "link" },
                { key: "ejecucion", label: "Ejecución", icon: "chart" },
                { key: "plan", label: "Plan de desarrollo", icon: "map", count: contrato.value.aportes.length },
                { key: "archivos", label: "Archivos", icon: "attach", count: contrato.value.archivos.length },
                { key: "novedades", label: "Novedades", icon: "news", count: contrato.value.novedades.length },
            ]),
        };
    },
    template: `
        <app-frame @action="hacer">
            <ui-form-page title="Ver contrato" icon="contract" :status="estado" :data="tarjeta" :note="error" note-tone="danger">
                <template v-if="contrato">
                    <ui-steps :steps="contrato.pasos" />
                    <ui-tabs v-model="pestana" label="Partes de la hoja de vida" :tabs="pestanas" lazy>
                        <template #panel-resumen><panel-resumen :contrato="contrato" /></template>
                        <template #panel-historia><panel-historia :contrato="contrato" :hoy="hoy" /></template>
                        <template #panel-cadena><cadena-contrato :nodos="contrato.cadena.nodos" :uniones="contrato.cadena.uniones" /></template>
                        <template #panel-ejecucion><panel-ejecucion :contrato="contrato" /></template>
                        <template #panel-plan><panel-plan :contrato="contrato" /></template>
                        <template #panel-archivos><panel-archivos :archivos="contrato.archivos" /></template>
                        <template #panel-novedades><panel-novedades :contrato="id" :novedades="contrato.novedades" :cambios="contrato.cambios" :anular="anular" @cambio="alCambiar" /></template>
                    </ui-tabs>
                </template>
            </ui-form-page>
            <ventana-novedad v-if="contrato" v-model="isRegistrando" :contrato="id" :tipos="tipos" :hoy="hoy" @guardada="alCambiar" />
        </app-frame>`,
});
