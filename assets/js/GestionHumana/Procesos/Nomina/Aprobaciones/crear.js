/** Gestión Humana > Procesos > Nómina > Aprobar liquidación: Crear. */
import { alert, confirm, formatMoney, mountScreen, page, toDateInput, useUnsavedChanges } from "../../../../stylebook/index.js";
import { BotonNorma } from "../../../../Parametrizacion/Nomina/comun/norma.js";
import { faltantes, useGuardar } from "../../../../Parametrizacion/Nomina/comun/guardar.js";
import { mesTexto } from "../Preliquidacion/preliquidacion.js";
import { AfectacionContable, api } from "./aprobacion.js";

const { computed, onMounted, reactive, ref, watch } = Vue;

const COLUMNAS_RP = [
    { key: "id", label: "RP", align: "center", fit: true },
    { key: "tercero", label: "Documento", nowrap: true, fit: true },
    { key: "nombre", label: "Nombre" },
    { key: "valor", label: "Valor", format: "money", nowrap: true, fit: true },
];

mountScreen({
    components: { AfectacionContable, BotonNorma },
    setup() {
        const form = reactive({ liquidacion: "", fecha: toDateInput(new Date()) });
        const opciones = ref({ liquidaciones: [], normas: {} });
        const propuesta = ref(null);
        const rechazo = ref("");
        const isCalculando = ref(false);
        const vista = ref("rps");
        const cambios = reactive(useUnsavedChanges(() => [form.liquidacion]));
        const { errores, guardar } = useGuardar(form, {
            api,
            faltantesDe: ({ liquidacion, fecha }) => faltantes([
                ["liquidacion", "Escoja la liquidación.", !liquidacion],
                ["fecha", "Escriba la fecha.", !fecha],
            ]),
            paraServidor: (datos) => ({ ...datos }),
        });
        const impedimento = computed(() => rechazo.value || propuesta.value?.impedimento || "");
        const escogida = computed(() => opciones.value.liquidaciones.find(({ id }) => id === form.liquidacion));
        cambios.markSaved();

        let consulta = 0;
        watch(() => [form.liquidacion, form.fecha], async ([liquidacion, fecha]) => {
            const actual = ++consulta;
            propuesta.value = null;
            rechazo.value = "";
            isCalculando.value = Boolean(liquidacion && fecha);
            if (!isCalculando.value) {
                return;
            }
            const respuesta = await api.post("calcular", { liquidacion, fecha }, { quiet: true });
            // Solo cuenta la última consulta.
            if (actual === consulta) {
                isCalculando.value = false;
                rechazo.value = respuesta.status ? "" : respuesta.msg;
                propuesta.value = respuesta.status ? respuesta : null;
            }
        });

        onMounted(async () => {
            const respuesta = await api.post("opciones");
            if (respuesta.status) {
                opciones.value = respuesta;
            } else {
                alert({ title: respuesta.msg, tone: "danger" });
            }
        });

        return {
            form, errores, opciones, propuesta, isCalculando, vista, cambios, impedimento, COLUMNAS_RP, titulo: page.screen.titulo,
            liquidaciones: computed(() => opciones.value.liquidaciones.map(({ id, mes, descripcion }) => ({ value: id, label: `${id} - ${mesTexto(mes)} - ${descripcion}` }))),
            vistas: computed(() => [{ value: "rps", label: `Obligaciones (${propuesta.value?.rps.length ?? 0})` }, { value: "contable", label: "Afectación contable" }]),
            resumen: computed(() => {
                const { solicitud, total_solicitud: pedido, cdp, total_cdp: certificado, total_rp: registrado, rps } = propuesta.value;
                return [
                    { label: `Solicitud ${solicitud}`, value: pedido, format: "money" },
                    { label: `CDP ${cdp}`, value: certificado, format: "money" },
                    { label: rps.length === 1 ? `RP ${rps[0].id}` : `${rps.length} RP`, value: registrado, format: "money" },
                ];
            }),
            explicacion: computed(() => (escogida.value?.planilla ? "La planilla queda con una sola obligación, a nombre del tercero de su RP." : "Cada empleado queda con su obligación y su comprobante.")),
            async aprobar() {
                if (form.liquidacion && (isCalculando.value || impedimento.value)) {
                    alert({ title: "No se puede aprobar todavía", message: isCalculando.value ? "Espere a que termine la revisión." : impedimento.value, tone: "warning" });
                    return;
                }
                if (form.liquidacion && form.fecha && !await confirm({ title: `¿Aprobar la liquidación ${form.liquidacion}?`, message: `Se causan ${formatMoney(propuesta.value.total_rp)} en Contabilidad y pasa a Tesorería para el egreso.`, confirmText: "Aprobar" })) {
                    return;
                }
                const respuesta = await guardar(0);
                if (respuesta) {
                    await alert({ title: respuesta.msg, tone: "success" });
                    cambios.leaveTo(api.urlOf(respuesta.cantidad === 1 ? `ver/${respuesta.id}` : `buscar?documento=${respuesta.id}`));
                }
            },
        };
    },
    template: `
        <app-frame @action="aprobar">
            <ui-form-page :title="titulo" icon="check" :dirty="cambios.isDirty" note="Se aprueba una liquidación cuando su solicitud, su CDP y sus RP valen lo mismo.">
                <ui-panel title="Datos">
                    <template #actions><boton-norma :norma="opciones.normas.aprobacion_nomina" :vigencia="form.fecha.slice(0, 4)" /></template>
                    <ui-form-grid>
                        <ui-combobox v-model="form.liquidacion" class="ui-span-2" label="Liquidación" required placeholder="Escoja una con CDP" :options="liquidaciones" :error="errores.liquidacion" />
                        <ui-date-input v-model="form.fecha" label="Fecha" required :error="errores.fecha" />
                    </ui-form-grid>
                </ui-panel>
                <ui-panel title="Lo que se aprueba" :description="propuesta ? explicacion : ''">
                    <ui-alert v-if="impedimento" tone="danger" title="No se puede aprobar">{{ impedimento }}</ui-alert>
                    <template v-if="propuesta">
                        <ui-details :items="resumen" />
                        <ui-segmented v-model="vista" :options="vistas" aria-label="Qué ver" />
                    </template>
                    <afectacion-contable v-if="propuesta && vista === 'contable'" :lineas="propuesta.contabilidad" vacia="No se pudo armar el comprobante." />
                    <ui-table v-else caption="Obligaciones" :columns="COLUMNAS_RP" :rows="propuesta?.rps ?? []" :totals="propuesta?.rps.length ? { id: 'Total', valor: propuesta.total_rp } : null" :loading="isCalculando" :empty="form.liquidacion ? 'No tiene RP.' : 'Escoja la liquidación para ver sus obligaciones y su comprobante.'" />
                </ui-panel>
            </ui-form-page>
        </app-frame>`,
});
