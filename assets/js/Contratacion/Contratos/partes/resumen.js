/** <panel-resumen :contrato>: los datos, las cifras y lo que conviene revisar. */
import { page } from "../../../stylebook/index.js";
import { diasTexto, porciento } from "../../comun/contratos.js";

export const PanelResumen = {
    props: { contrato: { type: Object, required: true } },
    setup: () => ({ porciento, diasTexto, etapas: page.screen.etapas }),
    computed: {
        datos() {
            const { contrato } = this;
            return [
                { label: "Objeto", value: contrato.objeto, wide: true },
                { label: "Tipo", value: contrato.tipo },
                { label: "Modalidad", value: contrato.modalidad },
                { label: "Supervisor", value: contrato.supervisor },
                { label: "Registrado", value: contrato.fecha, format: "date" },
                { label: "Plazo", value: contrato.duracion },
                { key: "secop", label: "SECOP", value: contrato.secop },
                { label: "Cuenta del contratista", value: contrato.cuenta },
                { label: "Forma de pago", value: contrato.forma_pago, wide: true },
                { label: "Garantías", value: contrato.garantias, wide: true },
            ];
        },
        avances() {
            const { plazo, avance, ejecutado } = this.contrato;
            return [
                { nombre: "Plazo corrido", valor: plazo, nota: diasTexto(this.contrato.dias) },
                { nombre: "Avance físico", valor: avance, nota: avance === null ? "Sin informe de supervisión" : "Del último informe de supervisión" },
                { nombre: "Ejecución financiera", valor: ejecutado, nota: "Lo obligado sobre el valor total" },
            ];
        },
    },
    template: `
        <div class="ui-page__column">
            <div class="ui-stats">
                <ui-stat label="Valor inicial" :value="contrato.valor" format="money" />
                <ui-stat label="Adiciones" :value="contrato.adiciones" format="money" />
                <ui-stat label="Valor total" :value="contrato.total" format="money" />
                <ui-stat label="Comprometido" :value="contrato.compromiso" format="money" />
                <ui-stat label="Ejecutado" :value="contrato.obligacion" format="money" />
                <ui-stat label="Pagado" :value="contrato.pago" format="money" />
                <ui-stat label="Saldo por ejecutar" :value="contrato.saldo" format="money" />
            </div>
            <ui-alert v-for="alerta in contrato.alertas" :key="alerta.nombre + alerta.explicacion" tone="warning" :title="alerta.nombre" :message="alerta.explicacion" />
            <ui-panels>
                <ui-panel title="Datos del contrato" icon="document">
                    <ui-details :items="datos">
                        <template #secop="{ item }"><a v-if="contrato.secop_url" class="ui-link" :href="contrato.secop_url" target="_blank" rel="noopener">{{ item.value || 'Abrir en SECOP' }}</a><template v-else>{{ item.value || '—' }}</template></template>
                    </ui-details>
                </ui-panel>
                <div class="ui-page__column">
                    <ui-panel title="Avance" icon="chart">
                        <div v-for="avance in avances" :key="avance.nombre"><ui-progress :label="avance.nombre + ': ' + porciento(avance.valor)" :value="Math.min(100, avance.valor ?? 0)" tone="info" /><span class="ui-secondary">{{ avance.nota }}</span></div>
                    </ui-panel>
                    <ui-panel v-if="contrato.funciones.length" title="Funciones" :count="contrato.funciones.length"><ol><li v-for="(funcion, indice) in contrato.funciones" :key="indice">{{ indice + 1 }}. {{ funcion }}</li></ol></ui-panel>
                </div>
            </ui-panels>
        </div>`,
};
