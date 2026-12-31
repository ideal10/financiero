/** <ventana-contrato v-model :contrato :fuentes :corte>: los registros, los RP, las fuentes del SGP y los pagos de un contrato. */
import { page, server } from "../../stylebook/index.js";
import { abrirContrato, porciento, situacionDe } from "../comun/contratos.js";
import { aplanar, enlace } from "./comun.js";

const { computed, ref, watch } = Vue;
const api = server("contratacion/reportes/contratos");
const { expedientes } = page.screen;

const codigo = (key, label) => ({ key, label, align: "center", nowrap: true, fit: true });
const dinero = (key, label) => ({ key, label, format: "money" });
const EJECUCION = [dinero("compromiso", "Comprometido"), dinero("obligacion", "Ejecutado"), dinero("pago", "Pagado")];

export const VentanaContrato = {
    props: {
        modelValue: { type: Boolean, required: true },
        contrato: { type: Object, default: null },
        /** Las suyas del SGP; vacía si no se paga con él. */
        fuentes: { type: Array, required: true },
        corte: { type: String, required: true },
    },
    emits: ["update:modelValue"],
    setup(props) {
        const movimientos = ref([]);
        const isCargando = ref(false);
        const error = ref("");

        watch(() => [props.modelValue, props.contrato], async ([isAbierta, contrato]) => {
            movimientos.value = [];
            error.value = "";
            if (!isAbierta || !contrato?.rps.length) {
                return;
            }
            isCargando.value = true;
            const respuesta = await api.post("movimientos", aplanar({ rps: contrato.rps.map(({ vigencia, numero }) => `${vigencia}|${numero}`), fecha_final: props.corte }), { quiet: true });
            // Mientras respondía pudo abrirse otro contrato.
            if (contrato !== props.contrato) {
                return;
            }
            isCargando.value = false;
            movimientos.value = (respuesta.movimientos ?? []).map((movimiento, id) => ({ ...movimiento, id }));
            error.value = respuesta.status ? "" : respuesta.msg;
        });

        return {
            movimientos, isCargando, error, expedientes, abrirContrato, enlace, situacionDe,
            REGISTROS: [codigo("codigo", "Registro"), { key: "clase", label: "Clase" }, codigo("contrato", "Número"), codigo("cdp", "CDP"), codigo("fecha", "Fecha"), codigo("inicio", "Inicio"), codigo("terminacion", "Terminación"), { key: "plazo", label: "Plazo" }, dinero("valor", "Valor")],
            RPS: [codigo("numero", "RP"), codigo("cdp", "CDP"), codigo("fecha", "Fecha"), { key: "documento", label: "Tercero" }, ...EJECUCION],
            FUENTES: [codigo("codigo", "Fuente"), { key: "nombre", label: "Nombre" }, { key: "participacion", label: "Participación" }, { key: "recurso", label: "Recurso" }, ...EJECUCION],
            MOVIMIENTOS: [{ key: "clase", label: "Documento", nowrap: true, fit: true }, codigo("numero", "Número"), codigo("orden", "Orden"), codigo("rp", "RP"), codigo("fecha", "Fecha"), { key: "concepto", label: "Concepto" }, dinero("valor", "Valor")],
            datos: computed(() => [
                { label: "Objeto", value: props.contrato.objeto, wide: true },
                { label: "Contratista", value: [props.contrato.documento, props.contrato.contratista || "No está en terceros"].join(" · ") },
                { label: "Tipo", value: props.contrato.tipo },
                { label: "Modalidad", value: props.contrato.modalidad || "Sin modalidad" },
                { label: "Supervisor", value: props.contrato.nombre_supervisor || props.contrato.supervisor || "Sin supervisor" },
                { label: "Código SECOP", value: props.contrato.secop || "Sin código" },
                { label: "Plazo corrido", value: porciento(props.contrato.plazo_corrido) },
                { label: "Ejecutado", value: porciento(props.contrato.ejecutado) },
            ]),
        };
    },
    template: `
        <ui-modal :model-value="modelValue" size="xl" :title="contrato ? 'Contrato ' + contrato.numero : ''" @update:model-value="$emit('update:modelValue', $event)">
            <template #actions><ui-button v-if="expedientes && contrato" size="sm" variant="secondary" icon="contract" @click="abrirContrato(contrato.id)">Ver hoja de vida</ui-button></template>
            <div v-if="contrato" class="ui-page__column">
                <ui-details :items="datos" />
                <ui-button-group><ui-status v-bind="situacionDe(contrato.estado)" /><ui-badge v-for="alerta in contrato.alertas" :key="alerta" tone="warning" :label="alerta" /></ui-button-group>
                <ui-panel title="Registros" :count="contrato.registros.length" description="El del contrato y los de sus adiciones" flush>
                    <ui-table :columns="REGISTROS" :rows="contrato.registros">
                        <template #cell-codigo="{ row, value }"><a class="ui-link" :href="enlace('presupuesto/procesos/registro-contrato/editar', row.id)" target="_blank" rel="noopener">{{ value }}</a></template>
                        <template #cell-cdp="{ row, value }"><a class="ui-link" :href="enlace('presupuesto/procesos/cdp/ver', value, row.vigencia)" target="_blank" rel="noopener">{{ value }}</a></template>
                    </ui-table>
                </ui-panel>
                <ui-panel title="Registros presupuestales" :count="contrato.rps.length" flush>
                    <ui-table :row-key="(rp) => rp.vigencia + '-' + rp.numero" :columns="RPS" :rows="contrato.rps" empty="No tiene RP vigentes en la fecha final.">
                        <template #cell-numero="{ row, value }"><a class="ui-link" :href="enlace('presupuesto/procesos/registro-presupuestal/ver', value, row.vigencia)" target="_blank" rel="noopener">{{ value }}</a></template>
                    </ui-table>
                </ui-panel>
                <ui-panel v-if="fuentes.length" title="Fuentes del SGP" :count="fuentes.length" flush><ui-table row-key="codigo" :columns="FUENTES" :rows="fuentes" /></ui-panel>
                <ui-panel title="Órdenes de pago y egresos" :count="movimientos.length" flush>
                    <ui-alert v-if="error" tone="danger" :message="error" />
                    <ui-table v-else :columns="MOVIMIENTOS" :rows="movimientos" :loading="isCargando" empty="No tiene órdenes de pago ni egresos hasta la fecha final.">
                        <template #cell-numero="{ row, value }"><a class="ui-link" :href="enlace(row.clase === 'Egreso' ? 'tesoreria/pagos/egresos/ver' : 'tesoreria/pagos/obligaciones/ver', value)" target="_blank" rel="noopener">{{ value }}</a></template>
                    </ui-table>
                </ui-panel>
            </div>
        </ui-modal>`,
};
